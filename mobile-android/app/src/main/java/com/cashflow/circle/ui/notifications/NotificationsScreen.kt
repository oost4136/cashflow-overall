package com.cashflow.circle.ui.notifications

import androidx.compose.foundation.clickable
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
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.cashflow.circle.data.api.NotificationDto
import java.time.Instant
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun NotificationsScreen(
    viewModel: NotificationsViewModel,
    modifier: Modifier = Modifier
) {
    val notifications by viewModel.notifications.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()
    val error by viewModel.error.collectAsState()
    val preferences by viewModel.preferences.collectAsState()

    PullToRefreshBox(
        isRefreshing = isLoading && notifications.isNotEmpty(),
        onRefresh = viewModel::load,
        modifier = modifier.fillMaxSize()
    ) {
    Column(
        modifier = Modifier.fillMaxSize().padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            TextButton(onClick = viewModel::markAllRead) { Text("Mark all as read") }
            TextButton(onClick = viewModel::load) { Text("Refresh") }
        }
        error?.let {
            Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall)
        }

        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            item {
                Card(modifier = Modifier.fillMaxWidth()) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Notification preferences", style = MaterialTheme.typography.titleMedium)
                        PreferenceRow("Payment reminders", preferences.paymentReminder) {
                            viewModel.onPreferenceChange("paymentReminder", it)
                        }
                        PreferenceRow("Overdue payments", preferences.paymentOverdue) {
                            viewModel.onPreferenceChange("paymentOverdue", it)
                        }
                        PreferenceRow("Payout ready", preferences.payoutReady) {
                            viewModel.onPreferenceChange("payoutReady", it)
                        }
                        PreferenceRow("Penalties applied", preferences.penaltyApplied) {
                            viewModel.onPreferenceChange("penaltyApplied", it)
                        }
                        Button(
                            onClick = viewModel::savePreferences,
                            enabled = !preferences.isSaving,
                            modifier = Modifier.fillMaxWidth()
                        ) { Text("Save preferences") }
                    }
                }
            }

            item { Text("Notifications", style = MaterialTheme.typography.titleMedium) }

            when {
                isLoading && notifications.isEmpty() -> item {
                    Box(Modifier.fillMaxWidth().padding(32.dp), contentAlignment = Alignment.Center) {
                        CircularProgressIndicator()
                    }
                }

                notifications.isEmpty() -> item {
                    Column(
                        modifier = Modifier.fillMaxWidth().padding(32.dp),
                        verticalArrangement = Arrangement.Center,
                        horizontalAlignment = Alignment.CenterHorizontally
                    ) {
                        Text("No notifications yet.")
                        OutlinedButton(onClick = viewModel::load) { Text("Try again") }
                    }
                }

                else -> items(notifications, key = { it.id }) { notification ->
                    NotificationCard(
                        notification = notification,
                        onClick = { if (!notification.read) viewModel.markRead(notification.id) }
                    )
                }
            }
        }
    }
    }
}

@Composable
private fun PreferenceRow(label: String, checked: Boolean, onChange: (Boolean) -> Unit) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Text(label, style = MaterialTheme.typography.bodyMedium)
        Switch(checked = checked, onCheckedChange = onChange)
    }
}

@Composable
private fun NotificationCard(notification: NotificationDto, onClick: () -> Unit) {
    Card(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(enabled = !notification.read, onClick = onClick)
    ) {
        Row(modifier = Modifier.fillMaxWidth().padding(16.dp)) {
            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                Text(
                    text = notification.title ?: notification.type ?: "Notification",
                    style = MaterialTheme.typography.titleMedium
                )
                notification.message?.let {
                    Text(it, style = MaterialTheme.typography.bodyMedium)
                }
                Text(
                    text = formatTime(notification.createdAt),
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Text(
                text = if (notification.read) "Read" else "New",
                style = MaterialTheme.typography.labelSmall,
                color = if (notification.read) MaterialTheme.colorScheme.onSurfaceVariant
                else MaterialTheme.colorScheme.primary
            )
        }
    }
}

private fun formatTime(value: String?): String {
    if (value.isNullOrBlank()) return ""
    val timestamp = runCatching { Instant.parse(value).atZone(ZoneId.systemDefault()) }.getOrNull()
        ?: return value
    return DateTimeFormatter.ofPattern("dd MMM, HH:mm", Locale.getDefault()).format(timestamp)
}
