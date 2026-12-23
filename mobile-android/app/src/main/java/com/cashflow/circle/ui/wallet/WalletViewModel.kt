package com.cashflow.circle.ui.wallet

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.cashflow.circle.data.api.BankAccountDto
import com.cashflow.circle.data.api.FundOptionsResponse
import com.cashflow.circle.data.repository.AuthRepository
import com.cashflow.circle.data.repository.WalletActionResult
import com.cashflow.circle.data.repository.WalletActionsRepository
import com.cashflow.circle.data.repository.WalletRepository
import com.cashflow.circle.data.repository.WalletResult
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch
import javax.inject.Inject

data class WalletActionsUiState(
    val fundOptions: FundOptionsResponse? = null,
    val bankAccounts: List<BankAccountDto> = emptyList(),
    val fundAmount: String = "",
    val fundReference: String = "",
    val selectedPaymentAccountId: Int? = null,
    val withdrawAmount: String = "",
    val selectedBankAccountId: Int? = null,
    val bankName: String = "",
    val accountName: String = "",
    val accountNumber: String = "",
    val savingsAmount: String = "",
    val lockPeriod: String = "30",
    val goalName: String = "",
    val goalAmount: String = "",
    val isBusy: Boolean = false,
    val error: String? = null,
    val success: String? = null
)

@HiltViewModel
class WalletViewModel @Inject constructor(
    private val repository: WalletRepository,
    private val actionsRepository: WalletActionsRepository,
    private val authRepository: AuthRepository
) : ViewModel() {

    val snapshot = repository.snapshot.stateIn(
        viewModelScope,
        SharingStarted.WhileSubscribed(5_000),
        com.cashflow.circle.data.api.WalletSnapshot()
    )

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()

    private val _actions = MutableStateFlow(WalletActionsUiState())
    val actions: StateFlow<WalletActionsUiState> = _actions.asStateFlow()

    init {
        load()
        loadActions()
    }

    fun load() {
        viewModelScope.launch {
            _isLoading.value = true
            _error.value = null
            when (val result = repository.refresh()) {
                WalletResult.Success -> Unit
                WalletResult.Offline -> _error.value = "You're offline. Showing saved wallet details."
                WalletResult.SignedOut -> authRepository.handleSessionExpired()
                is WalletResult.Failure -> _error.value = result.message
            }
            _isLoading.value = false
        }
    }

    fun loadActions() {
        if (_actions.value.isBusy) return
        viewModelScope.launch {
            _actions.value = _actions.value.copy(isBusy = true, error = null)
            when (val result = actionsRepository.fundOptions()) {
                is WalletActionResult.Success -> _actions.value = _actions.value.copy(
                    fundOptions = result.data,
                    selectedPaymentAccountId = result.data.paymentAccounts
                        .firstOrNull { it.isActive }?.id
                        ?: result.data.paymentAccounts.firstOrNull()?.id
                )
                is WalletActionResult.Failure -> _actions.value = _actions.value.copy(error = result.message)
                WalletActionResult.Offline -> _actions.value = _actions.value.copy(
                    error = "You're offline. Wallet actions are unavailable."
                )
                WalletActionResult.SignedOut -> authRepository.handleSessionExpired()
            }
            when (val result = actionsRepository.bankAccounts()) {
                is WalletActionResult.Success -> {
                    val defaultId = result.data.firstOrNull { it.isDefault }?.id
                    _actions.value = _actions.value.copy(
                        bankAccounts = result.data,
                        selectedBankAccountId = defaultId ?: result.data.firstOrNull()?.id
                    )
                }
                is WalletActionResult.Failure -> _actions.value = _actions.value.copy(error = result.message)
                WalletActionResult.Offline -> _actions.value = _actions.value.copy(
                    error = "You're offline. Wallet actions are unavailable."
                )
                WalletActionResult.SignedOut -> authRepository.handleSessionExpired()
            }
            _actions.value = _actions.value.copy(isBusy = false)
        }
    }

    fun onFundAmountChange(value: String) = setActions { copy(fundAmount = value, error = null, success = null) }

    fun onFundReferenceChange(value: String) = setActions { copy(fundReference = value, error = null, success = null) }

    fun selectPaymentAccount(id: Int) = setActions { copy(selectedPaymentAccountId = id, error = null, success = null) }

    fun onWithdrawAmountChange(value: String) = setActions { copy(withdrawAmount = value, error = null, success = null) }

    fun selectBankAccount(id: Int) = setActions { copy(selectedBankAccountId = id, error = null, success = null) }

    fun onBankNameChange(value: String) = setActions { copy(bankName = value, error = null, success = null) }

    fun onAccountNameChange(value: String) = setActions { copy(accountName = value, error = null, success = null) }

    fun onAccountNumberChange(value: String) = setActions { copy(accountNumber = value, error = null, success = null) }

    fun fundWallet() {
        val state = _actions.value
        val amount = state.fundAmount.toDoubleOrNull()
        val paymentAccountId = state.selectedPaymentAccountId
        if (amount == null || amount <= 0.0) {
            setActions { copy(error = "Enter a valid amount.") }
            return
        }
        if (paymentAccountId == null) {
            setActions { copy(error = "Select a payment account.") }
            return
        }
        viewModelScope.launch {
            if (!beginAction()) return@launch
            handleResult(
                actionsRepository.fund(amount, paymentAccountId, state.fundReference),
                onSuccess = { response ->
                    setActions {
                        copy(
                            isBusy = false,
                            fundAmount = "",
                            fundReference = "",
                            success = response.message ?: "Funding request submitted."
                        )
                    }
                    load()
                },
                onError = { message -> setActions { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun withdraw() {
        val state = _actions.value
        val amount = state.withdrawAmount.toDoubleOrNull()
        val bankAccountId = state.selectedBankAccountId
        if (amount == null || amount < 100.0) {
            setActions { copy(error = "Minimum withdrawal is ₦100.") }
            return
        }
        if (bankAccountId == null) {
            setActions { copy(error = "Select a bank account.") }
            return
        }
        viewModelScope.launch {
            if (!beginAction()) return@launch
            handleResult(
                actionsRepository.withdraw(amount, bankAccountId),
                onSuccess = { response ->
                    setActions {
                        copy(
                            isBusy = false,
                            withdrawAmount = "",
                            success = response.message ?: "Withdrawal request submitted."
                        )
                    }
                    load()
                },
                onError = { message -> setActions { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun addBankAccount() {
        val state = _actions.value
        val bankName = state.bankName.trim()
        val accountName = state.accountName.trim()
        val accountNumber = state.accountNumber.trim()
        if (bankName.isBlank() || accountName.isBlank() || accountNumber.isBlank()) {
            setActions { copy(error = "Enter bank name, account name, and account number.") }
            return
        }
        viewModelScope.launch {
            if (!beginAction()) return@launch
            handleResult(
                actionsRepository.addBankAccount(bankName, accountName, accountNumber),
                onSuccess = { message ->
                    setActions {
                        copy(
                            isBusy = false,
                            bankName = "",
                            accountName = "",
                            accountNumber = "",
                            success = message ?: "Bank account added."
                        )
                    }
                    loadActions()
                },
                onError = { message -> setActions { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun setDefaultBankAccount(id: Int) {
        viewModelScope.launch {
            if (!beginAction()) return@launch
            handleResult(
                actionsRepository.setDefaultBankAccount(id),
                onSuccess = { message ->
                    setActions { copy(isBusy = false, success = message ?: "Default bank account updated.") }
                    loadActions()
                },
                onError = { message -> setActions { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun deleteBankAccount(id: Int) {
        viewModelScope.launch {
            if (!beginAction()) return@launch
            handleResult(
                actionsRepository.deleteBankAccount(id),
                onSuccess = { message ->
                    setActions { copy(isBusy = false, success = message ?: "Bank account removed.") }
                    loadActions()
                },
                onError = { message -> setActions { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun onSavingsAmountChange(value: String) = setActions { copy(savingsAmount = value, error = null, success = null) }

    fun onLockPeriodChange(value: String) = setActions { copy(lockPeriod = value, error = null, success = null) }

    fun onGoalNameChange(value: String) = setActions { copy(goalName = value, error = null, success = null) }

    fun onGoalAmountChange(value: String) = setActions { copy(goalAmount = value, error = null, success = null) }

    fun depositTargetSavings() = runSavingsAction { amount -> actionsRepository.depositTargetSavings(amount) }

    fun withdrawTargetSavings() = runSavingsAction { amount -> actionsRepository.withdrawTargetSavings(amount) }

    fun depositAssetSavings() = runSavingsAction { amount -> actionsRepository.depositAssetSavings(amount) }

    fun withdrawAssetSavings() = runSavingsAction { amount -> actionsRepository.withdrawAssetSavings(amount) }

    fun withdrawSafelock() = runSavingsAction { amount -> actionsRepository.withdrawSafelock(amount) }

    fun depositSafelock() {
        val amount = validSavingsAmount() ?: return
        val lockPeriod = _actions.value.lockPeriod.toIntOrNull()
        if (lockPeriod == null || lockPeriod < 30) {
            setActions { copy(error = "Lock period must be at least 30 days.") }
            return
        }
        viewModelScope.launch {
            if (!beginAction()) return@launch
            handleResult(
                actionsRepository.depositSafelock(amount, lockPeriod),
                onSuccess = ::completeSavingsAction,
                onError = { message -> setActions { copy(isBusy = false, error = message) } }
            )
        }
    }

    fun saveTargetSavingsGoal() = runSavingsGoal { name, amount ->
        actionsRepository.saveTargetSavingsGoal(name, amount)
    }

    fun saveAssetSavingsGoal() = runSavingsGoal { name, amount ->
        actionsRepository.saveAssetSavingsGoal(name, amount)
    }

    private fun runSavingsAction(
        action: suspend (Double) -> WalletActionResult<String?>
    ) {
        val amount = validSavingsAmount() ?: return
        viewModelScope.launch {
            if (!beginAction()) return@launch
            handleResult(
                action(amount),
                onSuccess = ::completeSavingsAction,
                onError = { message -> setActions { copy(isBusy = false, error = message) } }
            )
        }
    }

    private fun runSavingsGoal(
        action: suspend (String?, Double) -> WalletActionResult<String?>
    ) {
        val state = _actions.value
        val amount = state.goalAmount.toDoubleOrNull()
        if (amount == null || amount < 1.0) {
            setActions { copy(error = "Enter a valid goal amount.") }
            return
        }
        val name = state.goalName.takeIf { it.isNotBlank() }
        viewModelScope.launch {
            if (!beginAction()) return@launch
            handleResult(
                action(name, amount),
                onSuccess = ::completeSavingsAction,
                onError = { message -> setActions { copy(isBusy = false, error = message) } }
            )
        }
    }

    private fun validSavingsAmount(): Double? {
        val amount = _actions.value.savingsAmount.toDoubleOrNull()
        if (amount == null || amount < 100.0) {
            setActions { copy(error = "Minimum savings amount is ₦100.") }
            return null
        }
        return amount
    }

    private fun completeSavingsAction(message: String?) {
        setActions {
            copy(
                isBusy = false,
                savingsAmount = "",
                goalName = "",
                goalAmount = "",
                success = message ?: "Savings updated."
            )
        }
        load()
    }

    private fun beginAction(): Boolean {
        if (_actions.value.isBusy) return false
        _actions.value = _actions.value.copy(isBusy = true, error = null, success = null)
        return true
    }

    private fun setActions(transform: WalletActionsUiState.() -> WalletActionsUiState) {
        _actions.value = _actions.value.transform()
    }

    private suspend fun <T> handleResult(
        result: WalletActionResult<T>,
        onSuccess: (T) -> Unit,
        onError: (String) -> Unit
    ) {
        when (result) {
            is WalletActionResult.Success -> onSuccess(result.data)
            is WalletActionResult.Failure -> onError(result.message)
            WalletActionResult.Offline -> onError("No internet connection. Check your connection and try again.")
            WalletActionResult.SignedOut -> authRepository.handleSessionExpired()
        }
    }
}

