package com.cashflow.circle.data.push

import com.cashflow.circle.data.repository.AuthRepository
import com.cashflow.circle.data.repository.AuthState
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.launch
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class PushTokenManager @Inject constructor(
    private val repository: PushTokenRepository,
    private val authRepository: AuthRepository
) {
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.IO)

    @Volatile
    private var active: ActiveSubscription? = null

    fun start() {
        scope.launch {
            authRepository.state.collect { state ->
                when (state) {
                    is AuthState.SignedIn -> {
                        val token = repository.currentToken() ?: return@collect
                        if (active?.userId == state.user.id && active?.token == token) return@collect
                        repository.subscribe(token)
                        active = ActiveSubscription(state.user.id, token)
                    }

                    else -> {
                        active?.token?.let { repository.unsubscribe(it) }
                        active = null
                    }
                }
            }
        }
    }

    suspend fun onNewToken(token: String) {
        repository.subscribe(token)
        active?.let { active = it.copy(token = token) }
    }

    private data class ActiveSubscription(val userId: Int, val token: String)
}
