package com.cashflow.circle.data.repository

import com.cashflow.circle.data.api.ApiException
import com.cashflow.circle.data.api.ApiService
import com.cashflow.circle.data.api.AuthInterceptor
import com.cashflow.circle.data.api.NotificationDto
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

private const val NOTIFICATIONS_KEY = "notifications"

sealed interface NotificationResult {
    data class Success(val data: List<NotificationDto>) : NotificationResult
    data object Offline : NotificationResult
    data object SignedOut : NotificationResult
    data class Failure(val message: String) : NotificationResult
}

@Singleton
class NotificationsRepository @Inject constructor(
    private val api: ApiService,
    private val authInterceptor: AuthInterceptor,
    private val preferences: PreferencesDataStore,
    private val dao: CachedItemDao,
    private val json: Json
) {
    val cachedNotifications: Flow<List<NotificationDto>> = dao.observe(NOTIFICATIONS_KEY).map { value ->
        value?.let { runCatching { json.decodeFromString<List<NotificationDto>>(it) }.getOrNull() }
            ?: emptyList()
    }

    val unreadCount: Flow<Int> = cachedNotifications.map { items -> items.count { !it.read } }

    suspend fun refresh(): NotificationResult {
        val token = preferences.accessToken.first()
        if (token.isNullOrBlank()) return NotificationResult.SignedOut
        authInterceptor.token = token
        return try {
            val items = api.notifications().data
            dao.upsert(CachedItem(NOTIFICATIONS_KEY, json.encodeToString(items)))
            NotificationResult.Success(items)
        } catch (error: CancellationException) {
            throw error
        } catch (error: HttpException) {
            if (error.code() == 401) NotificationResult.SignedOut
            else NotificationResult.Failure(ApiException.from(error, json).message)
        } catch (_: IOException) {
            NotificationResult.Offline
        } catch (error: Exception) {
            NotificationResult.Failure(ApiException.from(error, json).message)
        }
    }

    suspend fun markRead(id: String): String? = try {
        api.markNotificationRead(id)
        updateCached { items -> items.map { if (it.id == id) it.copy(read = true) else it } }
        null
    } catch (error: CancellationException) {
        throw error
    } catch (error: Exception) {
        ApiException.from(error, json).message
    }

    suspend fun markAllRead(): String? = try {
        api.markAllNotificationsRead()
        updateCached { items -> items.map { if (it.read) it else it.copy(read = true) } }
        null
    } catch (error: CancellationException) {
        throw error
    } catch (error: Exception) {
        ApiException.from(error, json).message
    }

    private suspend fun updateCached(transform: (List<NotificationDto>) -> List<NotificationDto>) {
        val items = dao.get(NOTIFICATIONS_KEY)
            ?.let { runCatching { json.decodeFromString<List<NotificationDto>>(it) }.getOrNull() }
            ?: emptyList()
        dao.upsert(CachedItem(NOTIFICATIONS_KEY, json.encodeToString(transform(items))))
    }
}
