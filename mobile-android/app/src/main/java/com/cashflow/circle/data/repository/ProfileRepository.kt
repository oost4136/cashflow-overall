package com.cashflow.circle.data.repository

import android.content.Context
import android.net.Uri
import com.cashflow.circle.data.api.ApiException
import com.cashflow.circle.data.api.ApiService
import com.cashflow.circle.data.api.AuthInterceptor
import com.cashflow.circle.data.api.BvnRequest
import com.cashflow.circle.data.api.ChangePasswordRequest
import com.cashflow.circle.data.api.ConfirmTwoFactorRequest
import com.cashflow.circle.data.api.ConfirmTwoFactorResponse
import com.cashflow.circle.data.api.DisableTwoFactorRequest
import com.cashflow.circle.data.api.MessageResponse
import com.cashflow.circle.data.api.NotificationPreferencesRequest
import com.cashflow.circle.data.api.NotificationPreferencesResponse
import com.cashflow.circle.data.api.RecoveryCodesResponse
import com.cashflow.circle.data.api.TwoFactorSetupResponse
import com.cashflow.circle.data.api.UpdateProfileRequest
import com.cashflow.circle.data.api.UserDto
import com.cashflow.circle.data.preferences.PreferencesDataStore
import dagger.hilt.android.qualifiers.ApplicationContext
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.flow.first
import kotlinx.serialization.json.Json
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.toRequestBody
import retrofit2.HttpException
import java.io.IOException
import javax.inject.Inject
import javax.inject.Singleton

sealed interface ProfileResult<out T> {
    data class Success<T>(val data: T) : ProfileResult<T>
    data object Offline : ProfileResult<Nothing>
    data object SignedOut : ProfileResult<Nothing>
    data class Failure(val message: String) : ProfileResult<Nothing>
}

@Singleton
class ProfileRepository @Inject constructor(
    private val api: ApiService,
    private val authInterceptor: AuthInterceptor,
    private val preferences: PreferencesDataStore,
    private val json: Json,
    @param:ApplicationContext private val context: Context
) {
    suspend fun me(): ProfileResult<UserDto> = call { api.me() }

    suspend fun updateProfile(request: UpdateProfileRequest): ProfileResult<UserDto> = call {
        api.updateProfile(request).user
    }

    suspend fun uploadAvatar(uri: Uri): ProfileResult<UserDto> = call {
        val mime = context.contentResolver.getType(uri) ?: "image/jpeg"
        val bytes = context.contentResolver.openInputStream(uri)?.use { it.readBytes() }
            ?: throw IOException("Could not read the selected image.")
        val part = MultipartBody.Part.createFormData(
            "avatar",
            "avatar.jpg",
            bytes.toRequestBody(mime.toMediaType())
        )
        api.uploadAvatar(part).user
    }

    suspend fun changePassword(request: ChangePasswordRequest): ProfileResult<MessageResponse> = call {
        api.changePassword(request)
    }

    suspend fun verifyBvn(bvn: String): ProfileResult<MessageResponse> = call {
        api.verifyBvn(BvnRequest(bvn))
    }

    suspend fun twoFactorSetup(): ProfileResult<TwoFactorSetupResponse> = call { api.twoFactorSetup() }

    suspend fun confirmTwoFactor(code: String): ProfileResult<ConfirmTwoFactorResponse> = call {
        api.confirmTwoFactor(ConfirmTwoFactorRequest(code))
    }

    suspend fun disableTwoFactor(password: String): ProfileResult<MessageResponse> = call {
        api.disableTwoFactor(DisableTwoFactorRequest(password))
    }

    suspend fun recoveryCodes(): ProfileResult<RecoveryCodesResponse> = call { api.recoveryCodes() }

    suspend fun updateNotificationPreferences(
        paymentReminder: Boolean,
        paymentOverdue: Boolean,
        payoutReady: Boolean,
        penaltyApplied: Boolean
    ): ProfileResult<NotificationPreferencesResponse> = call {
        api.updateNotificationPreferences(
            NotificationPreferencesRequest(
                paymentReminder = paymentReminder,
                paymentOverdue = paymentOverdue,
                payoutReady = payoutReady,
                penaltyApplied = penaltyApplied
            )
        )
    }

    private suspend fun <T> call(block: suspend () -> T): ProfileResult<T> {
        val token = preferences.accessToken.first()
        if (token.isNullOrBlank()) return ProfileResult.SignedOut
        authInterceptor.token = token
        return try {
            ProfileResult.Success(block())
        } catch (error: CancellationException) {
            throw error
        } catch (error: HttpException) {
            if (error.code() == 401) ProfileResult.SignedOut
            else ProfileResult.Failure(ApiException.from(error, json).message)
        } catch (_: IOException) {
            ProfileResult.Offline
        } catch (error: Exception) {
            ProfileResult.Failure(ApiException.from(error, json).message)
        }
    }
}
