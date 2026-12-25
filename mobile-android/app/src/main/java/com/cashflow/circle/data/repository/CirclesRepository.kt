package com.cashflow.circle.data.repository

import com.cashflow.circle.data.api.ApiException
import com.cashflow.circle.data.api.ApiService
import com.cashflow.circle.data.api.AuthInterceptor
import com.cashflow.circle.data.api.CircleCalendarResponse
import com.cashflow.circle.data.api.CircleDetailResponse
import com.cashflow.circle.data.api.CircleDetailSnapshot
import com.cashflow.circle.data.api.CircleRulesResponse
import com.cashflow.circle.data.api.CirclesSnapshot
import com.cashflow.circle.data.api.JoinCircleRequest
import com.cashflow.circle.data.api.PayCircleRequest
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

private const val CIRCLES_KEY = "circles"
private const val CIRCLE_DETAIL_PREFIX = "circle_detail_"

sealed interface CircleListResult {
    data object Success : CircleListResult
    data object Offline : CircleListResult
    data object SignedOut : CircleListResult
    data class Failure(val message: String) : CircleListResult
}

sealed interface CircleDetailResult {
    data object Success : CircleDetailResult
    data object Offline : CircleDetailResult
    data object SignedOut : CircleDetailResult
    data class Failure(val message: String) : CircleDetailResult
}

sealed interface CircleActionResult {
    data class Success(val message: String?) : CircleActionResult
    data object Offline : CircleActionResult
    data object SignedOut : CircleActionResult
    data class Failure(val message: String) : CircleActionResult
}

@Singleton
class CirclesRepository @Inject constructor(
    private val api: ApiService,
    private val authInterceptor: AuthInterceptor,
    private val preferences: PreferencesDataStore,
    private val dao: CachedItemDao,
    private val json: Json
) {
    val circles: Flow<CirclesSnapshot> = dao.observe(CIRCLES_KEY).map { value ->
        value?.let { runCatching { json.decodeFromString<CirclesSnapshot>(it) }.getOrNull() }
            ?: CirclesSnapshot()
    }

    fun detail(circleId: Int): Flow<CircleDetailSnapshot> = dao.observe(detailKey(circleId)).map { value ->
        value?.let { runCatching { json.decodeFromString<CircleDetailSnapshot>(it) }.getOrNull() }
            ?: CircleDetailSnapshot()
    }

    suspend fun refreshCircles(): CircleListResult {
        val token = preferences.accessToken.first()
        if (token.isNullOrBlank()) return CircleListResult.SignedOut
        authInterceptor.token = token
        return try {
            val snapshot = CirclesSnapshot(
                available = api.circles().data,
                mine = api.myCircles().data
            )
            dao.upsert(CachedItem(CIRCLES_KEY, json.encodeToString(snapshot)))
            CircleListResult.Success
        } catch (error: CancellationException) {
            throw error
        } catch (error: HttpException) {
            if (error.code() == 401) CircleListResult.SignedOut
            else CircleListResult.Failure(ApiException.from(error, json).message)
        } catch (_: IOException) {
            CircleListResult.Offline
        } catch (error: Exception) {
            CircleListResult.Failure(ApiException.from(error, json).message)
        }
    }

    suspend fun refreshDetail(circleId: Int): CircleDetailResult {
        val token = preferences.accessToken.first()
        if (token.isNullOrBlank()) return CircleDetailResult.SignedOut
        authInterceptor.token = token
        return try {
            val detail: CircleDetailResponse = api.circle(circleId)
            val rules: CircleRulesResponse = api.circleRules(circleId)
            val calendar: CircleCalendarResponse = api.circleCalendar(circleId)
            val snapshot = CircleDetailSnapshot(detail = detail, rules = rules, calendar = calendar)
            dao.upsert(CachedItem(detailKey(circleId), json.encodeToString(snapshot)))
            CircleDetailResult.Success
        } catch (error: CancellationException) {
            throw error
        } catch (error: HttpException) {
            if (error.code() == 401) CircleDetailResult.SignedOut
            else CircleDetailResult.Failure(ApiException.from(error, json).message)
        } catch (_: IOException) {
            CircleDetailResult.Offline
        } catch (error: Exception) {
            CircleDetailResult.Failure(ApiException.from(error, json).message)
        }
    }

    suspend fun join(circleId: Int, slotsCount: Int = 1): CircleActionResult = try {
        preferences.accessToken.first()?.let { authInterceptor.token = it }
        val response = api.joinCircle(circleId, JoinCircleRequest(slotsCount = slotsCount))
        refreshCircles()
        CircleActionResult.Success(response.message ?: "You joined the circle.")
    } catch (error: CancellationException) {
        throw error
    } catch (error: HttpException) {
        if (error.code() == 401) CircleActionResult.SignedOut
        else CircleActionResult.Failure(ApiException.from(error, json).message)
    } catch (_: IOException) {
        CircleActionResult.Offline
    } catch (error: Exception) {
        CircleActionResult.Failure(ApiException.from(error, json).message)
    }

    suspend fun pay(circleId: Int): String? = try {
        preferences.accessToken.first()?.let { authInterceptor.token = it }
        val response = api.payCircle(circleId, PayCircleRequest())
        refreshDetail(circleId)
        if (response.fundWalletRequired) response.message ?: "Fund your wallet first." else null
    } catch (error: CancellationException) {
        throw error
    } catch (error: Exception) {
        ApiException.from(error, json).message
    }

    private fun detailKey(circleId: Int): String = "$CIRCLE_DETAIL_PREFIX$circleId"
}
