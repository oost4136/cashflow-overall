package com.cashflow.circle.ui.wallet

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.cashflow.circle.data.api.SavingsGoalDto
import com.cashflow.circle.data.api.TransactionDto
import com.cashflow.circle.data.api.VirtualAccountDto
import com.cashflow.circle.data.api.WalletDetailsDto
import com.cashflow.circle.data.api.WithdrawalRequestDto
import com.cashflow.circle.ui.theme.BgCard
import com.cashflow.circle.ui.theme.Primary
import com.cashflow.circle.ui.theme.Secondary
import com.cashflow.circle.ui.theme.TextInverse
import com.cashflow.circle.ui.theme.TextSecondary
import java.time.Instant
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun WalletScreen(
    viewModel: WalletViewModel,
    modifier: Modifier = Modifier
) {
    val snapshot by viewModel.snapshot.collectAsState()
    val actions by viewModel.actions.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()
    val error by viewModel.error.collectAsState()

    PullToRefreshBox(
        isRefreshing = isLoading && snapshot.wallet != null,
        onRefresh = {
            viewModel.load()
            viewModel.loadActions()
        },
        modifier = modifier.fillMaxSize()
    ) {
    Column(
        modifier = Modifier.fillMaxSize().padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        TextButton(onClick = {
            viewModel.load()
            viewModel.loadActions()
        }) { Text("Refresh") }

        when {
            isLoading && snapshot.wallet == null -> Box(
                modifier = Modifier.fillMaxSize(),
                contentAlignment = Alignment.Center
            ) { CircularProgressIndicator() }

            snapshot.wallet == null -> Column(
                modifier = Modifier.fillMaxSize(),
                verticalArrangement = Arrangement.Center,
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                error?.let { Text(it, color = MaterialTheme.colorScheme.error) }
                Button(onClick = viewModel::load) { Text("Try again") }
            }

            else -> LazyColumn(
                modifier = Modifier.fillMaxSize(),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                error?.let {
                    item { Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall) }
                }
                item { BalanceCard(snapshot.wallet!!) }
                snapshot.wallet!!.virtualAccount?.let { item { VirtualAccountCard(it) } }
                item { ActionStatusCard(actions) }
                item { FundingCard(actions, viewModel) }
                item { WithdrawalCard(actions, viewModel) }
                snapshot.pendingWithdrawal?.let { item { PendingWithdrawalCard(it) } }
                item { BankAccountsCard(actions, viewModel) }
                snapshot.wallet!!.targetSavingsGoal?.let { item { GoalCard(it, "Target savings") } }
                snapshot.wallet!!.assetSavingsGoal?.let { item { GoalCard(it, "Asset savings") } }
                item { SavingsCard(actions, viewModel) }
                item { Text("Money history", style = MaterialTheme.typography.titleMedium) }
                if (snapshot.transactions.isEmpty()) {
                    item { Text("No transactions yet.", style = MaterialTheme.typography.bodySmall) }
                } else {
                    items(snapshot.transactions, key = { it.id }) { transaction ->
                        TransactionCard(transaction)
                    }
                }
            }
        }
    }
    }
}

@Composable
private fun BalanceCard(wallet: WalletDetailsDto) {
    Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Text("My Available Balance", style = MaterialTheme.typography.titleMedium)
            Text(money(wallet.availableBalance), style = MaterialTheme.typography.headlineMedium, color = Primary)
            Text("Total: ${money(wallet.totalBalance)}", style = MaterialTheme.typography.bodyMedium, color = TextSecondary)
            Text("Locked: ${money(wallet.lockedBalance)}", style = MaterialTheme.typography.bodySmall, color = TextSecondary)
            Text("Savings: ${money(wallet.savingsBalance)}", style = MaterialTheme.typography.bodySmall, color = TextSecondary)
            wallet.pendingFundingTotal?.takeIf { it > 0 }?.let {
                Text("Pending funding: ${money(it)}", style = MaterialTheme.typography.bodySmall)
            }
        }
    }
}

@Composable
private fun ActionStatusCard(state: WalletActionsUiState) {
    if (state.error == null && state.success == null && !state.isBusy) return
    Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
            state.error?.let { Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall) }
            state.success?.let { Text(it, color = Secondary, style = MaterialTheme.typography.bodySmall) }
            if (state.isBusy) LinearProgressIndicator(modifier = Modifier.fillMaxWidth())
        }
    }
}

@Composable
private fun FundingCard(state: WalletActionsUiState, viewModel: WalletViewModel) {
    DetailCard("Fund wallet") {
        OutlinedTextField(
            value = state.fundAmount,
            onValueChange = viewModel::onFundAmountChange,
            label = { Text("Amount") },
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        state.fundOptions?.paymentAccounts?.let { accounts ->
            Text("Payment account", style = MaterialTheme.typography.labelSmall)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                accounts.filter { it.isActive }.forEach { account ->
                    FilterChip(
                        selected = state.selectedPaymentAccountId == account.id,
                        onClick = { viewModel.selectPaymentAccount(account.id) },
                        label = { Text("${account.bankName} •••• ${account.accountNumber.takeLast(4)}") }
                    )
                }
            }
        }
        OutlinedTextField(
            value = state.fundReference,
            onValueChange = viewModel::onFundReferenceChange,
            label = { Text("Reference (optional)") },
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        Button(
            onClick = viewModel::fundWallet,
            enabled = !state.isBusy,
            modifier = Modifier.fillMaxWidth(),
            colors = ButtonDefaults.buttonColors(containerColor = Primary, contentColor = TextInverse)
        ) { Text("Submit funding request") }
    }
}

@Composable
private fun WithdrawalCard(state: WalletActionsUiState, viewModel: WalletViewModel) {
    DetailCard("Cashout") {
        OutlinedTextField(
            value = state.withdrawAmount,
            onValueChange = viewModel::onWithdrawAmountChange,
            label = { Text("Amount") },
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        if (state.bankAccounts.isNotEmpty()) {
            Text("Bank account", style = MaterialTheme.typography.labelSmall)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                state.bankAccounts.forEach { account ->
                    FilterChip(
                        selected = state.selectedBankAccountId == account.id,
                        onClick = { viewModel.selectBankAccount(account.id) },
                        label = { Text("${account.bankName} •••• ${account.accountNumber.takeLast(4)}") }
                    )
                }
            }
        }
        Button(
            onClick = viewModel::withdraw,
            enabled = !state.isBusy,
            modifier = Modifier.fillMaxWidth(),
            colors = ButtonDefaults.buttonColors(containerColor = Secondary, contentColor = TextInverse)
        ) { Text("Submit withdrawal request") }
    }
}

@Composable
private fun BankAccountsCard(state: WalletActionsUiState, viewModel: WalletViewModel) {
    DetailCard("Bank account") {
        state.bankAccounts.forEach { account ->
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Column(modifier = Modifier.weight(1f)) {
                    Text(account.bankName, style = MaterialTheme.typography.bodyMedium)
                    Text(
                        "${account.accountName} · •••• ${account.accountNumber.takeLast(4)}",
                        style = MaterialTheme.typography.bodySmall,
                        color = TextSecondary
                    )
                }
                if (!account.isDefault) {
                    TextButton(onClick = { viewModel.setDefaultBankAccount(account.id) }) { Text("Default") }
                }
                TextButton(onClick = { viewModel.deleteBankAccount(account.id) }) { Text("Delete") }
            }
        }
        OutlinedTextField(
            value = state.bankName,
            onValueChange = viewModel::onBankNameChange,
            label = { Text("Bank name") },
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        OutlinedTextField(
            value = state.accountName,
            onValueChange = viewModel::onAccountNameChange,
            label = { Text("Account name") },
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        OutlinedTextField(
            value = state.accountNumber,
            onValueChange = viewModel::onAccountNumberChange,
            label = { Text("Account number") },
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        Button(
            onClick = viewModel::addBankAccount,
            enabled = !state.isBusy,
            modifier = Modifier.fillMaxWidth()
        ) { Text("Add bank account") }
    }
}

@Composable
private fun SavingsCard(state: WalletActionsUiState, viewModel: WalletViewModel) {
    DetailCard("Savings") {
        OutlinedTextField(
            value = state.savingsAmount,
            onValueChange = viewModel::onSavingsAmountChange,
            label = { Text("Amount") },
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Button(onClick = viewModel::depositTargetSavings, enabled = !state.isBusy, modifier = Modifier.weight(1f)) { Text("Save to target") }
            Button(onClick = viewModel::withdrawTargetSavings, enabled = !state.isBusy, modifier = Modifier.weight(1f)) { Text("From target") }
        }
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Button(onClick = viewModel::depositAssetSavings, enabled = !state.isBusy, modifier = Modifier.weight(1f)) { Text("Save to asset") }
            Button(onClick = viewModel::withdrawAssetSavings, enabled = !state.isBusy, modifier = Modifier.weight(1f)) { Text("From asset") }
        }
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Button(onClick = viewModel::depositSafelock, enabled = !state.isBusy, modifier = Modifier.weight(1f)) { Text("Lock funds") }
            Button(onClick = viewModel::withdrawSafelock, enabled = !state.isBusy, modifier = Modifier.weight(1f)) { Text("From SafeLock") }
        }
        OutlinedTextField(
            value = state.lockPeriod,
            onValueChange = viewModel::onLockPeriodChange,
            label = { Text("Lock period in days") },
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        OutlinedTextField(
            value = state.goalName,
            onValueChange = viewModel::onGoalNameChange,
            label = { Text("Goal name (optional)") },
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        OutlinedTextField(
            value = state.goalAmount,
            onValueChange = viewModel::onGoalAmountChange,
            label = { Text("Goal amount") },
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Button(onClick = viewModel::saveTargetSavingsGoal, enabled = !state.isBusy, modifier = Modifier.weight(1f)) { Text("Target goal") }
            Button(onClick = viewModel::saveAssetSavingsGoal, enabled = !state.isBusy, modifier = Modifier.weight(1f)) { Text("Asset goal") }
        }
    }
}

@Composable
private fun DetailCard(title: String, content: @Composable () -> Unit) {
    Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Text(title, style = MaterialTheme.typography.titleMedium)
            content()
        }
    }
}

@Composable
private fun VirtualAccountCard(account: VirtualAccountDto) {
    Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text("Virtual account", style = MaterialTheme.typography.labelLarge)
            Text(account.number ?: "—", style = MaterialTheme.typography.titleMedium, color = Primary)
            Text(listOfNotNull(account.bank, account.name).joinToString(" · "), style = MaterialTheme.typography.bodySmall)
        }
    }
}

@Composable
private fun PendingWithdrawalCard(withdrawal: WithdrawalRequestDto) {
    Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text("Pending withdrawal", style = MaterialTheme.typography.labelLarge)
            Text(money(withdrawal.netAmount), style = MaterialTheme.typography.titleMedium)
            Text(
                listOfNotNull(withdrawal.bankName, withdrawal.accountNumber, withdrawal.accountName).joinToString(" · "),
                style = MaterialTheme.typography.bodySmall
            )
            Text(withdrawal.status, style = MaterialTheme.typography.bodySmall, color = Secondary)
        }
    }
}

@Composable
private fun GoalCard(goal: SavingsGoalDto, title: String) {
    Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Text(goal.name ?: title, style = MaterialTheme.typography.titleMedium)
            Text("${money(goal.saved)} of ${money(goal.goal)}", style = MaterialTheme.typography.bodyMedium)
            LinearProgressIndicator(
                progress = { (goal.percent / 100.0).toFloat().coerceIn(0f, 1f) },
                modifier = Modifier.fillMaxWidth()
            )
            Text("${goal.percent}% complete", style = MaterialTheme.typography.bodySmall)
        }
    }
}

@Composable
private fun TransactionCard(transaction: TransactionDto) {
    Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Row(modifier = Modifier.fillMaxWidth().padding(16.dp)) {
            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                Text(transaction.type.replace('_', ' '), style = MaterialTheme.typography.titleSmall)
                transaction.description?.let { Text(it, style = MaterialTheme.typography.bodySmall) }
                Text(formatTime(transaction.createdAt), style = MaterialTheme.typography.bodySmall)
            }
            val credit = transaction.balanceAfter > transaction.balanceBefore
            Text(
                text = "${if (credit) "+" else "-"}${money(transaction.amount)}",
                style = MaterialTheme.typography.titleSmall,
                color = if (credit) Secondary else MaterialTheme.colorScheme.error
            )
        }
    }
}

private fun money(value: Double): String = String.format(Locale.getDefault(), "₦%,.2f", value)

private fun formatTime(value: String?): String {
    if (value.isNullOrBlank()) return ""
    val timestamp = runCatching { Instant.parse(value).atZone(ZoneId.systemDefault()) }.getOrNull()
        ?: return value
    return DateTimeFormatter.ofPattern("dd MMM, HH:mm", Locale.getDefault()).format(timestamp)
}
