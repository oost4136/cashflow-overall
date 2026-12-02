package com.cashflow.circle.data.repository

import com.cashflow.circle.data.api.ApiException
import com.cashflow.circle.data.api.ApiService
import com.cashflow.circle.data.api.AuthInterceptor
import com.cashflow.circle.data.api.DashboardResponse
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

private const val DASHBOARD_KEY = "dashboard"
private const val SYNCED_AT_KEY = "dashboard_synced_at"

sealed interface DashboardResult {
    data class Success(val data: DashboardResponse) : DashboardResult
    data object Offline : DashboardResult
    data object SignedOut : DashboardResult
    data class Failure(val message: String) : DashboardResult
}

@Singleton
class DashboardRepository @Inject constructor(
    private val api: ApiService,
    private val authInterceptor: AuthInterceptor,
    private val preferences: PreferencesDataStore,
    private val dao: CachedItemDao,
    private val json: Json
) {
    val cachedDashboard: Flow<DashboardResponse?> = dao.observe(DASHBOARD_KEY).map { value ->
        value?.let { runCatching { json.decodeFromString<DashboardResponse>(it) }.getOrNull() }
    }

    val lastSyncedAt: Flow<Long?> = dao.observe(SYNCED_AT_KEY).map { it?.toLongOrNull() }

    suspend fun refresh(): DashboardResult {
        val token = preferences.accessToken.first()
        if (token.isNullOrBlank()) return DashboardResult.SignedOut
        authInterceptor.token = token
        return try {
            val data = api.dashboard()
            dao.upsert(CachedItem(DASHBOARD_KEY, json.encodeToString(data)))
            dao.upsert(CachedItem(SYNCED_AT_KEY, System.currentTimeMillis().toString()))
            DashboardResult.Success(data)
        } catch (error: CancellationException) {
            throw error
        } catch (error: HttpException) {
            if (error.code() == 401) DashboardResult.SignedOut
            else DashboardResult.Failure(ApiException.from(error, json).message)
        } catch (_: IOException) {
            DashboardResult.Offline
        } catch (error: Exception) {
            DashboardResult.Failure(ApiException.from(error, json).message)
        }
    }

    suspend fun clearCache() {
        dao.clear()
    }
}
