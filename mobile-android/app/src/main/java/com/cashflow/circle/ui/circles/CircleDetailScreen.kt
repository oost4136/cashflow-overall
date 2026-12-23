package com.cashflow.circle.ui.circles

import androidx.compose.foundation.background
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import com.cashflow.circle.data.api.CalendarEntryDto
import com.cashflow.circle.data.api.CircleDto
import com.cashflow.circle.data.api.CircleMemberDto
import com.cashflow.circle.ui.theme.AccentLight
import com.cashflow.circle.ui.theme.BgCard
import com.cashflow.circle.ui.theme.BorderLight
import com.cashflow.circle.ui.theme.Danger
import com.cashflow.circle.ui.theme.InfoLight
import com.cashflow.circle.ui.theme.Primary
import com.cashflow.circle.ui.theme.PrimaryLight
import com.cashflow.circle.ui.theme.Secondary
import com.cashflow.circle.ui.theme.SuccessLight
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
fun CircleDetailScreen(
    viewModel: CircleDetailViewModel,
    onOpenSupport: () -> Unit = {},
    modifier: Modifier = Modifier
) {
    val snapshot by viewModel.snapshot.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()
    val message by viewModel.message.collectAsState()

    PullToRefreshBox(
        isRefreshing = isLoading && snapshot.detail != null,
        onRefresh = viewModel::load,
        modifier = modifier.fillMaxSize()
    ) {
    Column(modifier = Modifier.fillMaxSize()) {
        if (isLoading && snapshot.detail == null) {
            Box(
                modifier = Modifier.fillMaxSize(),
                contentAlignment = Alignment.Center
            ) { CircularProgressIndicator() }
            return@Column
        }

        if (snapshot.detail == null) {
            Column(
                modifier = Modifier.fillMaxSize(),
                verticalArrangement = Arrangement.Center,
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                message?.let { Text(it, color = MaterialTheme.colorScheme.error) }
                OutlinedButton(onClick = viewModel::load) { Text("Try again") }
            }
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
                    TextButton(onClick = viewModel::load) { Text("Refresh") }
                    OutlinedButton(onClick = onOpenSupport) { Text("Help") }
                }
            }
            message?.let {
                item {
                    Text(
                        text = it,
                        color = if (it.contains("offline", true)) MaterialTheme.colorScheme.error else Secondary,
                        style = MaterialTheme.typography.bodySmall
                    )
                }
            }
            val detail = snapshot.detail!!
            val circle = detail.circle
            item {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text(circle.name, style = MaterialTheme.typography.headlineSmall)
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        Badge(
                            text = circle.statusLabel.ifBlank { circle.status },
                            background = statusBackground(circle.status)
                        )
                        Badge(
                            text = circle.frequencyLabel.ifBlank { "Ajo circle" },
                            background = PrimaryLight
                        )
                    }
                    circle.description?.takeIf { it.isNotBlank() }?.let {
                        Text(it, style = MaterialTheme.typography.bodyMedium, color = TextSecondary)
                    }
                }
            }
            item {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        StatCard(
                            label = "Per Hand, Each Round",
                            value = money(circle.contributionAmount),
                            valueColor = Primary,
                            modifier = Modifier.weight(1f)
                        )
                        StatCard(
                            label = "Total Collection Pool",
                            value = money(circle.contributionPerCycle),
                            valueColor = Secondary,
                            modifier = Modifier.weight(1f)
                        )
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        StatCard(
                            label = "Current Round",
                            value = "${circle.currentCycle}/${circle.totalCycles}",
                            valueColor = MaterialTheme.colorScheme.onSurface,
                            modifier = Modifier.weight(1f)
                        )
                        StatCard(
                            label = "Next Collection Date",
                            value = formatDate(circle.nextPayoutDate ?: circle.nextCycleDueAt),
                            valueColor = MaterialTheme.colorScheme.onSurface,
                            modifier = Modifier.weight(1f)
                        )
                    }
                }
            }
            circle.myMembership?.let { membership ->
                item {
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        colors = CardDefaults.cardColors(containerColor = BgCard)
                    ) {
                        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                            Text(
                                text = "My Turn: Position ${membership.positionLabel.ifBlank { membership.payoutOrder.toString() }} of ${circle.maxMembers}",
                                style = MaterialTheme.typography.titleMedium
                            )
                            if (membership.slotsCount > 1) {
                                Text(
                                    text = "You hold ${membership.slotsCount} hands — you will collect ${membership.slotsCount} times in this Ajo group.",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = Warning
                                )
                            }
                            circle.estimatedPayoutDate?.let {
                                Text(
                                    text = "Estimated collection date: ${formatDate(it)}",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = TextSecondary
                                )
                            }
                            circle.accumulationLabel?.let {
                                Text(it, style = MaterialTheme.typography.bodySmall, color = TextSecondary)
                            }
                            circle.myPayout?.let { payout ->
                                val pending = payout.status.equals("pending", true)
                                Column(
                                    modifier = Modifier.fillMaxWidth()
                                        .background(if (pending) WarningLight else SuccessLight, MaterialTheme.shapes.small)
                                        .padding(12.dp)
                                ) {
                                    Text(
                                        text = "Your collection payout of ${money(payout.amount)} is ${if (pending) "pending" else "completed"}.",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = if (pending) Warning else Secondary
                                    )
                                }
                            }
                            Column(
                                modifier = Modifier.fillMaxWidth()
                                    .background(InfoLight, MaterialTheme.shapes.small)
                                    .padding(12.dp)
                            ) {
                                Text(
                                    text = if (detail.hasBankAccount)
                                        "Collection money is sent to your saved bank account."
                                    else "No bank account saved yet. Add one in Wallet to receive your payout.",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = TextSecondary
                                )
                            }
                            Text("Ajo Card Progress", style = MaterialTheme.typography.titleSmall)
                            Row(
                                modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
                                horizontalArrangement = Arrangement.spacedBy(8.dp)
                            ) {
                                for (cycle in 1..circle.totalCycles) {
                                    val paid = cycle < circle.currentCycle ||
                                        (cycle == circle.currentCycle && circle.hasPaidThisCycle == true)
                                    val due = cycle == circle.currentCycle && circle.hasPaidThisCycle != true
                                    val myTurn = cycle == membership.payoutOrder
                                    val stampBackground = when {
                                        paid -> SuccessLight
                                        due -> WarningLight
                                        myTurn -> PrimaryLight
                                        else -> BorderLight
                                    }
                                    val stampText = when {
                                        paid -> "R$cycle Paid"
                                        due -> "Pay R$cycle"
                                        myTurn -> "My Turn R$cycle"
                                        else -> "R$cycle"
                                    }
                                    Text(
                                        text = stampText,
                                        style = MaterialTheme.typography.labelSmall,
                                        color = if (paid) Secondary else if (due) Warning else TextSecondary,
                                        modifier = Modifier.background(stampBackground, MaterialTheme.shapes.small)
                                            .padding(horizontal = 12.dp, vertical = 10.dp)
                                    )
                                }
                            }
                            circle.accumulationProgress?.let { progress ->
                                Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                        Text("Accumulation progress", style = MaterialTheme.typography.labelSmall, color = TextSecondary)
                                        Text(
                                            text = accumulatedCyclesLabel(circle),
                                            style = MaterialTheme.typography.labelSmall,
                                            color = TextSecondary
                                        )
                                    }
                                    LinearProgressIndicator(
                                        progress = { progress.toFloat().coerceIn(0f, 1f) },
                                        modifier = Modifier.fillMaxWidth()
                                    )
                                }
                            }
                        }
                    }
                }
            }
            if (circle.isActive) {
                item {
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        colors = CardDefaults.cardColors(containerColor = BgCard)
                    ) {
                        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                            if (circle.hasPaidThisCycle == true) {
                                Text("Payment Paid", style = MaterialTheme.typography.titleMedium, color = Secondary)
                                Text(
                                    text = "You have paid ${money(detail.myContributionAmount)} for Round ${circle.currentCycle}. Your money is kept safe until the round ends.",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = TextSecondary
                                )
                            } else {
                                Text(
                                    text = "Payment Due — Round ${circle.currentCycle}",
                                    style = MaterialTheme.typography.titleMedium
                                )
                                Text(
                                    text = "Amount: ${money(detail.myContributionAmount)} | Due by: ${formatDate(circle.nextPayoutDate ?: circle.nextCycleDueAt)}",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = TextSecondary
                                )
                                Button(
                                    onClick = viewModel::pay,
                                    enabled = !isLoading,
                                    modifier = Modifier.fillMaxWidth(),
                                    colors = ButtonDefaults.buttonColors(containerColor = Primary, contentColor = TextInverse)
                                ) { Text("Pay Now") }
                                Text(
                                    text = "Add Money & Pay works in two steps: first add money to your wallet, then come back and press Pay Now.",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = TextSecondary
                                )
                                val available = detail.wallet?.availableBalance ?: 0.0
                                if (available < detail.myContributionAmount) {
                                    Text(
                                        text = "You do not have enough money in your wallet (${money(available)}). Add money before paying.",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = Danger,
                                        modifier = Modifier.background(WarningLight, MaterialTheme.shapes.small)
                                            .padding(12.dp)
                                    )
                                }
                            }
                        }
                    }
                }
            }
            if (circle.isActive && circle.nextCycleDueAt != null) {
                item {
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        colors = CardDefaults.cardColors(containerColor = BgCard)
                    ) {
                        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            Text(
                                text = "NEXT PAYMENT COUNTDOWN",
                                style = MaterialTheme.typography.labelSmall,
                                color = TextSecondary
                            )
                            if (circle.hasPaidThisCycle == true) {
                                Text("Paid", style = MaterialTheme.typography.titleLarge, color = Secondary)
                            } else {
                                Text(
                                    text = formatDateTime(circle.nextCycleDueAt),
                                    style = MaterialTheme.typography.titleLarge,
                                    color = Primary
                                )
                            }
                            Text(
                                text = "Due: ${formatDateTime(circle.nextCycleDueAt)}",
                                style = MaterialTheme.typography.bodySmall,
                                color = TextSecondary
                            )
                        }
                    }
                }
            }
            if (circle.status.equals("pending", true) && circle.startDate != null) {
                item {
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        colors = CardDefaults.cardColors(containerColor = BgCard)
                    ) {
                        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            Text(
                                text = "CIRCLE STARTS IN",
                                style = MaterialTheme.typography.labelSmall,
                                color = TextSecondary
                            )
                            Text(
                                text = formatDate(circle.startDate),
                                style = MaterialTheme.typography.titleLarge,
                                color = Warning
                            )
                        }
                    }
                }
            } else if (circle.startDate != null || circle.endDate != null) {
                item {
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        circle.startDate?.let {
                            StatCard(
                                label = "Start Date",
                                value = formatDate(it),
                                valueColor = Primary,
                                modifier = Modifier.weight(1f)
                            )
                        }
                        circle.endDate?.let {
                            StatCard(
                                label = "End Date",
                                value = formatDate(it),
                                valueColor = Danger,
                                modifier = Modifier.weight(1f)
                            )
                        }
                    }
                }
            }
            snapshot.rules?.let { rules ->
                item {
                    DetailCard(
                        title = "Ajo Rules",
                        values = listOfNotNull(
                            "Contribution" to money(rules.rules?.contributionAmount ?: circle.contributionAmount),
                            rules.rules?.frequencyLabel?.let { "Frequency" to it },
                            rules.rules?.penalty?.label?.let { "Penalty" to it },
                            rules.rules?.commission?.label?.let { "Commission" to it },
                            "Estimated pool" to money(rules.estimatedPool),
                            "Estimated payout" to money(rules.estimatedPayoutAmount),
                            "Slots remaining" to rules.slotsRemaining.toString(),
                            rules.estimatedPayoutDate?.let { "Next payout" to formatDate(it) }
                        )
                    )
                }
            }
            item {
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    colors = CardDefaults.cardColors(containerColor = BgCard)
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Collection Order", style = MaterialTheme.typography.titleMedium)
                        Text(
                            text = "Later positions collect first — first to join gets highest position number",
                            style = MaterialTheme.typography.bodySmall,
                            color = TextSecondary
                        )
                        if (detail.members.isEmpty()) {
                            Text("No active members.", style = MaterialTheme.typography.bodySmall)
                        } else {
                            detail.members.forEach { member -> MemberCard(member, circle) }
                        }
                    }
                }
            }
            item {
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    colors = CardDefaults.cardColors(containerColor = BgCard)
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Text("Payout calendar", style = MaterialTheme.typography.titleMedium)
                        val entries = snapshot.calendar?.calendar.orEmpty()
                        if (entries.isEmpty()) {
                            Text("No calendar available.", style = MaterialTheme.typography.bodySmall, color = TextSecondary)
                        } else {
                            entries.forEach { entry -> CalendarCard(entry) }
                        }
                    }
                }
            }
        }
    }
    }
}

@Composable
private fun StatCard(label: String, value: String, valueColor: Color, modifier: Modifier = Modifier) {
    Card(modifier = modifier, colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Column(
            modifier = Modifier.fillMaxWidth().padding(16.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(4.dp)
        ) {
            Text(value, style = MaterialTheme.typography.titleLarge, color = valueColor, textAlign = TextAlign.Center)
            Text(label, style = MaterialTheme.typography.labelSmall, color = TextSecondary, textAlign = TextAlign.Center)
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

@Composable
private fun DetailCard(title: String, values: List<Pair<String, String>>) {
    Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
            Text(title, style = MaterialTheme.typography.titleMedium)
            values.forEach { (label, value) ->
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text("$label:", style = MaterialTheme.typography.bodySmall, color = TextSecondary, modifier = Modifier.weight(1f))
                    Text(value, style = MaterialTheme.typography.bodySmall)
                }
            }
        }
    }
}

@Composable
private fun MemberCard(member: CircleMemberDto, circle: CircleDto) {
    Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(
                    text = "#${member.positionLabel.ifBlank { member.payoutOrder.toString() }}",
                    style = MaterialTheme.typography.labelSmall,
                    color = Primary
                )
                Text(
                    text = member.status.replaceFirstChar { if (it.isLowerCase()) it.titlecase(Locale.getDefault()) else it.toString() },
                    style = MaterialTheme.typography.labelSmall,
                    color = if (member.status.equals("active", true)) Secondary else Danger
                )
            }
            Text(
                text = member.user?.name?.ifBlank { "Member ${member.id}" } ?: "Member ${member.id}",
                style = MaterialTheme.typography.titleSmall
            )
            Text(
                text = "${member.slotsCount} hand(s) · ${money(member.slotsCount * circle.contributionAmount)}",
                style = MaterialTheme.typography.bodySmall,
                color = TextSecondary
            )
        }
    }
}

@Composable
private fun CalendarCard(entry: CalendarEntryDto) {
    Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = BgCard)) {
        Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text(
                text = "Cycle ${entry.cycle}${if (entry.isCurrent) " · current" else ""}",
                style = MaterialTheme.typography.titleSmall
            )
            Text(formatDate(entry.date), style = MaterialTheme.typography.bodySmall, color = TextSecondary)
            Text(entry.member ?: "Accumulation day ${entry.accumulationDay}", style = MaterialTheme.typography.bodySmall)
            Text(money(entry.amount), style = MaterialTheme.typography.bodyMedium, color = Primary)
        }
    }
}

private fun accumulatedCyclesLabel(circle: CircleDto): String {
    val cycles = circle.accumulationProgress?.let { (it * circle.totalCycles.coerceAtLeast(1)).toInt() } ?: 0
    return "$cycles/${circle.totalCycles} cycles"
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

private fun formatDateTime(value: String?): String {
    if (value.isNullOrBlank()) return "--"
    val date = runCatching { Instant.parse(value).atZone(ZoneId.systemDefault()).toLocalDateTime() }.getOrNull()
        ?: return value
    return DateTimeFormatter.ofPattern("MMM d, yyyy 'at' h:mm a", Locale.getDefault()).format(date)
}
