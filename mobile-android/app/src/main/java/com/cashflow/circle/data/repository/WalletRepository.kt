package com.cashflow.circle.data.repository

import com.cashflow.circle.data.api.ApiException
import com.cashflow.circle.data.api.ApiService
import com.cashflow.circle.data.api.AuthInterceptor
import com.cashflow.circle.data.api.WalletSnapshot
import com.cashflow.circle.data.local.CachedItem
import com.cashflow.circle.data.local.CachedItemDao
import com.cashflow.circle.data.preferences.PreferencesDataStore
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import kotlinx.serialization.decodeFromString
import kotlinx.serialization.encodeToString
import kotlinx.serialization.json.Json
import retrofit2.HttpException
import java.io.IOException
import javax.inject.Inject
import javax.inject.Singleton

private const val WALLET_KEY = "wallet"

sealed interface WalletResult {
    data object Success : WalletResult
    data object Offline : WalletResult
    data object SignedOut : WalletResult
    data class Failure(val message: String) : WalletResult
}

@Singleton
class WalletRepository @Inject constructor(
    private val api: ApiService,
    private val authInterceptor: AuthInterceptor,
    private val preferences: PreferencesDataStore,
    private val dao: CachedItemDao,
    private val json: Json
) {
    val snapshot: Flow<WalletSnapshot> = dao.observe(WALLET_KEY).map { value ->
        value?.let { runCatching { json.decodeFromString<WalletSnapshot>(it) }.getOrNull() }
            ?: WalletSnapshot()
    }

    suspend fun refresh(): WalletResult {
        val token = preferences.accessToken.first()
        if (token.isNullOrBlank()) return WalletResult.SignedOut
        authInterceptor.token = token
        return try {
            val summary = api.wallet()
            if (summary.wallet == null) {
                return WalletResult.Failure("No wallet found. Please contact support.")
            }
            val transactions = api.walletTransactions().data
            val snapshot = WalletSnapshot(
                wallet = summary.wallet,
                recentTransactions = summary.recentTransactions,
                pendingWithdrawal = summary.pendingWithdrawal,
                transactions = transactions
            )
            dao.upsert(CachedItem(WALLET_KEY, json.encodeToString(snapshot)))
            WalletResult.Success
        } catch (error: CancellationException) {
            throw error
        } catch (error: HttpException) {
            if (error.code() == 401) WalletResult.SignedOut
            else WalletResult.Failure(ApiException.from(error, json).message)
        } catch (_: IOException) {
            WalletResult.Offline
        } catch (error: Exception) {
            WalletResult.Failure(ApiException.from(error, json).message)
        }
    }
}
