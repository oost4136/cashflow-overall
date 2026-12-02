package com.cashflow.circle.ui.support

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.cashflow.circle.ui.theme.BgCard
import com.cashflow.circle.ui.theme.TextInverse
import com.cashflow.circle.ui.theme.WhatsApp

@Composable
fun SupportScreen(
    viewModel: SupportViewModel,
    modifier: Modifier = Modifier
) {
    val state by viewModel.uiState.collectAsState()

    Box(modifier = modifier.fillMaxSize()) {
        LazyColumn(
            modifier = Modifier.fillMaxSize().padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            item {
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    TextButton(onClick = viewModel::load) { Text("Refresh") }
                }
            }
            state.error?.let {
                item { Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall) }
            }
            state.success?.let {
                item { Text(it, color = MaterialTheme.colorScheme.primary, style = MaterialTheme.typography.bodySmall) }
            }
            if (state.isLoading && state.faqs.isEmpty() && state.tickets.isEmpty()) {
                item {
                    Box(Modifier.fillMaxWidth().padding(32.dp), contentAlignment = Alignment.Center) {
                        CircularProgressIndicator()
                    }
                }
            }
            item {
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    colors = androidx.compose.material3.CardDefaults.cardColors(
                        containerColor = WhatsApp,
                        contentColor = TextInverse
                    )
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Text(
                            "How Can We Help You Today?",
                            style = MaterialTheme.typography.headlineSmall,
                            fontWeight = FontWeight.Bold
                        )
                        Text(
                            "Browse common questions below or send us a message using the contact form.",
                            style = MaterialTheme.typography.bodyMedium
                        )
                    }
                }
            }
            item { Text("Common questions", style = MaterialTheme.typography.titleMedium) }
            if (state.faqs.isEmpty()) {
                item { Text("No FAQs are available right now.", style = MaterialTheme.typography.bodySmall) }
            } else {
                itemsIndexed(state.faqs) { index, faq ->
                    Card(modifier = Modifier.fillMaxWidth(), colors = androidx.compose.material3.CardDefaults.cardColors(containerColor = BgCard)) {
                        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            Text("${index + 1}. ${faq.question}", style = MaterialTheme.typography.titleSmall)
                            Text(faq.answer, style = MaterialTheme.typography.bodyMedium)
                        }
                    }
                }
            }
            item { Text("Your tickets", style = MaterialTheme.typography.titleMedium) }
            if (state.tickets.isEmpty()) {
                item { Text("You have not submitted a ticket yet.", style = MaterialTheme.typography.bodySmall) }
            } else {
                items(state.tickets, key = { it.id }) { ticket ->
                    Card(modifier = Modifier.fillMaxWidth()) {
                        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            Text(ticket.subject, style = MaterialTheme.typography.titleSmall)
                            Text("Status: ${ticket.status}", style = MaterialTheme.typography.bodySmall)
                            Text(ticket.message, style = MaterialTheme.typography.bodyMedium)
                            ticket.adminReply?.takeIf { it.isNotBlank() }?.let {
                                Text("Reply: $it", style = MaterialTheme.typography.bodyMedium)
                            }
                        }
                    }
                }
            }
            item { Text("Contact support", style = MaterialTheme.typography.titleMedium) }
            item {
                Card(modifier = Modifier.fillMaxWidth()) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        OutlinedTextField(
                            value = state.name,
                            onValueChange = viewModel::onNameChange,
                            label = { Text("Your name") },
                            modifier = Modifier.fillMaxWidth(),
                            singleLine = true
                        )
                        OutlinedTextField(
                            value = state.subject,
                            onValueChange = viewModel::onSubjectChange,
                            label = { Text("Subject") },
                            modifier = Modifier.fillMaxWidth(),
                            singleLine = true
                        )
                        OutlinedTextField(
                            value = state.message,
                            onValueChange = viewModel::onMessageChange,
                            label = { Text("Message") },
                            modifier = Modifier.fillMaxWidth(),
                            minLines = 4
                        )
                        if (state.isSubmitting) {
                            LinearProgressIndicator(modifier = Modifier.fillMaxWidth())
                        }
                        Button(
                            onClick = viewModel::submitTicket,
                            enabled = !state.isSubmitting,
                            modifier = Modifier.fillMaxWidth()
                        ) { Text("Submit ticket") }
                    }
                }
            }
        }
    }
}
