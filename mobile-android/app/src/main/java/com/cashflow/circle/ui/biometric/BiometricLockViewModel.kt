package com.cashflow.circle.ui.biometric

import androidx.lifecycle.ViewModel
import com.cashflow.circle.data.biometric.BiometricLockManager
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.StateFlow
import javax.inject.Inject

@HiltViewModel
class BiometricLockViewModel @Inject constructor(
    private val lockManager: BiometricLockManager
) : ViewModel() {

    val isLocked: StateFlow<Boolean> = lockManager.isLocked

    fun unlock() = lockManager.unlock()
}
