package com.cashflow.circle.data.api

import kotlinx.serialization.KSerializer
import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable
import kotlinx.serialization.descriptors.SerialDescriptor
import kotlinx.serialization.encoding.Decoder
import kotlinx.serialization.encoding.Encoder
import kotlinx.serialization.json.JsonArray
import kotlinx.serialization.json.JsonElement
import kotlinx.serialization.json.JsonObject
import kotlinx.serialization.json.JsonTransformingSerializer

@Serializable
data class HealthResponse(val status: String = "ok")

@Serializable
data class LoginRequest(
    val login: String,
    val password: String,
    val deviceName: String = "android"
)

@Serializable
data class TwoFactorVerifyRequest(
    val code: String? = null,
    val recoveryCode: String? = null,
    val deviceName: String = "android"
)

@Serializable
data class LoginResponse(
    val message: String? = null,
    val user: UserDto? = null,
    val token: String? = null,
    val tokenType: String? = null,
    val abilities: List<String> = emptyList(),
    val expiresAt: String? = null,
    val twoFactorRequired: Boolean = false,
    val challengeToken: String? = null
)

@Serializable
data class AuthResponse(
    val message: String? = null,
    val user: UserDto,
    val token: String,
    val tokenType: String = "Bearer",
    val abilities: List<String> = emptyList(),
    val expiresAt: String? = null
)

@Serializable
data class UserDto(
    val id: Int = 0,
    val name: String = "",
    val username: String? = null,
    val email: String? = null,
    val phone: String? = null,
    val role: String = "",
    val avatarUrl: String? = null,
    val emailVerified: Boolean = false,
    val bvnVerified: Boolean = false,
    val twoFactorEnabled: Boolean = false,
    val notificationPreferences: NotificationPreferencesDto? = null,
    val wallet: WalletDto? = null,
    val createdAt: String? = null
)

@Serializable(with = NotificationPreferencesSerializer::class)
data class NotificationPreferencesDto(
    val paymentReminder: Boolean = true,
    val paymentOverdue: Boolean = true,
    val payoutReady: Boolean = true,
    val penaltyApplied: Boolean = true
)

@Serializable
private data class NotificationPreferencesPayload(
    val paymentReminder: Boolean = true,
    val paymentOverdue: Boolean = true,
    val payoutReady: Boolean = true,
    val penaltyApplied: Boolean = true
)

private object NotificationPreferencesPayloadSerializer : JsonTransformingSerializer<NotificationPreferencesPayload>(
    NotificationPreferencesPayload.serializer()
) {
    override fun transformDeserialize(element: JsonElement): JsonElement {
        return if (element is JsonArray) JsonObject(emptyMap()) else element
    }
}

object NotificationPreferencesSerializer : KSerializer<NotificationPreferencesDto> {
    override val descriptor: SerialDescriptor = NotificationPreferencesPayloadSerializer.descriptor

    override fun serialize(encoder: Encoder, value: NotificationPreferencesDto) {
        NotificationPreferencesPayloadSerializer.serialize(encoder, value.toPayload())
    }

    override fun deserialize(decoder: Decoder): NotificationPreferencesDto {
        return NotificationPreferencesPayloadSerializer.deserialize(decoder).toDto()
    }

    private fun NotificationPreferencesDto.toPayload() = NotificationPreferencesPayload(
        paymentReminder = paymentReminder,
        paymentOverdue = paymentOverdue,
        payoutReady = payoutReady,
        penaltyApplied = penaltyApplied
    )

    private fun NotificationPreferencesPayload.toDto() = NotificationPreferencesDto(
        paymentReminder = paymentReminder,
        paymentOverdue = paymentOverdue,
        payoutReady = payoutReady,
        penaltyApplied = penaltyApplied
    )
}

@Serializable
data class WalletDto(
    val id: Int = 0,
    val availableBalance: Double = 0.0,
    val lockedBalance: Double = 0.0,
    val savingsBalance: Double = 0.0,
    val totalBalance: Double = 0.0,
    val virtualAccount: VirtualAccountDto? = null
)

@Serializable
data class VirtualAccountDto(
    val number: String? = null,
    val name: String? = null,
    val bank: String? = null
)

@Serializable
data class MessageResponse(val message: String? = null)

@Serializable
data class ApiErrorResponse(
    val message: String? = null,
    val errors: Map<String, List<String>> = emptyMap()
)

@Serializable
data class DashboardResponse(
    val user: UserDto,
    val stats: DashboardStats,
    val circles: List<JsonObject> = emptyList(),
    val recentContributions: List<JsonObject> = emptyList(),
    val recentPayouts: List<JsonObject> = emptyList(),
    val checklist: ChecklistDto
)

@Serializable
data class DashboardStats(
    val activeCircles: Int = 0,
    val totalCircles: Int = 0,
    val totalContributed: Double = 0.0,
    val totalReceived: Double = 0.0,
    val availableBalance: Double = 0.0,
    val lockedBalance: Double = 0.0,
    val unreadNotifications: Int = 0,
    val hasBankAccount: Boolean = false
)

@Serializable
data class ChecklistDto(
    val items: List<ChecklistItemDto> = emptyList(),
    val completed: Int = 0,
    val total: Int = 0,
    val allDone: Boolean = false
)

@Serializable
data class ChecklistItemDto(
    val key: String = "",
    val label: String = "",
    val done: Boolean = false
)

@Serializable
data class NotificationPage(
    val data: List<NotificationDto> = emptyList(),
    val meta: PaginationMeta? = null
)

@Serializable
data class PaginationMeta(
    val total: Int = 0,
    val perPage: Int = 0,
    val currentPage: Int = 0,
    val lastPage: Int = 0
)

@Serializable
data class NotificationDto(
    val id: String = "",
    val type: String? = null,
    val title: String? = null,
    val message: String? = null,
    @SerialName("data") val payload: JsonObject? = null,
    val read: Boolean = false,
    val readAt: String? = null,
    val createdAt: String? = null
)

@Serializable
data class UnreadNotificationsResponse(
    val count: Int = 0,
    val alert: UnreadAlertDto? = null
)

@Serializable
data class UnreadAlertDto(
    val id: String = "",
    val message: String? = null
)

@Serializable
data class WalletSummaryResponse(
    val wallet: WalletDetailsDto? = null,
    val recentTransactions: List<TransactionDto> = emptyList(),
    val pendingWithdrawal: WithdrawalRequestDto? = null
)

@Serializable
data class WalletDetailsDto(
    val id: Int = 0,
    val availableBalance: Double = 0.0,
    val lockedBalance: Double = 0.0,
    val savingsBalance: Double = 0.0,
    val targetSavingsBalance: Double = 0.0,
    val safelockBalance: Double = 0.0,
    val assetSavingsBalance: Double = 0.0,
    val totalBalance: Double = 0.0,
    val pendingFundingTotal: Double? = null,
    val virtualAccount: VirtualAccountDto? = null,
    val safelockLockedUntil: String? = null,
    val targetSavingsGoal: SavingsGoalDto? = null,
    val assetSavingsGoal: SavingsGoalDto? = null,
    val updatedAt: String? = null
)

@Serializable
data class SavingsGoalDto(
    val name: String? = null,
    val goal: Double = 0.0,
    val saved: Double = 0.0,
    val remaining: Double = 0.0,
    val percent: Double = 0.0,
    val complete: Boolean = false
)

@Serializable
data class TransactionDto(
    val id: Int = 0,
    val walletId: Int = 0,
    val type: String = "",
    val amount: Double = 0.0,
    val balanceBefore: Double = 0.0,
    val balanceAfter: Double = 0.0,
    val reference: String? = null,
    val description: String? = null,
    val createdAt: String? = null
)

@Serializable
data class TransactionPage(
    val data: List<TransactionDto> = emptyList(),
    val meta: PaginationMeta? = null
)

@Serializable
data class WithdrawalRequestDto(
    val id: Int = 0,
    val amount: Double = 0.0,
    val feePercent: Double = 0.0,
    val feeAmount: Double = 0.0,
    val netAmount: Double = 0.0,
    val bankName: String? = null,
    val accountNumber: String? = null,
    val accountName: String? = null,
    val reference: String? = null,
    val status: String = "",
    val adminNote: String? = null,
    val reviewedAt: String? = null,
    val paidAt: String? = null,
    val createdAt: String? = null
)

@Serializable
data class WalletSnapshot(
    val wallet: WalletDetailsDto? = null,
    val recentTransactions: List<TransactionDto> = emptyList(),
    val pendingWithdrawal: WithdrawalRequestDto? = null,
    val transactions: List<TransactionDto> = emptyList()
)

@Serializable
data class CircleDto(
    val id: Int = 0,
    val name: String = "",
    val description: String? = null,
    val contributionAmount: Double = 0.0,
    val maxMembers: Int = 0,
    val membersCount: Int? = null,
    val slotsUsed: Int = 0,
    val slotsRemaining: Int = 0,
    val cycleFrequency: String = "",
    val frequencyLabel: String = "",
    val customCycleDays: Int? = null,
    val payoutEveryNCycles: Int = 1,
    val accumulationProgress: Double? = null,
    val accumulationLabel: String? = null,
    val status: String = "",
    val statusLabel: String = "",
    val isActive: Boolean = false,
    val isFull: Boolean = false,
    val currentCycle: Int = 0,
    val totalCycles: Int = 0,
    val nextCycleDueAt: String? = null,
    val startDate: String? = null,
    val endDate: String? = null,
    val estimatedEndDate: String? = null,
    val contributionPerCycle: Double = 0.0,
    val payoutAmount: Double = 0.0,
    val penalty: FeeAmountDto? = null,
    val commission: FeeAmountDto? = null,
    val myMembership: CircleMemberDto? = null,
    val hasPaidThisCycle: Boolean? = null,
    val nextPayoutDate: String? = null,
    val estimatedPayoutDate: String? = null,
    val myPayout: CirclePayoutDto? = null,
    val createdAt: String? = null
)

@Serializable
data class FeeAmountDto(
    val type: String? = null,
    val rate: Double? = null,
    val amount: Double = 0.0,
    val label: String? = null
)

@Serializable
data class CircleMemberDto(
    val id: Int = 0,
    val circleId: Int = 0,
    val userId: Int = 0,
    val user: UserDto? = null,
    val slotsCount: Int = 0,
    val payoutOrder: Int = 0,
    val positionLabel: String = "",
    val groupType: String? = null,
    val status: String = "",
    val totalContribution: Double = 0.0,
    val joinedAt: String? = null
)

@Serializable
data class CirclePayoutDto(
    val id: Int = 0,
    val circleId: Int = 0,
    val userId: Int = 0,
    val cycleNumber: Int = 0,
    val amount: Double = 0.0,
    val status: String = "",
    val reference: String? = null,
    val paidAt: String? = null,
    val createdAt: String? = null
)

@Serializable
data class CircleDetailResponse(
    val circle: CircleDto,
    val members: List<CircleMemberDto> = emptyList(),
    val myContributionAmount: Double = 0.0,
    val myTotalContributed: Double = 0.0,
    val myTotalPaidOut: Double = 0.0,
    val hasBankAccount: Boolean = false,
    val wallet: WalletDetailsDto? = null
)

@Serializable
data class CircleRulesResponse(
    val circle: CircleDto? = null,
    val members: List<CircleMemberDto> = emptyList(),
    val nextOrder: Int = 0,
    val totalMembers: Int = 0,
    val slotsRemaining: Int = 0,
    val totalPositions: Int = 0,
    val estimatedPayoutDate: String? = null,
    val estimatedEndDate: String? = null,
    val estimatedPool: Double = 0.0,
    val estimatedPayoutAmount: Double = 0.0,
    val accumulationCycles: Int? = null,
    val accumulatedPool: Double? = null,
    val rules: CircleRulesDto? = null
)

@Serializable
data class CircleRulesDto(
    val contributionAmount: Double = 0.0,
    val frequencyLabel: String? = null,
    val penalty: FeeLabelDto? = null,
    val commission: FeeLabelDto? = null
)

@Serializable
data class FeeLabelDto(
    val type: String? = null,
    val label: String? = null
)

@Serializable
data class CircleCalendarResponse(
    val circle: CircleDto? = null,
    val calendar: List<CalendarEntryDto> = emptyList()
)

@Serializable
data class CalendarEntryDto(
    val cycle: Int = 0,
    val member: String? = null,
    val date: String = "",
    val amount: Double = 0.0,
    val isCurrent: Boolean = false,
    val isPayoutDay: Boolean = false,
    val accumulationDay: Int = 0
)

@Serializable
data class JoinCircleRequest(val slotsCount: Int = 1)

@Serializable
data class PayCircleRequest(val source: String = "wallet")

@Serializable
data class JoinCircleResponse(
    val message: String? = null,
    val membership: CircleMemberDto? = null,
    val circle: CircleDto? = null
)

@Serializable
data class PayCircleResponse(
    val message: String? = null,
    val fundWalletRequired: Boolean = false,
    val requiredAmount: Double = 0.0,
    val virtualAccount: VirtualAccountDto? = null
)

@Serializable
data class CircleListResponse(
    val data: List<CircleDto> = emptyList()
)

@Serializable
data class CirclesSnapshot(
    val available: List<CircleDto> = emptyList(),
    val mine: List<CircleDto> = emptyList()
)

@Serializable
data class CircleDetailSnapshot(
    val detail: CircleDetailResponse? = null,
    val rules: CircleRulesResponse? = null,
    val calendar: CircleCalendarResponse? = null
)

@Serializable
data class AppConfigResponse(
    val app: AppInfoDto,
    val currency: CurrencyDto,
    val limits: LimitsDto,
    val circles: CircleConfigDto,
    val paymentAccounts: List<PaymentAccountDto> = emptyList()
)

@Serializable
data class AppInfoDto(
    val name: String = "",
    val supportEmail: String? = null,
    val supportWhatsapp: String? = null,
    val supportWhatsappUrl: String? = null
)

@Serializable
data class CurrencyDto(val code: String = "NGN", val symbol: String = "₦")

@Serializable
data class LimitsDto(
    val minFunding: Double = 1.0,
    val minWithdrawal: Double = 100.0,
    val maxWithdrawalFeePercent: Double = 100.0,
    val withdrawalFeePercent: Double = 0.0
)

@Serializable
data class CircleConfigDto(
    val minSlots: Int = 1,
    val maxSlotsPerJoin: Int = 10,
    val frequencyOptions: List<FrequencyOptionDto> = emptyList()
)

@Serializable
data class FrequencyOptionDto(val value: String = "", val label: String = "")

@Serializable
data class PaymentAccountDto(
    val id: Int = 0,
    val bankName: String = "",
    val accountName: String = "",
    val accountNumber: String = "",
    val isActive: Boolean = false
)

@Serializable
data class UpdateProfileRequest(
    val name: String,
    val username: String,
    val email: String? = null,
    val phone: String? = null
)

@Serializable
data class ProfileResponse(val message: String? = null, val user: UserDto)

@Serializable
data class ChangePasswordRequest(
    val currentPassword: String,
    val password: String,
    val passwordConfirmation: String
)

@Serializable
data class BvnRequest(val bvn: String)

@Serializable
data class TwoFactorSetupResponse(
    val secret: String = "",
    val otpauthUrl: String? = null,
    val issuer: String? = null,
    val account: String? = null,
    val message: String? = null
)

@Serializable
data class ConfirmTwoFactorRequest(val code: String)

@Serializable
data class RecoveryCodesResponse(val recoveryCodes: List<String> = emptyList())

@Serializable
data class ConfirmTwoFactorResponse(
    val message: String? = null,
    val recoveryCodes: List<String> = emptyList()
)

@Serializable
data class DisableTwoFactorRequest(val password: String)

@Serializable
data class FundOptionsResponse(
    val wallet: WalletDetailsDto? = null,
    val paymentAccounts: List<PaymentAccountDto> = emptyList(),
    val fundingRequests: List<FundingRequestDto> = emptyList(),
    val limits: LimitsDto? = null
)

@Serializable
data class FundingRequestDto(
    val id: Int = 0,
    val amount: Double = 0.0,
    val reference: String? = null,
    val status: String = "",
    val proofUrl: String? = null,
    val paymentAccount: PaymentAccountDto? = null,
    val adminNote: String? = null,
    val reviewedAt: String? = null,
    val createdAt: String? = null
)

@Serializable
data class FundSubmitResponse(
    val message: String? = null,
    val fundingRequest: FundingRequestDto? = null
)

@Serializable
data class WithdrawalsResponse(
    val withdrawalRequests: List<WithdrawalRequestDto> = emptyList(),
    val feePercent: Double = 0.0,
    val minAmount: Double = 100.0
)

@Serializable
data class WithdrawRequest(val amount: Double, val bankAccountId: Int)

@Serializable
data class WithdrawResponse(
    val message: String? = null,
    val withdrawalRequest: WithdrawalRequestDto? = null,
    val wallet: WalletDetailsDto? = null
)

@Serializable
data class BankAccountDto(
    val id: Int = 0,
    val bankName: String = "",
    val accountName: String = "",
    val accountNumber: String = "",
    val maskedNumber: String? = null,
    val isDefault: Boolean = false,
    val createdAt: String? = null
)

@Serializable
data class BankAccountsResponse(val data: List<BankAccountDto> = emptyList())

@Serializable
data class AddBankAccountRequest(
    val bankName: String,
    val accountName: String,
    val accountNumber: String
)

@Serializable
data class AddBankAccountResponse(
    val message: String? = null,
    val bankAccount: BankAccountDto? = null
)

@Serializable
data class BankAccountMutationResponse(
    val message: String? = null,
    val bankAccount: BankAccountDto? = null
)

@Serializable
data class LedgerDto(
    val id: Int = 0,
    val circleId: Int? = null,
    val circleName: String? = null,
    val userId: Int? = null,
    val userName: String? = null,
    val type: String = "",
    val amount: Double = 0.0,
    val cycleNumber: Int = 0,
    val reference: String? = null,
    val description: String? = null,
    val method: String? = null,
    val createdAt: String? = null
)

@Serializable
data class CircleContributionsResponse(
    val circle: CircleDto? = null,
    val contributions: List<LedgerDto> = emptyList(),
    val summary: CircleContributionSummaryDto? = null
)

@Serializable
data class CircleContributionSummaryDto(
    val totalContributed: Double = 0.0,
    val totalPaidOut: Double = 0.0
)

@Serializable
data class ContributionsResponse(
    val summary: ContributionsSummaryDto? = null,
    val contributions: List<LedgerDto> = emptyList(),
    val payouts: List<LedgerDto> = emptyList()
)

@Serializable
data class ContributionsSummaryDto(
    val totalContributed: Double = 0.0,
    val totalPaidOut: Double = 0.0,
    val contributionsCount: Int = 0,
    val payoutsCount: Int = 0
)

@Serializable
data class UpcomingContributionsResponse(
    val upcoming: List<UpcomingContributionDto> = emptyList()
)

@Serializable
data class UpcomingContributionDto(
    val circle: CircleDto? = null,
    val nextDeductionCycle: Int = 0,
    val payoutOrder: Int? = null,
    val isMyPayout: Boolean = false,
    val contributionAmount: Double = 0.0,
    val nextCycleDueAt: String? = null
)

@Serializable
data class NotificationPreferencesRequest(
    val paymentReminder: Boolean? = null,
    val paymentOverdue: Boolean? = null,
    val payoutReady: Boolean? = null,
    val penaltyApplied: Boolean? = null
)

@Serializable
data class NotificationPreferencesResponse(
    val message: String? = null,
    val preferences: NotificationPreferencesDto? = null
)

@Serializable
data class FaqsResponse(val faqs: List<FaqDto> = emptyList())

@Serializable
data class FaqDto(val question: String = "", val answer: String = "")

@Serializable
data class TicketPage(
    val data: List<SupportTicketDto> = emptyList(),
    val meta: PaginationMeta? = null
)

@Serializable
data class SupportTicketDto(
    val id: Int = 0,
    val name: String = "",
    val email: String? = null,
    val subject: String = "",
    val message: String = "",
    val status: String = "",
    val adminReply: String? = null,
    val resolvedAt: String? = null,
    val createdAt: String? = null,
    val updatedAt: String? = null
)

@Serializable
data class CreateTicketRequest(
    val name: String,
    val email: String? = null,
    val subject: String,
    val message: String
)

@Serializable
data class CreateTicketResponse(
    val message: String? = null,
    val ticket: SupportTicketDto? = null
)

@Serializable
data class TicketDetailResponse(val data: SupportTicketDto)

@Serializable
data class SavingsActionRequest(val amount: Double)

@Serializable
data class SavingsGoalRequest(val goalName: String? = null, val goalAmount: Double)

@Serializable
data class SafelockDepositRequest(val amount: Double, val lockPeriod: Int)

@Serializable
data class SavingsActionResponse(
    val message: String? = null,
    val wallet: WalletDetailsDto? = null
)

@Serializable
data class PushSubscribeRequest(
    val endpoint: String? = null,
    val p256dh: String? = null,
    val auth: String? = null,
    val token: String? = null,
    val platform: String = "android"
)

@Serializable
data class PushUnsubscribeRequest(
    val endpoint: String? = null,
    val token: String? = null
)

@Serializable
data class PushResponse(val success: Boolean = false, val message: String? = null)
