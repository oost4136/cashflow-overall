package com.cashflow.circle.ui.circles

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Tab
import androidx.compose.material3.TabRow
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import com.cashflow.circle.data.api.CircleDto
import com.cashflow.circle.ui.theme.AccentLight
import com.cashflow.circle.ui.theme.BgCard
import com.cashflow.circle.ui.theme.BorderLight
import com.cashflow.circle.ui.theme.Danger
import com.cashflow.circle.ui.theme.Primary
import com.cashflow.circle.ui.theme.PrimaryLight
import com.cashflow.circle.ui.theme.Secondary
import com.cashflow.circle.ui.theme.TextInverse
import com.cashflow.circle.ui.theme.TextSecondary
import com.cashflow.circle.ui.theme.Warning
import com.cashflow.circle.ui.theme.WarningLight
import java.time.Instant
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CirclesScreen(
    viewModel: CirclesViewModel,
    onOpenCircle: (Int) -> Unit,
    modifier: Modifier = Modifier
) {
    val snapshot by viewModel.snapshot.collectAsState()
    val tab by viewModel.tab.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()
    val message by viewModel.message.collectAsState()
    val joinedCircleId by viewModel.joinedCircleId.collectAsState()
    val circles = if (tab == CircleTab.AVAILABLE) snapshot.available else snapshot.mine
    var pendingJoinCircle by remember { mutableStateOf<CircleDto?>(null) }

    LaunchedEffect(joinedCircleId) {
        val id = joinedCircleId ?: return@LaunchedEffect
        onOpenCircle(id)
        viewModel.consumeJoinedCircle()
    }

    PullToRefreshBox(
        isRefreshing = isLoading && circles.isNotEmpty(),
        onRefresh = viewModel::load,
        modifier = modifier.fillMaxSize()
    ) {
    Column(modifier = Modifier.fillMaxSize()) {
        if (isLoading && circles.isEmpty()) {
            Box(
                modifier = Modifier.fillMaxSize(),
                contentAlignment = Alignment.Center
            ) { CircularProgressIndicator() }
            return@Column
        }

        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            item {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text(
                            text = if (tab == CircleTab.AVAILABLE) "Join an Ajo Circle" else "My Circles",
                            style = MaterialTheme.typography.headlineSmall
                        )
                        if (tab == CircleTab.AVAILABLE) {
                            Text(
                                text = "Choose a savings circle that matches your daily or weekly budget.",
                                style = MaterialTheme.typography.bodySmall,
                                color = TextSecondary
                            )
                        }
                    }
                    TextButton(onClick = viewModel::load) { Text("Refresh") }
                }
            }
            message?.let {
                item {
                    val error = it.contains("offline", true) || it.contains("failed", true) ||
                        it.contains("not found", true) || it.contains("required", true)
                    Text(
                        text = it,
                        color = if (error) MaterialTheme.colorScheme.error else Secondary,
                        style = MaterialTheme.typography.bodySmall,
                        modifier = Modifier.padding(horizontal = 4.dp)
                    )
                }
            }
            item {
                TabRow(selectedTabIndex = tab.ordinal) {
                    Tab(
                        selected = tab == CircleTab.AVAILABLE,
                        onClick = { viewModel.setTab(CircleTab.AVAILABLE) },
                        text = { Text("Available") }
                    )
                    Tab(
                        selected = tab == CircleTab.MINE,
                        onClick = { viewModel.setTab(CircleTab.MINE) },
                        text = { Text("Mine") }
                    )
                }
            }
            if (circles.isEmpty()) {
                item {
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        colors = CardDefaults.cardColors(containerColor = BgCard)
                    ) {
                        Column(
                            modifier = Modifier.fillMaxWidth().padding(24.dp),
                            horizontalAlignment = Alignment.CenterHorizontally,
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            Text(
                                text = if (tab == CircleTab.MINE) "No circles yet" else "No Ajo circles open right now",
                                style = MaterialTheme.typography.titleMedium
                            )
                            Text(
                                text = if (tab == CircleTab.MINE) "Join a circle to start saving together."
                                else "Check back soon or chat with the admin to open a new circle.",
                                style = MaterialTheme.typography.bodySmall,
                                color = TextSecondary,
                                textAlign = TextAlign.Center
                            )
                            if (tab == CircleTab.MINE) {
                                Button(onClick = { viewModel.setTab(CircleTab.AVAILABLE) }) {
                                    Text("Find a Circle")
                                }
                            } else {
                                OutlinedButton(onClick = viewModel::load) { Text("Try again") }
                            }
                        }
                    }
                }
            } else {
                items(circles, key = { it.id }) { circle ->
                    CircleCard(
                        circle = circle,
                        isMine = tab == CircleTab.MINE,
                        onOpen = { onOpenCircle(circle.id) },
                        onJoin = { pendingJoinCircle = circle }
                    )
                }
            }
        }

        if (pendingJoinCircle != null) {
            val circle = pendingJoinCircle!!
            AlertDialog(
                onDismissRequest = { if (!isLoading) pendingJoinCircle = null },
                title = { Text("Join this Ajo?") },
                text = {
                    Text(
                        "You are about to join \"${circle.name}\".\n\n" +
                            "Contribution: ${money(circle.contributionAmount)} per round\n" +
                            "Hands: ${circle.slotsUsed}/${circle.maxMembers} joined\n" +
                            "Frequency: ${circle.frequencyLabel.ifBlank { "Ajo circle" }}"
                    )
                },
                confirmButton = {
                    TextButton(
                        enabled = !isLoading,
                        onClick = {
                            pendingJoinCircle = null
                            viewModel.join(circle.id)
                        }
                    ) { Text("Join") }
                },
                dismissButton = {
                    TextButton(enabled = !isLoading, onClick = { pendingJoinCircle = null }) { Text("Cancel") }
                }
            )
        }
    }
    }
}

@Composable
private fun CircleCard(
    circle: CircleDto,
    isMine: Boolean,
    onOpen: () -> Unit,
    onJoin: () -> Unit
) {
    val canJoin = !isMine && !circle.isFull &&
        (circle.status.equals("pending", true) || circle.status.equals("active", true))

    Card(
        modifier = Modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = BgCard)
    ) {
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween
            ) {
                Badge(text = circle.frequencyLabel.ifBlank { "Ajo circle" }, background = PrimaryLight)
                Badge(
                    text = circle.statusLabel.ifBlank { circle.status },
                    background = statusBackground(circle.status)
                )
            }
            Text(
                text = circle.name,
                style = MaterialTheme.typography.titleLarge,
                color = MaterialTheme.colorScheme.onSurface
            )
            Text(
                text = circle.description?.takeIf { it.isNotBlank() } ?: "Trusted Ajo group",
                style = MaterialTheme.typography.bodySmall,
                color = TextSecondary
            )

            Column(
                modifier = Modifier.fillMaxWidth().background(BorderLight, MaterialTheme.shapes.medium)
                    .padding(16.dp),
                horizontalAlignment = Alignment.CenterHorizontally,
                verticalArrangement = Arrangement.spacedBy(2.dp)
            ) {
                Text(
                    text = "Contribution per hand",
                    style = MaterialTheme.typography.labelSmall,
                    color = TextSecondary
                )
                Text(
                    text = money(circle.contributionAmount),
                    style = MaterialTheme.typography.titleLarge,
                    color = Primary
                )
                Text(
                    text = "per round",
                    style = MaterialTheme.typography.labelSmall,
                    color = TextSecondary
                )
            }

            Text(
                text = "${circle.slotsUsed}/${circle.maxMembers} hands joined",
                style = MaterialTheme.typography.bodySmall,
                color = TextSecondary
            )

            if (circle.status.equals("pending", true) && circle.startDate != null) {
                Column(
                    modifier = Modifier.fillMaxWidth().background(WarningLight, MaterialTheme.shapes.small)
                        .padding(12.dp),
                    horizontalAlignment = Alignment.CenterHorizontally,
                    verticalArrangement = Arrangement.spacedBy(2.dp)
                ) {
                    Text(
                        text = "Starts ${formatDate(circle.startDate)}",
                        style = MaterialTheme.typography.labelSmall,
                        color = Warning
                    )
                }
            }

            if (isMine) {
                Text(
                    text = "Payment: ${money(circle.contributionAmount)}",
                    style = MaterialTheme.typography.bodyMedium
                )
                Text(
                    text = "Your Turn: ${circle.myMembership?.positionLabel?.ifBlank { circle.myMembership?.payoutOrder?.toString() } ?: "--"} of ${circle.maxMembers}",
                    style = MaterialTheme.typography.bodyMedium
                )
                Text(
                    text = "Round ${circle.currentCycle} of ${circle.totalCycles}",
                    style = MaterialTheme.typography.bodySmall,
                    color = TextSecondary
                )
                circle.nextCycleDueAt?.let {
                    Text(
                        text = "Next payment: ${formatDate(it)}",
                        style = MaterialTheme.typography.bodySmall,
                        color = Primary
                    )
                }
                Text(
                    text = if (circle.hasPaidThisCycle == true) "Paid this cycle" else "Payment due this cycle",
                    style = MaterialTheme.typography.bodySmall,
                    color = if (circle.hasPaidThisCycle == true) Secondary else Danger
                )
                Button(
                    onClick = onOpen,
                    modifier = Modifier.fillMaxWidth(),
                    colors = ButtonDefaults.buttonColors(containerColor = Primary, contentColor = TextInverse)
                ) { Text("View Details") }
            } else {
                Button(
                    onClick = if (canJoin) onJoin else onOpen,
                    modifier = Modifier.fillMaxWidth(),
                    colors = ButtonDefaults.buttonColors(containerColor = Primary, contentColor = TextInverse)
                ) { Text(if (canJoin) "Join This Ajo" else "View Ajo") }
            }
        }
    }
}

@Composable
private fun Badge(text: String, background: Color) {
    Text(
        text = text,
        style = MaterialTheme.typography.labelSmall,
        color = MaterialTheme.colorScheme.onSurface,
        modifier = Modifier.background(background, MaterialTheme.shapes.small)
            .padding(horizontal = 8.dp, vertical = 4.dp)
    )
}

private fun statusBackground(status: String): Color = when {
    status.equals("active", true) -> AccentLight
    status.equals("pending", true) -> WarningLight
    status.equals("completed", true) -> PrimaryLight
    else -> BorderLight
}

private fun money(value: Double): String = String.format(Locale.getDefault(), "₦%,.2f", value)

private fun formatDate(value: String?): String {
    if (value.isNullOrBlank()) return "--"
    val date = runCatching { Instant.parse(value).atZone(ZoneId.systemDefault()).toLocalDate() }.getOrNull()
        ?: return value
    return DateTimeFormatter.ofPattern("MMM d, yyyy", Locale.getDefault()).format(date)
}
