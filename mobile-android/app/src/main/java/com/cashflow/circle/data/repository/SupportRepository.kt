package com.cashflow.circle.data.repository

import com.cashflow.circle.data.api.ApiException
import com.cashflow.circle.data.api.ApiService
import com.cashflow.circle.data.api.AuthInterceptor
import com.cashflow.circle.data.api.CreateTicketRequest
import com.cashflow.circle.data.api.FaqDto
import com.cashflow.circle.data.api.SupportTicketDto
import com.cashflow.circle.data.preferences.PreferencesDataStore
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.first
import kotlinx.serialization.json.Json
import retrofit2.HttpException
import java.io.IOException
import javax.inject.Inject
import javax.inject.Singleton

data class SupportSnapshot(
    val faqs: List<FaqDto> = emptyList(),
    val tickets: List<SupportTicketDto> = emptyList()
)

sealed interface SupportResult {
    data object Success : SupportResult
    data object Offline : SupportResult
    data object SignedOut : SupportResult
    data class Failure(val message: String) : SupportResult
}

@Singleton
class SupportRepository @Inject constructor(
    private val api: ApiService,
    private val authInterceptor: AuthInterceptor,
    private val preferences: PreferencesDataStore,
    private val json: Json
) {
    private val _snapshot = MutableStateFlow(SupportSnapshot())
    val snapshot: StateFlow<SupportSnapshot> = _snapshot.asStateFlow()

    suspend fun refresh(): SupportResult {
        val token = preferences.accessToken.first()
        if (token.isNullOrBlank()) return SupportResult.SignedOut
        authInterceptor.token = token
        return try {
            val faqs = api.supportFaqs().faqs
            val tickets = api.supportTickets().data
            _snapshot.value = SupportSnapshot(faqs, tickets)
            SupportResult.Success
        } catch (error: CancellationException) {
            throw error
        } catch (error: HttpException) {
            if (error.code() == 401) SupportResult.SignedOut
            else SupportResult.Failure(ApiException.from(error, json).message)
        } catch (_: IOException) {
            SupportResult.Offline
        } catch (error: Exception) {
            SupportResult.Failure(ApiException.from(error, json).message)
        }
    }

    suspend fun createTicket(request: CreateTicketRequest): String? = try {
        val response = api.createSupportTicket(request)
        response.ticket?.let { ticket ->
            _snapshot.value = _snapshot.value.copy(
                tickets = listOf(ticket) + _snapshot.value.tickets.filterNot { it.id == ticket.id }
            )
        }
        response.message
    } catch (error: CancellationException) {
        throw error
    } catch (error: Exception) {
        ApiException.from(error, json).message
    }
}
