package com.cashflow.circle.ui.profile

import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp

@Composable
fun ProfileScreen(
    viewModel: ProfileViewModel,
    modifier: Modifier = Modifier
) {
    val state by viewModel.uiState.collectAsState()
    var showLogoutConfirm by remember { mutableStateOf(false) }
    val avatarLauncher = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri ->
        if (uri != null) viewModel.uploadAvatar(uri)
    }

    Box(modifier = modifier.fillMaxSize()) {
        LazyColumn(
            modifier = Modifier.fillMaxSize().padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            item {
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    TextButton(onClick = viewModel::load) { Text("Refresh") }
                    TextButton(onClick = { avatarLauncher.launch("image/*") }) { Text("Change photo") }
                }
            }
            state.error?.let {
                item { Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall) }
            }
            state.success?.let {
                item { Text(it, color = MaterialTheme.colorScheme.primary, style = MaterialTheme.typography.bodySmall) }
            }
            if (state.isLoading && state.user == null) {
                item {
                    Box(Modifier.fillMaxWidth().padding(32.dp), contentAlignment = Alignment.Center) {
                        CircularProgressIndicator()
                    }
                }
            }
            state.user?.let { user ->
                item {
                    Card(modifier = Modifier.fillMaxWidth()) {
                        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            Text(user.name, style = MaterialTheme.typography.headlineSmall)
                            Text("@${user.username ?: "—"}", style = MaterialTheme.typography.bodyMedium)
                            user.email?.let { Text(it, style = MaterialTheme.typography.bodySmall) }
                            user.phone?.let { Text(it, style = MaterialTheme.typography.bodySmall) }
                            Text(
                                "BVN: ${if (user.bvnVerified) "Verified" else "Not verified"} · " +
                                    "2FA: ${if (user.twoFactorEnabled) "On" else "Off"}",
                                style = MaterialTheme.typography.bodySmall
                            )
                        }
                    }
                }
            }
            if (state.isBusy) {
                item { LinearProgressIndicator(modifier = Modifier.fillMaxWidth()) }
            }

            item {
                SectionCard("Profile details") {
                    OutlinedTextField(
                        value = state.name,
                        onValueChange = viewModel::onNameChange,
                        label = { Text("Full name") },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = state.username,
                        onValueChange = viewModel::onUsernameChange,
                        label = { Text("Username") },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = state.email,
                        onValueChange = viewModel::onEmailChange,
                        label = { Text("Email") },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = state.phone,
                        onValueChange = viewModel::onPhoneChange,
                        label = { Text("Phone") },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    Button(
                        onClick = viewModel::saveProfile,
                        enabled = !state.isBusy,
                        modifier = Modifier.fillMaxWidth()
                    ) { Text("Save profile") }
                }
            }

            item {
                SectionCard("Change password") {
                    OutlinedTextField(
                        value = state.currentPassword,
                        onValueChange = viewModel::onCurrentPasswordChange,
                        label = { Text("Current password") },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = state.password,
                        onValueChange = viewModel::onPasswordChange,
                        label = { Text("New password") },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = state.passwordConfirmation,
                        onValueChange = viewModel::onPasswordConfirmationChange,
                        label = { Text("Confirm new password") },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    Button(
                        onClick = viewModel::changePassword,
                        enabled = !state.isBusy,
                        modifier = Modifier.fillMaxWidth()
                    ) { Text("Update password") }
                }
            }

            item {
                SectionCard("Identity") {
                    OutlinedTextField(
                        value = state.bvn,
                        onValueChange = viewModel::onBvnChange,
                        label = { Text("BVN") },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    Button(
                        onClick = viewModel::verifyBvn,
                        enabled = !state.isBusy,
                        modifier = Modifier.fillMaxWidth()
                    ) { Text("Verify BVN") }
                }
            }

            item {
                val enabled = state.user?.twoFactorEnabled == true
                SectionCard(if (enabled) "Two-factor authentication" else "Enable two-factor authentication") {
                    if (enabled) {
                        OutlinedTextField(
                            value = state.disablePassword,
                            onValueChange = viewModel::onDisablePasswordChange,
                            label = { Text("Password") },
                            modifier = Modifier.fillMaxWidth(),
                            singleLine = true
                        )
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            Button(
                                onClick = viewModel::disableTwoFactor,
                                enabled = !state.isBusy,
                                modifier = Modifier.weight(1f)
                            ) { Text("Disable 2FA") }
                            Button(
                                onClick = viewModel::showRecoveryCodes,
                                enabled = !state.isBusy,
                                modifier = Modifier.weight(1f)
                            ) { Text("Recovery codes") }
                        }
                    } else {
                        Button(
                            onClick = viewModel::setupTwoFactor,
                            enabled = !state.isBusy,
                            modifier = Modifier.fillMaxWidth()
                        ) { Text("Generate setup secret") }
                        state.twoFactorSecret?.let { secret ->
                            Text("Secret: $secret", style = MaterialTheme.typography.bodySmall)
                        }
                        OutlinedTextField(
                            value = state.twoFactorCode,
                            onValueChange = viewModel::onTwoFactorCodeChange,
                            label = { Text("Authenticator code") },
                            modifier = Modifier.fillMaxWidth(),
                            singleLine = true
                        )
                        Button(
                            onClick = viewModel::confirmTwoFactor,
                            enabled = !state.isBusy,
                            modifier = Modifier.fillMaxWidth()
                        ) { Text("Confirm and enable") }
                    }
                    state.recoveryCodes.forEach { code ->
                        Text(code, style = MaterialTheme.typography.bodySmall)
                    }
                }
            }

            item {
                SectionCard("Notification preferences") {
                    PreferenceRow("Payment reminders", state.paymentReminder) { viewModel.onPreferenceChange("paymentReminder", it) }
                    PreferenceRow("Overdue payment alerts", state.paymentOverdue) { viewModel.onPreferenceChange("paymentOverdue", it) }
                    PreferenceRow("Payout ready", state.payoutReady) { viewModel.onPreferenceChange("payoutReady", it) }
                    PreferenceRow("Penalty applied", state.penaltyApplied) { viewModel.onPreferenceChange("penaltyApplied", it) }
                    Button(
                        onClick = viewModel::saveNotificationPreferences,
                        enabled = !state.isBusy,
                        modifier = Modifier.fillMaxWidth()
                    ) { Text("Save notification preferences") }
                }
            }

            item {
                SectionCard("Account") {
                    Button(
                        onClick = { showLogoutConfirm = true },
                        enabled = !state.isBusy,
                        modifier = Modifier.fillMaxWidth()
                    ) { Text("Log out") }
                }
            }
        }

        if (showLogoutConfirm) {
            AlertDialog(
                onDismissRequest = { showLogoutConfirm = false },
                title = { Text("Log out?") },
                text = { Text("You will need to sign in again on this device.") },
                confirmButton = {
                    TextButton(onClick = {
                        showLogoutConfirm = false
                        viewModel.logout()
                    }) { Text("Log out") }
                },
                dismissButton = {
                    TextButton(onClick = { showLogoutConfirm = false }) { Text("Cancel") }
                }
            )
        }
    }
}

@Composable
private fun SectionCard(title: String, content: @Composable () -> Unit) {
    Card(modifier = Modifier.fillMaxWidth()) {
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Text(title, style = MaterialTheme.typography.titleMedium)
            content()
        }
    }
}

@Composable
private fun PreferenceRow(label: String, checked: Boolean, onCheckedChange: (Boolean) -> Unit) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Text(label, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.weight(1f))
        Switch(checked = checked, onCheckedChange = onCheckedChange)
    }
}
