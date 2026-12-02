package com.cashflow.circle

import android.app.Application
import android.app.NotificationChannel
import android.app.NotificationManager
import android.os.Build
import androidx.lifecycle.DefaultLifecycleObserver
import androidx.lifecycle.LifecycleOwner
import androidx.lifecycle.ProcessLifecycleOwner
import androidx.work.Configuration
import com.cashflow.circle.data.biometric.BiometricLockManager
import com.cashflow.circle.data.push.PushTokenManager
import com.cashflow.circle.data.sync.CashFlowWorkerFactory
import dagger.hilt.android.HiltAndroidApp
import javax.inject.Inject

@HiltAndroidApp
class CashFlowApp : Application(), Configuration.Provider {

    @Inject
    lateinit var workerFactory: CashFlowWorkerFactory

    @Inject
    lateinit var biometricLockManager: BiometricLockManager

    @Inject
    lateinit var pushTokenManager: PushTokenManager

    override val workManagerConfiguration: Configuration
        get() = Configuration.Builder()
            .setWorkerFactory(workerFactory)
            .build()

    override fun onCreate() {
        super.onCreate()
        createNotificationChannel()
        pushTokenManager.start()
        ProcessLifecycleOwner.get().lifecycle.addObserver(object : DefaultLifecycleObserver {
            override fun onStop(owner: LifecycleOwner) {
                biometricLockManager.onAppBackgrounded()
            }
        })
    }

    /**
     * FCM displays notification-type messages itself while the app is in the background,
     * so the channel must exist before the first message arrives.
     */
    private fun createNotificationChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = NotificationChannel(
                "cashflow_alerts_v2",
                "CashFlow Circle alerts",
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "Payment reminders, payouts and account alerts"
                enableVibration(true)
            }
            getSystemService(NotificationManager::class.java).createNotificationChannel(channel)
        }
    }
}
