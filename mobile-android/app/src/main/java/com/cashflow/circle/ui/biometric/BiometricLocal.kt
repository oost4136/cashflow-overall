package com.cashflow.circle.ui.biometric

import androidx.compose.runtime.staticCompositionLocalOf
import com.cashflow.circle.data.biometric.BiometricAuthenticator

val LocalBiometricAuthenticator = staticCompositionLocalOf<BiometricAuthenticator> {
    error("BiometricAuthenticator is not provided")
}
