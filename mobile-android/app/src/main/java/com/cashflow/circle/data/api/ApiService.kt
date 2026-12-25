package com.cashflow.circle.data.api

import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MultipartBody
import okhttp3.RequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.Multipart
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Part
import retrofit2.http.Path

private fun String.asRequestBody(): RequestBody = toRequestBody("text/plain".toMediaType())

interface ApiService {
    @GET("health")
    suspend fun health(): HealthResponse

    @GET("config")
    suspend fun config(): AppConfigResponse

    @POST("auth/login")
    suspend fun login(@Body request: LoginRequest): LoginResponse

    @POST("auth/2fa/verify")
    suspend fun verifyTwoFactor(@Body request: TwoFactorVerifyRequest): AuthResponse

    @GET("auth/me")
    suspend fun me(): UserDto

    @POST("auth/logout")
    suspend fun logout(): MessageResponse

    @POST("auth/logout-all")
    suspend fun logoutAll(): MessageResponse

    @PUT("profile")
    suspend fun updateProfile(@Body request: UpdateProfileRequest): ProfileResponse

    @Multipart
    @POST("profile/avatar")
    suspend fun uploadAvatar(@Part avatar: MultipartBody.Part): ProfileResponse

    @PUT("profile/password")
    suspend fun changePassword(@Body request: ChangePasswordRequest): MessageResponse

    @POST("profile/bvn")
    suspend fun verifyBvn(@Body request: BvnRequest): MessageResponse

    @GET("profile/2fa")
    suspend fun twoFactorSetup(): TwoFactorSetupResponse

    @POST("profile/2fa/confirm")
    suspend fun confirmTwoFactor(@Body request: ConfirmTwoFactorRequest): ConfirmTwoFactorResponse

    @POST("profile/2fa/disable")
    suspend fun disableTwoFactor(@Body request: DisableTwoFactorRequest): MessageResponse

    @GET("profile/2fa/recovery-codes")
    suspend fun recoveryCodes(): RecoveryCodesResponse

    @GET("dashboard")
    suspend fun dashboard(): DashboardResponse

    @GET("notifications")
    suspend fun notifications(): NotificationPage

    @GET("notifications/unread")
    suspend fun unreadNotifications(): UnreadNotificationsResponse

    @POST("notifications/{notification}/read")
    suspend fun markNotificationRead(@Path("notification") notification: String): MessageResponse

    @POST("notifications/read-all")
    suspend fun markAllNotificationsRead(): MessageResponse

    @PUT("notifications/preferences")
    suspend fun updateNotificationPreferences(@Body request: NotificationPreferencesRequest): NotificationPreferencesResponse

    @GET("wallet")
    suspend fun wallet(): WalletSummaryResponse

    @GET("wallet/transactions")
    suspend fun walletTransactions(): TransactionPage

    @GET("wallet/fund")
    suspend fun fundOptions(): FundOptionsResponse

    @Multipart
    @POST("wallet/fund")
    suspend fun fundWallet(
        @Part("amount") amount: RequestBody,
        @Part("payment_account_id") paymentAccountId: RequestBody,
        @Part("reference") reference: RequestBody? = null,
        @Part proof: MultipartBody.Part? = null
    ): FundSubmitResponse

    @GET("wallet/withdrawals")
    suspend fun withdrawals(): WithdrawalsResponse

    @POST("wallet/withdraw")
    suspend fun withdraw(@Body request: WithdrawRequest): WithdrawResponse

    @GET("wallet/bank-accounts")
    suspend fun bankAccounts(): BankAccountsResponse

    @POST("wallet/bank-accounts")
    suspend fun addBankAccount(@Body request: AddBankAccountRequest): AddBankAccountResponse

    @DELETE("wallet/bank-accounts/{bankAccount}")
    suspend fun deleteBankAccount(@Path("bankAccount") bankAccountId: Int): MessageResponse

    @POST("wallet/bank-accounts/{bankAccount}/default")
    suspend fun setDefaultBankAccount(@Path("bankAccount") bankAccountId: Int): BankAccountMutationResponse

    @POST("wallet/target-savings/deposit")
    suspend fun depositTargetSavings(@Body request: SavingsActionRequest): SavingsActionResponse

    @POST("wallet/target-savings/withdraw")
    suspend fun withdrawTargetSavings(@Body request: SavingsActionRequest): SavingsActionResponse

    @POST("wallet/target-savings/goal")
    suspend fun setTargetSavingsGoal(@Body request: SavingsGoalRequest): SavingsActionResponse

    @POST("wallet/safelock/deposit")
    suspend fun depositSafelock(@Body request: SafelockDepositRequest): SavingsActionResponse

    @POST("wallet/safelock/withdraw")
    suspend fun withdrawSafelock(@Body request: SavingsActionRequest): SavingsActionResponse

    @POST("wallet/asset-savings/deposit")
    suspend fun depositAssetSavings(@Body request: SavingsActionRequest): SavingsActionResponse

    @POST("wallet/asset-savings/withdraw")
    suspend fun withdrawAssetSavings(@Body request: SavingsActionRequest): SavingsActionResponse

    @POST("wallet/asset-savings/goal")
    suspend fun setAssetSavingsGoal(@Body request: SavingsGoalRequest): SavingsActionResponse

    @GET("circles")
    suspend fun circles(): CircleListResponse

    @GET("circles/mine")
    suspend fun myCircles(): CircleListResponse

    @GET("circles/{circle}")
    suspend fun circle(@Path("circle") circleId: Int): CircleDetailResponse

    @GET("circles/{circle}/rules")
    suspend fun circleRules(@Path("circle") circleId: Int): CircleRulesResponse

    @GET("circles/{circle}/calendar")
    suspend fun circleCalendar(@Path("circle") circleId: Int): CircleCalendarResponse

    @GET("circles/{circle}/contributions")
    suspend fun circleContributions(@Path("circle") circleId: Int): CircleContributionsResponse

    @POST("circles/{circle}/join")
    suspend fun joinCircle(
        @Path("circle") circleId: Int,
        @Body request: JoinCircleRequest
    ): JoinCircleResponse

    @POST("circles/{circle}/pay")
    suspend fun payCircle(
        @Path("circle") circleId: Int,
        @Body request: PayCircleRequest
    ): PayCircleResponse

    @POST("circles/{circle}/leave")
    suspend fun leaveCircle(@Path("circle") circleId: Int): MessageResponse

    @GET("contributions")
    suspend fun contributions(): ContributionsResponse

    @GET("contributions/upcoming")
    suspend fun upcomingContributions(): UpcomingContributionsResponse

    @GET("support/faqs")
    suspend fun supportFaqs(): FaqsResponse

    @GET("support/tickets")
    suspend fun supportTickets(): TicketPage

    @POST("support/tickets")
    suspend fun createSupportTicket(@Body request: CreateTicketRequest): CreateTicketResponse

    @GET("support/tickets/{ticket}")
    suspend fun supportTicket(@Path("ticket") ticketId: Int): TicketDetailResponse

    @POST("push/subscribe")
    suspend fun pushSubscribe(@Body request: PushSubscribeRequest): PushResponse

    @POST("push/unsubscribe")
    suspend fun pushUnsubscribe(@Body request: PushUnsubscribeRequest): PushResponse
}
