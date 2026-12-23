package com.cashflow.circle.ui.profile

import android.net.Uri
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.cashflow.circle.data.api.ChangePasswordRequest
import com.cashflow.circle.data.api.UpdateProfileRequest
import com.cashflow.circle.data.api.UserDto
import com.cashflow.circle.data.repository.AuthRepository
import com.cashflow.circle.data.repository.AuthState
import com.cashflow.circle.data.repository.ProfileRepository
import com.cashflow.circle.data.repository.ProfileResult
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch
import javax.inject.Inject

data class ProfileUiState(
    val user: UserDto? = null,
    val name: String = "",
    val username: String = "",
    val email: String = "",
    val phone: String = "",
    val currentPassword: String = "",
    val password: String = "",
    val passwordConfirmation: String = "",
    val bvn: String = "",
    val twoFactorCode: String = "",
    val disablePassword: String = "",
    val paymentReminder: Boolean = true,
    val paymentOverdue: Boolean = true,
    val payoutReady: Boolean = true,
    val penaltyApplied: Boolean = true,
    val twoFactorSecret: String? = null,
    val recoveryCodes: List<String> = emptyList(),
    val isLoading: Boolean = false,
    val isBusy: Boolean = false,
    val error: String? = null,
    val success: String? = null
)

@HiltViewModel
class ProfileViewModel @Inject constructor(
    private val repository: ProfileRepository,
    private val authRepository: AuthRepository
) : ViewModel() {

    val user: StateFlow<UserDto?> = authRepository.state
        .map { (it as? AuthState.SignedIn)?.user }
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5_000), null)

    private val _uiState = MutableStateFlow(ProfileUiState())
    val uiState: StateFlow<ProfileUiState> = _uiState.asStateFlow()

    init {
        load()
        viewModelScope.launch { user.first()?.let(::applyUser) }
    }

    fun load() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            handleResult(
                repository.me(),
                onSuccess = ::applyUser,
                onError = { message -> _uiState.value = _uiState.value.copy(error = message) }
            )
            _uiState.value = _uiState.value.copy(isLoading = false)
        }
    }

    fun onNameChange(value: String) = update { copy(name = value, error = null, success = null) }

    fun onUsernameChange(value: String) = update { copy(username = value, error = null, success = null) }

    fun onEmailChange(value: String) = update { copy(email = value, error = null, success = null) }

    fun onPhoneChange(value: String) = update { copy(phone = value, error = null, success = null) }

    fun onCurrentPasswordChange(value: String) = update { copy(currentPassword = value, error = null, success = null) }

    fun onPasswordChange(value: String) = update { copy(password = value, error = null, success = null) }

    fun onPasswordConfirmationChange(value: String) =
        update { copy(passwordConfirmation = value, error = null, success = null) }

    fun onBvnChange(value: String) = update { copy(bvn = value, error = null, success = null) }

    fun onTwoFactorCodeChange(value: String) = update { copy(twoFactorCode = value, error = null, success = null) }

    fun onDisablePasswordChange(value: String) = update { copy(disablePassword = value, error = null, success = null) }

    fun onPreferenceChange(key: String, value: Boolean) = update {
        when (key) {
            "paymentReminder" -> copy(paymentReminder = value)
            "paymentOverdue" -> copy(paymentOverdue = value)
            "payoutReady" -> copy(payoutReady = value)
            "penaltyApplied" -> copy(penaltyApplied = value)
            else -> this
        }.copy(error = null, success = null)
    }

    fun saveProfile() {
        val state = _uiState.value
        if (state.name.isBlank() || state.username.isBlank()) {
            update { copy(error = "Name and username are required.") }
            return
        }
        viewModelScope.launch {
            update { copy(isBusy = true, error = null, success = null) }
            handleResult(
                repository.updateProfile(
                    UpdateProfileRequest(
                        name = state.name.trim(),
                        username = state.username.trim(),
                        email = state.email.trim().takeIf { it.isNotBlank() },
                        phone = state.phone.trim().takeIf { it.isNotBlank() }
                    )
                ),
                onSuccess = { result ->
                    applyUser(result)
                    update { copy(isBusy = false, success = "Profile updated.") }
                },
                onError = { message -> update { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun uploadAvatar(uri: Uri) {
        viewModelScope.launch {
            update { copy(isBusy = true, error = null, success = null) }
            handleResult(
                repository.uploadAvatar(uri),
                onSuccess = { result ->
                    applyUser(result)
                    update { copy(isBusy = false, success = "Profile photo updated.") }
                },
                onError = { message -> update { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun changePassword() {
        val state = _uiState.value
        if (state.password.isBlank() || state.password != state.passwordConfirmation) {
            update { copy(error = "Passwords do not match.") }
            return
        }
        viewModelScope.launch {
            update { copy(isBusy = true, error = null, success = null) }
            handleResult(
                repository.changePassword(
                    ChangePasswordRequest(
                        currentPassword = state.currentPassword,
                        password = state.password,
                        passwordConfirmation = state.passwordConfirmation
                    )
                ),
                onSuccess = { response ->
                    update {
                        copy(
                            isBusy = false,
                            currentPassword = "",
                            password = "",
                            passwordConfirmation = "",
                            success = response.message ?: "Password updated."
                        )
                    }
                },
                onError = { message -> update { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun verifyBvn() {
        val bvn = _uiState.value.bvn.trim()
        if (bvn.isBlank()) {
            update { copy(error = "Enter your BVN.") }
            return
        }
        viewModelScope.launch {
            update { copy(isBusy = true, error = null, success = null) }
            handleResult(
                repository.verifyBvn(bvn),
                onSuccess = { response ->
                    load()
                    update { copy(isBusy = false, bvn = "", success = response.message ?: "BVN verified.") }
                },
                onError = { message -> update { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun setupTwoFactor() {
        viewModelScope.launch {
            update { copy(isBusy = true, error = null, success = null) }
            handleResult(
                repository.twoFactorSetup(),
                onSuccess = { response ->
                    update {
                        copy(
                            isBusy = false,
                            twoFactorSecret = response.secret,
                            success = response.message ?: "Add this secret to your authenticator app."
                        )
                    }
                },
                onError = { message -> update { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun confirmTwoFactor() {
        val code = _uiState.value.twoFactorCode.trim()
        if (code.isBlank()) {
            update { copy(error = "Enter the code from your authenticator app.") }
            return
        }
        viewModelScope.launch {
            update { copy(isBusy = true, error = null, success = null) }
            handleResult(
                repository.confirmTwoFactor(code),
                onSuccess = { response ->
                    load()
                    update {
                        copy(
                            isBusy = false,
                            twoFactorCode = "",
                            twoFactorSecret = null,
                            recoveryCodes = response.recoveryCodes,
                            success = response.message ?: "Two-factor authentication enabled."
                        )
                    }
                },
                onError = { message -> update { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun disableTwoFactor() {
        val password = _uiState.value.disablePassword
        if (password.isBlank()) {
            update { copy(error = "Enter your password to disable two-factor authentication.") }
            return
        }
        viewModelScope.launch {
            update { copy(isBusy = true, error = null, success = null) }
            handleResult(
                repository.disableTwoFactor(password),
                onSuccess = { response ->
                    load()
                    update {
                        copy(
                            isBusy = false,
                            disablePassword = "",
                            success = response.message ?: "Two-factor authentication disabled."
                        )
                    }
                },
                onError = { message -> update { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun showRecoveryCodes() {
        viewModelScope.launch {
            update { copy(isBusy = true, error = null, success = null) }
            handleResult(
                repository.recoveryCodes(),
                onSuccess = { response ->
                    update {
                        copy(
                            isBusy = false,
                            recoveryCodes = response.recoveryCodes,
                            success = if (response.recoveryCodes.isEmpty()) "No recovery codes available." else null
                        )
                    }
                },
                onError = { message -> update { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun saveNotificationPreferences() {
        val state = _uiState.value
        viewModelScope.launch {
            update { copy(isBusy = true, error = null, success = null) }
            handleResult(
                repository.updateNotificationPreferences(
                    paymentReminder = state.paymentReminder,
                    paymentOverdue = state.paymentOverdue,
                    payoutReady = state.payoutReady,
                    penaltyApplied = state.penaltyApplied
                ),
                onSuccess = { response ->
                    response.preferences?.let { preferences ->
                        update {
                            copy(
                                paymentReminder = preferences.paymentReminder,
                                paymentOverdue = preferences.paymentOverdue,
                                payoutReady = preferences.payoutReady,
                                penaltyApplied = preferences.penaltyApplied
                            )
                        }
                    }
                    load()
                    update {
                        copy(
                            isBusy = false,
                            success = response.message ?: "Notification preferences saved."
                        )
                    }
                },
                onError = { message -> update { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun logout() {
        viewModelScope.launch { authRepository.logout() }
    }

    private fun applyUser(user: UserDto) {
        val preferences = user.notificationPreferences
        _uiState.value = _uiState.value.copy(
            user = user,
            name = user.name,
            username = user.username.orEmpty(),
            email = user.email.orEmpty(),
            phone = user.phone.orEmpty(),
            paymentReminder = preferences?.paymentReminder ?: true,
            paymentOverdue = preferences?.paymentOverdue ?: true,
            payoutReady = preferences?.payoutReady ?: true,
            penaltyApplied = preferences?.penaltyApplied ?: true
        )
        authRepository.updateUser(user)
    }

    private fun update(transform: ProfileUiState.() -> ProfileUiState) {
        _uiState.value = _uiState.value.transform()
    }

    private suspend fun <T> handleResult(
        result: ProfileResult<T>,
        onSuccess: (T) -> Unit,
        onError: (String) -> Unit
    ) {
        when (result) {
            is ProfileResult.Success -> onSuccess(result.data)
            is ProfileResult.Failure -> onError(result.message)
            ProfileResult.Offline -> onError("No internet connection. Check your connection and try again.")
            ProfileResult.SignedOut -> authRepository.handleSessionExpired()
        }
    }
}

