package com.cashflow.circle.data.repository

import com.cashflow.circle.data.api.AddBankAccountRequest
import com.cashflow.circle.data.api.ApiException
import com.cashflow.circle.data.api.ApiService
import com.cashflow.circle.data.api.AuthInterceptor
import com.cashflow.circle.data.api.BankAccountDto
import com.cashflow.circle.data.api.FundOptionsResponse
import com.cashflow.circle.data.api.FundSubmitResponse
import com.cashflow.circle.data.api.SafelockDepositRequest
import com.cashflow.circle.data.api.SavingsActionRequest
import com.cashflow.circle.data.api.SavingsGoalRequest
import com.cashflow.circle.data.api.WithdrawResponse
import com.cashflow.circle.data.preferences.PreferencesDataStore
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.flow.first
import kotlinx.serialization.json.Json
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.RequestBody.Companion.toRequestBody
import retrofit2.HttpException
import java.io.IOException
import javax.inject.Inject
import javax.inject.Singleton

sealed interface WalletActionResult<out T> {
    data class Success<T>(val data: T) : WalletActionResult<T>
    data object Offline : WalletActionResult<Nothing>
    data object SignedOut : WalletActionResult<Nothing>
    data class Failure(val message: String) : WalletActionResult<Nothing>
}

@Singleton
class WalletActionsRepository @Inject constructor(
    private val api: ApiService,
    private val authInterceptor: AuthInterceptor,
    private val preferences: PreferencesDataStore,
    private val json: Json
) {
    suspend fun fundOptions(): WalletActionResult<FundOptionsResponse> = call { api.fundOptions() }

    suspend fun bankAccounts(): WalletActionResult<List<BankAccountDto>> = call { api.bankAccounts().data }

    suspend fun fund(
        amount: Double,
        paymentAccountId: Int,
        reference: String? = null
    ): WalletActionResult<FundSubmitResponse> = call {
        api.fundWallet(
            amount = amount.toString().toRequestBody("text/plain".toMediaType()),
            paymentAccountId = paymentAccountId.toString().toRequestBody("text/plain".toMediaType()),
            reference = reference?.takeIf { it.isNotBlank() }?.toRequestBody("text/plain".toMediaType()),
            proof = null
        )
    }

    suspend fun withdraw(amount: Double, bankAccountId: Int): WalletActionResult<WithdrawResponse> =
        call { api.withdraw(com.cashflow.circle.data.api.WithdrawRequest(amount, bankAccountId)) }

    suspend fun addBankAccount(
        bankName: String,
        accountName: String,
        accountNumber: String
    ): WalletActionResult<String?> = call {
        api.addBankAccount(AddBankAccountRequest(bankName, accountName, accountNumber)).message
    }

    suspend fun setDefaultBankAccount(bankAccountId: Int): WalletActionResult<String?> = call {
        api.setDefaultBankAccount(bankAccountId).message
    }

    suspend fun deleteBankAccount(bankAccountId: Int): WalletActionResult<String?> = call {
        api.deleteBankAccount(bankAccountId).message
    }

    suspend fun depositTargetSavings(amount: Double): WalletActionResult<String?> = call {
        api.depositTargetSavings(SavingsActionRequest(amount)).message
    }

    suspend fun withdrawTargetSavings(amount: Double): WalletActionResult<String?> = call {
        api.withdrawTargetSavings(SavingsActionRequest(amount)).message
    }

    suspend fun saveTargetSavingsGoal(name: String?, amount: Double): WalletActionResult<String?> = call {
        api.setTargetSavingsGoal(SavingsGoalRequest(name, amount)).message
    }

    suspend fun depositSafelock(amount: Double, lockPeriod: Int): WalletActionResult<String?> = call {
        api.depositSafelock(SafelockDepositRequest(amount, lockPeriod)).message
    }

    suspend fun withdrawSafelock(amount: Double): WalletActionResult<String?> = call {
        api.withdrawSafelock(SavingsActionRequest(amount)).message
    }

    suspend fun depositAssetSavings(amount: Double): WalletActionResult<String?> = call {
        api.depositAssetSavings(SavingsActionRequest(amount)).message
    }

    suspend fun withdrawAssetSavings(amount: Double): WalletActionResult<String?> = call {
        api.withdrawAssetSavings(SavingsActionRequest(amount)).message
    }

    suspend fun saveAssetSavingsGoal(name: String?, amount: Double): WalletActionResult<String?> = call {
        api.setAssetSavingsGoal(SavingsGoalRequest(name, amount)).message
    }

    private suspend fun <T> call(block: suspend () -> T): WalletActionResult<T> {
        val token = preferences.accessToken.first()
        if (token.isNullOrBlank()) return WalletActionResult.SignedOut
        authInterceptor.token = token
        return try {
            WalletActionResult.Success(block())
        } catch (error: CancellationException) {
            throw error
        } catch (error: HttpException) {
            if (error.code() == 401) WalletActionResult.SignedOut
            else WalletActionResult.Failure(ApiException.from(error, json).message)
        } catch (_: IOException) {
            WalletActionResult.Offline
        } catch (error: Exception) {
            WalletActionResult.Failure(ApiException.from(error, json).message)
        }
    }
}
