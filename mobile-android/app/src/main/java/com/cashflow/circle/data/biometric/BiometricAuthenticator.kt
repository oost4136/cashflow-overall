package com.cashflow.circle.data.biometric

import android.os.Build
import androidx.biometric.BiometricManager
import androidx.biometric.BiometricPrompt
import androidx.core.content.ContextCompat
import androidx.fragment.app.FragmentActivity
import kotlinx.coroutines.suspendCancellableCoroutine
import kotlin.coroutines.resume
import java.util.concurrent.Executor

sealed interface BiometricResult {
    data object Success : BiometricResult
    data class Failure(val message: String) : BiometricResult
}

interface BiometricAuthenticator {
    fun canAuthenticate(): Int
    suspend fun authenticate(title: String, subtitle: String): BiometricResult
}

class AndroidBiometricAuthenticator(
    private val activity: FragmentActivity
) : BiometricAuthenticator {

    private val authenticators =
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            BiometricManager.Authenticators.BIOMETRIC_WEAK or
                BiometricManager.Authenticators.DEVICE_CREDENTIAL
        } else {
            BiometricManager.Authenticators.BIOMETRIC_WEAK
        }

    override fun canAuthenticate(): Int =
        BiometricManager.from(activity).canAuthenticate(authenticators)

    override suspend fun authenticate(title: String, subtitle: String): BiometricResult =
        suspendCancellableCoroutine { continuation ->
            val executor: Executor = ContextCompat.getMainExecutor(activity)
            val callback = object : BiometricPrompt.AuthenticationCallback() {
                override fun onAuthenticationSucceeded(result: BiometricPrompt.AuthenticationResult) {
                    if (continuation.isActive) continuation.resume(BiometricResult.Success)
                }

                override fun onAuthenticationError(errorCode: Int, errString: CharSequence) {
                    if (continuation.isActive) {
                        continuation.resume(BiometricResult.Failure(messageFor(errorCode, errString)))
                    }
                }
            }
            val prompt = BiometricPrompt(activity, executor, callback)
            val info = BiometricPrompt.PromptInfo.Builder()
                .setTitle(title)
                .setSubtitle(subtitle)
                .setAllowedAuthenticators(authenticators)
                .build()
            continuation.invokeOnCancellation { prompt.cancelAuthentication() }
            prompt.authenticate(info)
        }

    private fun messageFor(errorCode: Int, fallback: CharSequence): String =
        when (errorCode) {
            BiometricPrompt.ERROR_CANCELED, BiometricPrompt.ERROR_USER_CANCELED -> "Authentication cancelled"
            BiometricPrompt.ERROR_NO_BIOMETRICS, BiometricPrompt.ERROR_NO_DEVICE_CREDENTIAL ->
                "No biometric or device PIN configured"
            BiometricPrompt.ERROR_LOCKOUT, BiometricPrompt.ERROR_LOCKOUT_PERMANENT ->
                "Too many attempts. Try again later."
            else -> fallback.toString()
        }
}

fun BiometricAuthenticator.availabilityMessage(): String? = when (canAuthenticate()) {
    BiometricManager.BIOMETRIC_SUCCESS -> null
    BiometricManager.BIOMETRIC_ERROR_NO_HARDWARE -> "This device has no biometric hardware"
    BiometricManager.BIOMETRIC_ERROR_HW_UNAVAILABLE -> "Biometric hardware is unavailable"
    BiometricManager.BIOMETRIC_ERROR_NONE_ENROLLED ->
        "Set up a screen lock or biometric in device settings first"
    else -> "Biometric authentication is unavailable"
}
