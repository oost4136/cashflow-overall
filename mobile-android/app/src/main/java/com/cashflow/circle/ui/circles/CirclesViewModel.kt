package com.cashflow.circle.ui.circles

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.cashflow.circle.data.repository.AuthRepository
import com.cashflow.circle.data.repository.CircleActionResult
import com.cashflow.circle.data.repository.CircleListResult
import com.cashflow.circle.data.repository.CirclesRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch
import javax.inject.Inject

enum class CircleTab { AVAILABLE, MINE }

@HiltViewModel
class CirclesViewModel @Inject constructor(
    private val repository: CirclesRepository,
    private val authRepository: AuthRepository
) : ViewModel() {

    val snapshot = repository.circles.stateIn(
        viewModelScope,
        SharingStarted.WhileSubscribed(5_000),
        com.cashflow.circle.data.api.CirclesSnapshot()
    )

    private val _tab = MutableStateFlow(CircleTab.AVAILABLE)
    val tab: StateFlow<CircleTab> = _tab.asStateFlow()

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _message = MutableStateFlow<String?>(null)
    val message: StateFlow<String?> = _message.asStateFlow()

    private val _joinedCircleId = MutableStateFlow<Int?>(null)
    val joinedCircleId: StateFlow<Int?> = _joinedCircleId.asStateFlow()

    init {
        load()
    }

    fun setTab(tab: CircleTab) {
        _tab.value = tab
    }

    fun load() {
        viewModelScope.launch {
            _isLoading.value = true
            _message.value = null
            when (val result = repository.refreshCircles()) {
                CircleListResult.Success -> Unit
                CircleListResult.Offline -> _message.value = "You're offline. Showing saved circles."
                CircleListResult.SignedOut -> authRepository.handleSessionExpired()
                is CircleListResult.Failure -> _message.value = result.message
            }
            _isLoading.value = false
        }
    }

    fun join(circleId: Int) {
        viewModelScope.launch {
            _isLoading.value = true
            _message.value = null
            when (val result = repository.join(circleId)) {
                is CircleActionResult.Success -> {
                    _message.value = result.message ?: "You joined the circle."
                    _tab.value = CircleTab.MINE
                    _joinedCircleId.value = circleId
                }
                CircleActionResult.Offline -> _message.value = "You're offline. Connect to the internet and try again."
                CircleActionResult.SignedOut -> authRepository.handleSessionExpired()
                is CircleActionResult.Failure -> _message.value = result.message
            }
            _isLoading.value = false
        }
    }

    fun consumeJoinedCircle() {
        _joinedCircleId.value = null
    }
}

