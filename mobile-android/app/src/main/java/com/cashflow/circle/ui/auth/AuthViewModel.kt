package com.cashflow.circle.ui.auth

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.cashflow.circle.data.repository.AuthRepository
import com.cashflow.circle.data.repository.AuthResult
import com.cashflow.circle.data.repository.AuthState
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import javax.inject.Inject

@HiltViewModel
class AuthViewModel @Inject constructor(
    private val authRepository: AuthRepository
) : ViewModel() {

    val authState: StateFlow<AuthState> = authRepository.state
    val sessionNotice: StateFlow<String?> = authRepository.sessionNotice

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()

    init {
        viewModelScope.launch { authRepository.restoreSession() }
    }

    fun clearError() {
        _error.value = null
    }

    fun login(login: String, password: String) {
        viewModelScope.launch {
            _isLoading.value = true
            _error.value = null
            authRepository.clearSessionNotice()
            val result = authRepository.login(login, password)
            if (result is AuthResult.Failure) _error.value = result.message
            _isLoading.value = false
        }
    }

    fun verifyTwoFactor(code: String, recoveryCode: String) {
        viewModelScope.launch {
            _isLoading.value = true
            _error.value = null
            val result = authRepository.verifyTwoFactor(code, recoveryCode)
            if (result is AuthResult.Failure) _error.value = result.message
            _isLoading.value = false
        }
    }

    fun cancelTwoFactor() {
        _error.value = null
        authRepository.cancelTwoFactor()
    }

    fun logout() {
        viewModelScope.launch { authRepository.logout() }
    }
}
