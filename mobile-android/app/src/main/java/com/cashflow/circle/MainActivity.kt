package com.cashflow.circle

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.core.content.ContextCompat
import androidx.fragment.app.FragmentActivity
import com.cashflow.circle.data.biometric.AndroidBiometricAuthenticator
import com.cashflow.circle.data.push.CashFlowMessagingService
import com.cashflow.circle.ui.biometric.LocalBiometricAuthenticator
import com.cashflow.circle.ui.navigation.AppNavigation
import com.cashflow.circle.ui.theme.CashFlowTheme
import dagger.hilt.android.AndroidEntryPoint

@AndroidEntryPoint
class MainActivity : FragmentActivity() {
    private val notificationTarget = mutableStateOf<String?>(null)

    override fun onCreate(savedInstanceState: Bundle?) {
        enableEdgeToEdge()
        super.onCreate(savedInstanceState)
        requestNotificationPermission()
        notificationTarget.value = readNotificationTarget(intent)
        setContent {
            val authenticator = remember { AndroidBiometricAuthenticator(this) }
            CashFlowTheme {
                CompositionLocalProvider(LocalBiometricAuthenticator provides authenticator) {
                    Surface(
                        modifier = Modifier.fillMaxSize(),
                        color = MaterialTheme.colorScheme.background
                    ) {
                        AppNavigation(
                            notificationTarget = notificationTarget.value,
                            onNotificationHandled = { notificationTarget.value = null }
                        )
                    }
                }
            }
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        readNotificationTarget(intent)?.let { notificationTarget.value = it }
    }

    private fun requestNotificationPermission() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.TIRAMISU) return
        if (ContextCompat.checkSelfPermission(
                this,
                Manifest.permission.POST_NOTIFICATIONS
            ) == PackageManager.PERMISSION_GRANTED
        ) return
        requestPermissions(arrayOf(Manifest.permission.POST_NOTIFICATIONS), 2001)
    }

    private fun readNotificationTarget(intent: Intent?): String? {
        return intent?.getStringExtra(CashFlowMessagingService.EXTRA_NOTIFICATION_TARGET)
            ?.trim()
            ?.takeIf { it.isNotEmpty() }
    }
}
