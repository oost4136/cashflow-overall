package com.cashflow.circle.ui.home

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.dp
import com.cashflow.circle.ui.theme.BgCard
import com.cashflow.circle.ui.theme.Border
import com.cashflow.circle.ui.theme.BorderLight
import com.cashflow.circle.ui.theme.Primary
import com.cashflow.circle.ui.theme.PrimaryLight
import com.cashflow.circle.ui.theme.Secondary
import com.cashflow.circle.ui.theme.TextInverse
import com.cashflow.circle.ui.theme.TextMuted
import com.cashflow.circle.ui.theme.TextSecondary
import com.cashflow.circle.ui.theme.Warning
import kotlinx.serialization.json.JsonObject
import kotlinx.serialization.json.contentOrNull
import kotlinx.serialization.json.doubleOrNull
import kotlinx.serialization.json.jsonPrimitive
import java.util.Locale

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun HomeScreen(
    viewModel: HomeViewModel,
    onOpenCircles: () -> Unit,
    onOpenProfile: () -> Unit,
    onOpenWallet: () -> Unit,
    modifier: Modifier = Modifier
) {
    val dashboard by viewModel.dashboard.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()
    val error by viewModel.error.collectAsState()

    PullToRefreshBox(
        isRefreshing = isLoading && dashboard != null,
        onRefresh = viewModel::load,
        modifier = modifier.fillMaxSize()
    ) {
    Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
        when {
            isLoading && dashboard == null -> Box(
                Modifier.fillMaxSize(),
                contentAlignment = Alignment.Center
            ) { CircularProgressIndicator() }

            dashboard == null -> Column(
                modifier = Modifier.fillMaxSize(),
                verticalArrangement = Arrangement.Center,
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                error?.let { Text(it, color = MaterialTheme.colorScheme.error) }
                Button(onClick = viewModel::load) { Text("Try again") }
            }

            else -> {
                val data = dashboard!!
                LazyColumn(
                    modifier = Modifier.fillMaxSize(),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    item {
                        BalanceCard(
                            available = data.stats.availableBalance,
                            locked = data.stats.lockedBalance,
                            savings = data.user.wallet?.savingsBalance ?: 0.0
                        )
                    }

                    if (!data.user.bvnVerified) {
                        item {
                            NoticeCard(
                                title = "Verify your BVN",
                                message = "Complete your BVN verification to unlock all contributions.",
                                action = "Open profile",
                                onClick = onOpenProfile
                            )
                        }
                    }
                    if (!data.stats.hasBankAccount) {
                        item {
                            NoticeCard(
                                title = "Add a bank account",
                                message = "Add a payout account so you can receive your Ajo payouts.",
                                action = "Open wallet",
                                onClick = onOpenWallet
                            )
                        }
                    }

                    item {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(12.dp)
                        ) {
                            StatCard("Active circles", data.stats.activeCircles.toString(), Modifier.weight(1f))
                            StatCard("Total contributed", money(data.stats.totalContributed), Modifier.weight(1f))
                        }
                    }

                    item { SectionTitle("My Ajo") }
                    if (data.circles.isEmpty()) {
                        item {
                            Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
                                Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    Text(
                                        "You have not joined an Ajo yet.",
                                        style = MaterialTheme.typography.bodyMedium,
                                        color = TextSecondary
                                    )
                                    Button(
                                        onClick = onOpenCircles,
                                        modifier = Modifier.fillMaxWidth(),
                                        colors = ButtonDefaults.buttonColors(
                                            containerColor = Primary,
                                            contentColor = TextInverse
                                        )
                                    ) { Text("Browse circles") }
                                }
                            }
                        }
                    } else {
                        items(data.circles.take(3)) { circle ->
                            CircleRow(
                                name = circle.text("name") ?: "Ajo circle",
                                amount = money(circle.number("contribution_amount")),
                                status = circle.text("status_label") ?: circle.text("status") ?: "Active"
                            )
                        }
                        item {
                            OutlinedButton(onClick = onOpenCircles, modifier = Modifier.fillMaxWidth()) {
                                Text("View all circles")
                            }
                        }
                    }

                    item { SectionTitle("Recent payments") }
                    if (data.recentContributions.isEmpty()) {
                        item {
                            Text(
                                "No contributions yet.",
                                style = MaterialTheme.typography.bodySmall,
                                color = TextMuted
                            )
                        }
                    } else {
                        items(data.recentContributions.take(5)) { payment ->
                            PaymentRow(
                                name = payment.text("circle_name") ?: "Contribution",
                                amount = money(payment.number("amount")),
                                date = payment.text("created_at").orEmpty()
                            )
                        }
                    }

                    item { SectionTitle("Getting started") }
                    items(data.checklist.items) { item ->
                        Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
                            Row(
                                modifier = Modifier.fillMaxWidth().padding(16.dp),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Text(item.label, style = MaterialTheme.typography.bodyMedium)
                                Text(
                                    text = if (item.done) "Done" else "To do",
                                    style = MaterialTheme.typography.labelSmall,
                                    color = if (item.done) Secondary else Warning
                                )
                            }
                        }
                    }
                    item {
                        Text(
                            text = "Checklist: ${data.checklist.completed} of ${data.checklist.total} complete",
                            style = MaterialTheme.typography.bodySmall,
                            color = TextMuted
                        )
                    }
                }
            }
        }
    }
    }
}

@Composable
private fun SectionTitle(title: String) {
    Row(
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(8.dp)
    ) {
        Box(
            Modifier
                .width(3.dp)
                .height(18.dp)
                .background(Primary, RoundedCornerShape(2.dp))
        )
        Text(title, style = MaterialTheme.typography.titleMedium)
    }
}

@Composable
private fun BalanceCard(available: Double, locked: Double, savings: Double) {
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .background(
                Brush.linearGradient(
                    listOf(Color(0xFF0D3B3A), Color(0xFF0B1C2F), Color(0xFF13233A))
                ),
                RoundedCornerShape(24.dp)
            )
            .padding(20.dp)
    ) {
        Column(verticalArrangement = Arrangement.spacedBy(14.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text("Available balance", style = MaterialTheme.typography.labelLarge, color = TextSecondary)
                Text(
                    "AJO WALLET",
                    style = MaterialTheme.typography.labelSmall,
                    color = Primary,
                    modifier = Modifier
                        .background(PrimaryLight, RoundedCornerShape(50))
                        .padding(horizontal = 10.dp, vertical = 4.dp)
                )
            }
            Text(money(available), style = MaterialTheme.typography.displaySmall)
            Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                BalanceMetric("Locked", money(locked), Modifier.weight(1f))
                BalanceMetric("Savings", money(savings), Modifier.weight(1f))
            }
        }
    }
}

@Composable
private fun BalanceMetric(label: String, value: String, modifier: Modifier = Modifier) {
    Column(
        modifier = modifier
            .background(BorderLight, RoundedCornerShape(14.dp))
            .padding(12.dp),
        verticalArrangement = Arrangement.spacedBy(2.dp)
    ) {
        Text(label, style = MaterialTheme.typography.labelSmall, color = TextMuted)
        Text(value, style = MaterialTheme.typography.titleSmall)
    }
}

@Composable
private fun NoticeCard(title: String, message: String, action: String, onClick: () -> Unit) {
    Card(
        modifier = Modifier.fillMaxWidth().clickable(onClick = onClick),
        colors = CardDefaults.cardColors(containerColor = BgCard),
        border = BorderStroke(1.dp, Primary.copy(alpha = 0.25f))
    ) {
        Row(modifier = Modifier.fillMaxWidth().padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween) {
            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                Text(title, style = MaterialTheme.typography.titleSmall)
                Text(message, style = MaterialTheme.typography.bodySmall, color = TextSecondary)
            }
            Text(action, style = MaterialTheme.typography.labelSmall, color = Primary)
        }
    }
}

@Composable
private fun StatCard(label: String, value: String, modifier: Modifier = Modifier) {
    Card(
        modifier = modifier,
        colors = CardDefaults.cardColors(containerColor = BgCard),
        border = BorderStroke(1.dp, Border)
    ) {
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text(value, style = MaterialTheme.typography.titleMedium, color = Primary)
            Text(label, style = MaterialTheme.typography.labelSmall, color = TextSecondary)
        }
    }
}

@Composable
private fun CircleRow(name: String, amount: String, status: String) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = BgCard),
        border = BorderStroke(1.dp, Border)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth().padding(16.dp),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                Text(name, style = MaterialTheme.typography.titleSmall)
                Text(amount, style = MaterialTheme.typography.bodySmall, color = TextSecondary)
            }
            Text(status, style = MaterialTheme.typography.labelSmall, color = Secondary)
        }
    }
}

@Composable
private fun PaymentRow(name: String, amount: String, date: String) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = BgCard),
        border = BorderStroke(1.dp, Border)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth().padding(16.dp),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                Text(name, style = MaterialTheme.typography.bodyMedium)
                if (date.isNotBlank()) {
                    Text(date, style = MaterialTheme.typography.labelSmall, color = TextMuted)
                }
            }
            Text(amount, style = MaterialTheme.typography.titleSmall, color = Primary)
        }
    }
}

private fun JsonObject.text(key: String): String? = this[key]?.jsonPrimitive?.contentOrNull

private fun JsonObject.number(key: String): Double = this[key]?.jsonPrimitive?.doubleOrNull ?: 0.0

private fun money(value: Double): String = String.format(Locale.getDefault(), "₦%,.2f", value)
