package com.cashflow.circle.data.biometric

import com.cashflow.circle.data.preferences.PreferencesDataStore
import com.cashflow.circle.data.repository.AuthRepository
import com.cashflow.circle.data.repository.AuthState
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.launch
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class BiometricLockManager @Inject constructor(
    private val preferences: PreferencesDataStore,
    private val authRepository: AuthRepository,
    private val appScope: CoroutineScope
) {
    private val _isLocked = MutableStateFlow(false)
    val isLocked: StateFlow<Boolean> = _isLocked.asStateFlow()

    init {
        appScope.launch {
            val enabled = preferences.biometricEnabled.first()
            val initialState = authRepository.state.first { it !is AuthState.Loading }
            if (enabled && initialState is AuthState.SignedIn) _isLocked.value = true
            authRepository.state.collect { state ->
                if (state !is AuthState.SignedIn) _isLocked.value = false
            }
        }
    }

    fun onAppBackgrounded() {
        if (_isLocked.value || authRepository.state.value !is AuthState.SignedIn) return
        appScope.launch {
            if (preferences.biometricEnabled.first()) _isLocked.value = true
        }
    }

    fun unlock() {
        _isLocked.value = false
    }
}
