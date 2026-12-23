package com.cashflow.circle.ui.support

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.cashflow.circle.data.api.CreateTicketRequest
import com.cashflow.circle.data.api.FaqDto
import com.cashflow.circle.data.api.SupportTicketDto
import com.cashflow.circle.data.repository.AuthRepository
import com.cashflow.circle.data.repository.SupportRepository
import com.cashflow.circle.data.repository.SupportResult
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import javax.inject.Inject

data class SupportUiState(
    val faqs: List<FaqDto> = emptyList(),
    val tickets: List<SupportTicketDto> = emptyList(),
    val name: String = "",
    val subject: String = "",
    val message: String = "",
    val isLoading: Boolean = false,
    val isSubmitting: Boolean = false,
    val error: String? = null,
    val success: String? = null
)

@HiltViewModel
class SupportViewModel @Inject constructor(
    private val repository: SupportRepository,
    private val authRepository: AuthRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(SupportUiState())
    val uiState: StateFlow<SupportUiState> = _uiState.asStateFlow()

    init {
        load()
    }

    fun load() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            when (val result = repository.refresh()) {
                SupportResult.Success -> Unit
                SupportResult.Offline -> _uiState.value = _uiState.value.copy(
                    error = "You're offline. Please try again when connected."
                )
                SupportResult.SignedOut -> authRepository.handleSessionExpired()
                is SupportResult.Failure -> _uiState.value = _uiState.value.copy(error = result.message)
            }
            _uiState.value = _uiState.value.copy(isLoading = false)
            repository.snapshot.value.let { snapshot ->
                _uiState.value = _uiState.value.copy(
                    faqs = snapshot.faqs,
                    tickets = snapshot.tickets
                )
            }
        }
    }

    fun onNameChange(value: String) {
        _uiState.value = _uiState.value.copy(name = value, success = null)
    }

    fun onSubjectChange(value: String) {
        _uiState.value = _uiState.value.copy(subject = value, success = null)
    }

    fun onMessageChange(value: String) {
        _uiState.value = _uiState.value.copy(message = value, success = null)
    }

    fun submitTicket() {
        val state = _uiState.value
        val name = state.name.trim()
        val subject = state.subject.trim()
        val message = state.message.trim()
        if (name.isBlank() || subject.isBlank() || message.isBlank()) {
            _uiState.value = state.copy(error = "Enter your name, subject, and message.")
            return
        }
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isSubmitting = true, error = null, success = null)
            val error = repository.createTicket(CreateTicketRequest(name, subject = subject, message = message))
            if (error != null) {
                _uiState.value = _uiState.value.copy(isSubmitting = false, error = error)
                return@launch
            }
            repository.snapshot.value.let { snapshot ->
                _uiState.value = _uiState.value.copy(
                    faqs = snapshot.faqs,
                    tickets = snapshot.tickets
                )
            }
            _uiState.value = _uiState.value.copy(
                isSubmitting = false,
                subject = "",
                message = "",
                success = "Your ticket has been submitted."
            )
        }
    }
}

