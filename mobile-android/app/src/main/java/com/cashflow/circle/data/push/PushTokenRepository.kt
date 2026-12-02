package com.cashflow.circle.data.push

import com.cashflow.circle.data.api.ApiException
import com.cashflow.circle.data.api.ApiService
import com.cashflow.circle.data.api.AuthInterceptor
import com.cashflow.circle.data.api.PushSubscribeRequest
import com.cashflow.circle.data.api.PushUnsubscribeRequest
import com.cashflow.circle.data.preferences.PreferencesDataStore
import com.google.firebase.messaging.FirebaseMessaging
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.suspendCancellableCoroutine
import kotlinx.serialization.json.Json
import retrofit2.HttpException
import java.io.IOException
import javax.inject.Inject
import javax.inject.Singleton
import kotlin.coroutines.resume
import kotlin.coroutines.resumeWithException

sealed interface PushResult<out T> {
    data class Success<T>(val data: T) : PushResult<T>
    data object Offline : PushResult<Nothing>
    data object SignedOut : PushResult<Nothing>
    data object Unavailable : PushResult<Nothing>
    data class Failure(val message: String) : PushResult<Nothing>
}

@Singleton
class PushTokenRepository @Inject constructor(
    private val api: ApiService,
    private val authInterceptor: AuthInterceptor,
    private val preferences: PreferencesDataStore,
    private val json: Json
) {
    suspend fun currentToken(): String? {
        return try {
            suspendCancellableCoroutine { continuation ->
                FirebaseMessaging.getInstance().token
                    .addOnSuccessListener { token -> continuation.resume(token) }
                    .addOnFailureListener { error -> continuation.resumeWithException(error) }
            }
        } catch (_: Exception) {
            null
        }
    }

    suspend fun subscribe(token: String): PushResult<Boolean> = call {
        api.pushSubscribe(PushSubscribeRequest(token = token, platform = "android")).success
    }

    suspend fun subscribeEndpoint(endpoint: String, p256dh: String, auth: String): PushResult<Boolean> = call {
        api.pushSubscribe(
            PushSubscribeRequest(endpoint = endpoint, p256dh = p256dh, auth = auth, platform = "web")
        ).success
    }

    suspend fun unsubscribe(token: String): PushResult<Boolean> = call {
        api.pushUnsubscribe(PushUnsubscribeRequest(token = token)).success
    }

    private suspend fun <T> call(block: suspend () -> T): PushResult<T> {
        val token = preferences.accessToken.first()
        if (token.isNullOrBlank()) return PushResult.SignedOut
        authInterceptor.token = token
        return try {
            PushResult.Success(block())
        } catch (error: CancellationException) {
            throw error
        } catch (error: HttpException) {
            if (error.code() == 401) PushResult.SignedOut
            else PushResult.Failure(ApiException.from(error, json).message)
        } catch (_: IOException) {
            PushResult.Offline
        } catch (error: Exception) {
            PushResult.Failure(ApiException.from(error, json).message)
        }
    }
}
