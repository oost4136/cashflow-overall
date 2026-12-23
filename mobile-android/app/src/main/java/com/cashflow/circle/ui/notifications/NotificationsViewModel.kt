package com.cashflow.circle.ui.notifications

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.cashflow.circle.data.repository.AuthRepository
import com.cashflow.circle.data.repository.AuthState
import com.cashflow.circle.data.repository.NotificationResult
import com.cashflow.circle.data.repository.NotificationsRepository
import com.cashflow.circle.data.repository.ProfileRepository
import com.cashflow.circle.data.repository.ProfileResult
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch
import javax.inject.Inject

data class NotificationPreferencesUiState(
    val paymentReminder: Boolean = true,
    val paymentOverdue: Boolean = true,
    val payoutReady: Boolean = true,
    val penaltyApplied: Boolean = true,
    val isSaving: Boolean = false
)

@HiltViewModel
class NotificationsViewModel @Inject constructor(
    private val repository: NotificationsRepository,
    private val profileRepository: ProfileRepository,
    private val authRepository: AuthRepository
) : ViewModel() {

    val notifications = repository.cachedNotifications.stateIn(
        viewModelScope,
        SharingStarted.WhileSubscribed(5_000),
        emptyList()
    )

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()

    private val _preferences = MutableStateFlow(NotificationPreferencesUiState())
    val preferences: StateFlow<NotificationPreferencesUiState> = _preferences.asStateFlow()

    init {
        (authRepository.state.value as? AuthState.SignedIn)?.user?.notificationPreferences?.let { saved ->
            _preferences.value = _preferences.value.copy(
                paymentReminder = saved.paymentReminder,
                paymentOverdue = saved.paymentOverdue,
                payoutReady = saved.payoutReady,
                penaltyApplied = saved.penaltyApplied
            )
        }
        load()
    }

    fun load() {
        viewModelScope.launch {
            _isLoading.value = true
            _error.value = null
            when (val result = repository.refresh()) {
                is NotificationResult.Success -> Unit
                NotificationResult.Offline -> _error.value = "You're offline. Showing saved notifications."
                NotificationResult.SignedOut -> authRepository.handleSessionExpired()
                is NotificationResult.Failure -> _error.value = result.message
            }
            _isLoading.value = false
        }
    }

    fun markRead(id: String) {
        viewModelScope.launch {
            repository.markRead(id)?.let { _error.value = it }
        }
    }

    fun markAllRead() {
        viewModelScope.launch {
            repository.markAllRead()?.let { _error.value = it }
        }
    }

    fun onPreferenceChange(key: String, enabled: Boolean) {
        _preferences.value = when (key) {
            "paymentReminder" -> _preferences.value.copy(paymentReminder = enabled)
            "paymentOverdue" -> _preferences.value.copy(paymentOverdue = enabled)
            "payoutReady" -> _preferences.value.copy(payoutReady = enabled)
            "penaltyApplied" -> _preferences.value.copy(penaltyApplied = enabled)
            else -> _preferences.value
        }
    }

    fun savePreferences() {
        val current = _preferences.value
        viewModelScope.launch {
            _preferences.value = current.copy(isSaving = true)
            _error.value = null
            when (
                val result = profileRepository.updateNotificationPreferences(
                    paymentReminder = current.paymentReminder,
                    paymentOverdue = current.paymentOverdue,
                    payoutReady = current.payoutReady,
                    penaltyApplied = current.penaltyApplied
                )
            ) {
                is ProfileResult.Success -> {
                    val saved = result.data.preferences
                    if (saved != null) {
                        _preferences.value = current.copy(
                            paymentReminder = saved.paymentReminder,
                            paymentOverdue = saved.paymentOverdue,
                            payoutReady = saved.payoutReady,
                            penaltyApplied = saved.penaltyApplied,
                            isSaving = false
                        )
                        val user = (authRepository.state.value as? AuthState.SignedIn)?.user
                        if (user != null) authRepository.updateUser(user.copy(notificationPreferences = saved))
                    } else {
                        _preferences.value = current.copy(isSaving = false)
                    }
                }

                ProfileResult.Offline -> {
                    _preferences.value = current.copy(isSaving = false)
                    _error.value = "You're offline. Preferences were not saved."
                }

                ProfileResult.SignedOut -> {
                    _preferences.value = current.copy(isSaving = false)
                    authRepository.handleSessionExpired()
                }

                is ProfileResult.Failure -> {
                    _preferences.value = current.copy(isSaving = false)
                    _error.value = result.message
                }
            }
        }
    }
}

