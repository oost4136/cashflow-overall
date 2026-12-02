package com.cashflow.circle.data.repository

import com.cashflow.circle.data.api.UserDto

sealed interface AuthState {
    data object Loading : AuthState
    data object SignedOut : AuthState
    data class TwoFactorRequired(val challengeToken: String, val expiresAt: String?) : AuthState
    data class SignedIn(val user: UserDto) : AuthState
}

sealed interface AuthResult {
    data object Success : AuthResult
    data object TwoFactorRequired : AuthResult
    data class Failure(val message: String) : AuthResult
}
