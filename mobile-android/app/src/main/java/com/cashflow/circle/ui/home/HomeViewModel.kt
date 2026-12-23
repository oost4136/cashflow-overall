package com.cashflow.circle.ui.home

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.cashflow.circle.data.preferences.PreferencesDataStore
import com.cashflow.circle.data.repository.AuthRepository
import com.cashflow.circle.data.repository.DashboardRepository
import com.cashflow.circle.data.repository.DashboardResult
import com.cashflow.circle.data.repository.NotificationsRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch
import javax.inject.Inject

@HiltViewModel
class HomeViewModel @Inject constructor(
    private val repository: DashboardRepository,
    private val notificationsRepository: NotificationsRepository,
    private val authRepository: AuthRepository,
    private val preferences: PreferencesDataStore
) : ViewModel() {

    val dashboard = repository.cachedDashboard.stateIn(
        viewModelScope,
        SharingStarted.WhileSubscribed(5_000),
        null
    )

    val lastSyncedAt = repository.lastSyncedAt.stateIn(
        viewModelScope,
        SharingStarted.WhileSubscribed(5_000),
        null
    )

    val unreadCount = notificationsRepository.unreadCount.stateIn(
        viewModelScope,
        SharingStarted.WhileSubscribed(5_000),
        0
    )

    val biometricEnabled = preferences.biometricEnabled.stateIn(
        viewModelScope,
        SharingStarted.WhileSubscribed(5_000),
        false
    )

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()

    private val _offline = MutableStateFlow(false)
    val offline: StateFlow<Boolean> = _offline.asStateFlow()

    init {
        load()
    }

    fun load() {
        viewModelScope.launch {
            _isLoading.value = true
            _error.value = null
            when (val result = repository.refresh()) {
                is DashboardResult.Success -> _offline.value = false
                DashboardResult.Offline -> {
                    _offline.value = true
                    if (dashboard.value == null) {
                        _error.value = "You're offline. Connect to load your dashboard."
                    }
                }
                DashboardResult.SignedOut -> authRepository.handleSessionExpired()
                is DashboardResult.Failure -> _error.value = result.message
            }
            _isLoading.value = false
        }
    }

    fun setBiometricEnabled(enabled: Boolean) {
        viewModelScope.launch { preferences.setBiometricEnabled(enabled) }
    }

    fun logout() {
        viewModelScope.launch { authRepository.logout() }
    }
}

