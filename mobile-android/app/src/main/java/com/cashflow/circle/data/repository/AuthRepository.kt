package com.cashflow.circle.data.repository

import com.cashflow.circle.data.api.ApiException
import com.cashflow.circle.data.api.ApiService
import com.cashflow.circle.data.api.AuthInterceptor
import com.cashflow.circle.data.api.LoginRequest
import com.cashflow.circle.data.api.TwoFactorVerifyRequest
import com.cashflow.circle.data.preferences.PreferencesDataStore
import com.cashflow.circle.data.sync.SyncScheduler
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.first
import kotlinx.serialization.json.Json
import retrofit2.HttpException
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class AuthRepository @Inject constructor(
    private val api: ApiService,
    private val preferences: PreferencesDataStore,
    private val authInterceptor: AuthInterceptor,
    private val dashboardRepository: DashboardRepository,
    private val syncScheduler: SyncScheduler,
    private val json: Json
) {
    private val _state = MutableStateFlow<AuthState>(AuthState.Loading)
    val state: StateFlow<AuthState> = _state.asStateFlow()

    private val _sessionNotice = MutableStateFlow<String?>(null)
    val sessionNotice: StateFlow<String?> = _sessionNotice.asStateFlow()

    private var restored = false

    suspend fun restoreSession() {
        if (restored) return
        restored = true
        val token = preferences.accessToken.first()
        if (token.isNullOrBlank()) {
            _state.value = AuthState.SignedOut
            return
        }
        authInterceptor.token = token
        try {
            _state.value = AuthState.SignedIn(api.me())
        } catch (error: CancellationException) {
            throw error
        } catch (error: Exception) {
            if (error is HttpException && error.code() == 401) clearSession()
            _state.value = AuthState.SignedOut
        }
    }

    suspend fun login(login: String, password: String): AuthResult = try {
        val response = api.login(LoginRequest(login = login.trim(), password = password))
        when {
            response.twoFactorRequired && !response.challengeToken.isNullOrBlank() -> {
                authInterceptor.token = response.challengeToken
                _state.value = AuthState.TwoFactorRequired(response.challengeToken, response.expiresAt)
                AuthResult.TwoFactorRequired
            }

            !response.token.isNullOrBlank() && response.user != null -> {
                saveSession(response.token, response.user)
                AuthResult.Success
            }

            else -> AuthResult.Failure("The server returned an unexpected response. Please try again.")
        }
    } catch (error: CancellationException) {
        throw error
    } catch (error: Exception) {
        AuthResult.Failure(ApiException.from(error, json).message)
    }

    suspend fun verifyTwoFactor(code: String?, recoveryCode: String?): AuthResult = try {
        val response = api.verifyTwoFactor(
            TwoFactorVerifyRequest(
                code = code?.takeIf { it.isNotBlank() },
                recoveryCode = recoveryCode?.takeIf { it.isNotBlank() }
            )
        )
        saveSession(response.token, response.user)
        AuthResult.Success
    } catch (error: CancellationException) {
        throw error
    } catch (error: Exception) {
        AuthResult.Failure(ApiException.from(error, json).message)
    }

    fun updateUser(user: com.cashflow.circle.data.api.UserDto) {
        val current = _state.value
        if (current is AuthState.SignedIn) _state.value = current.copy(user = user)
    }

    suspend fun logout() {
        try {
            api.logout()
        } catch (_: Exception) {
            Unit
        }
        clearSession()
        _state.value = AuthState.SignedOut
    }

    suspend fun handleSessionExpired() {
        if (_state.value !is AuthState.SignedIn) return
        clearSession()
        _sessionNotice.value = "Your session expired. Please sign in again."
        _state.value = AuthState.SignedOut
    }

    fun clearSessionNotice() {
        _sessionNotice.value = null
    }

    fun cancelTwoFactor() {
        authInterceptor.token = null
        _state.value = AuthState.SignedOut
    }

    private suspend fun saveSession(token: String, user: com.cashflow.circle.data.api.UserDto) {
        preferences.setAccessToken(token)
        authInterceptor.token = token
        _state.value = AuthState.SignedIn(user)
        syncScheduler.schedulePeriodic()
        syncScheduler.syncNow()
    }

    private suspend fun clearSession() {
        preferences.clearAccessToken()
        authInterceptor.token = null
        dashboardRepository.clearCache()
        syncScheduler.cancel()
    }
}
