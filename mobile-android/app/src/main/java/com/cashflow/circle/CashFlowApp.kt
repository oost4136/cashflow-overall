package com.cashflow.circle

import android.app.Application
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
        pushTokenManager.start()
        ProcessLifecycleOwner.get().lifecycle.addObserver(object : DefaultLifecycleObserver {
            override fun onStop(owner: LifecycleOwner) {
                biometricLockManager.onAppBackgrounded()
            }
        })
    }
}
