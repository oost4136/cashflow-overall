package com.cashflow.circle.ui.circles

import androidx.lifecycle.SavedStateHandle
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.cashflow.circle.data.api.CircleDetailSnapshot
import com.cashflow.circle.data.repository.AuthRepository
import com.cashflow.circle.data.repository.CircleDetailResult
import com.cashflow.circle.data.repository.CirclesRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch
import javax.inject.Inject

@HiltViewModel
class CircleDetailViewModel @Inject constructor(
    private val repository: CirclesRepository,
    private val authRepository: AuthRepository,
    savedStateHandle: SavedStateHandle
) : ViewModel() {

    private val circleId: Int = savedStateHandle.get<String>("circleId")?.toIntOrNull()
        ?: savedStateHandle.get<Int>("circleId")
        ?: 0

    val snapshot = repository.detail(circleId).stateIn(
        viewModelScope,
        SharingStarted.WhileSubscribed(5_000),
        CircleDetailSnapshot()
    )

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _message = MutableStateFlow<String?>(null)
    val message: StateFlow<String?> = _message.asStateFlow()

    init {
        load()
    }

    fun load() {
        if (circleId == 0) {
            _message.value = "Circle not found."
            return
        }
        viewModelScope.launch {
            _isLoading.value = true
            _message.value = null
            when (val result = repository.refreshDetail(circleId)) {
                CircleDetailResult.Success -> Unit
                CircleDetailResult.Offline -> _message.value = "You're offline. Showing saved circle details."
                CircleDetailResult.SignedOut -> authRepository.handleSessionExpired()
                is CircleDetailResult.Failure -> _message.value = result.message
            }
            _isLoading.value = false
        }
    }

    fun pay() {
        if (circleId == 0) return
        viewModelScope.launch {
            _isLoading.value = true
            _message.value = null
            val error = repository.pay(circleId)
            _message.value = error ?: "Contribution paid successfully."
            _isLoading.value = false
        }
    }
}

