<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\CircleController as AdminCircleController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FundingRequestController;
use App\Http\Controllers\Admin\PaymentAccountController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SupportTicketController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WithdrawalRequestController;
use App\Http\Controllers\CircleController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\BvnVerificationController;
use App\Http\Controllers\TwoFactorAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/offline', [HomeController::class, 'offline'])->name('offline');
Route::get('/csrf-refresh', fn() => response()->json(['token' => csrf_token()]))->name('csrf.refresh');

Route::get('/rules', [HomeController::class, 'rules'])->name('rules');
Route::get('/support', [HomeController::class, 'support'])->name('support');
Route::post('/support', [HomeController::class, 'submitSupport'])->name('support.submit');

Route::get('/tour', [TourController::class, 'index'])->name('tour.index');
Route::get('/tour/{slug}', [TourController::class, 'show'])->name('tour.show');

Route::get('/about', [PageController::class, 'show'])->defaults('page', 'about')->name('about');
Route::get('/contact', [PageController::class, 'show'])->defaults('page', 'contact')->name('contact');
Route::get('/pricing', [PageController::class, 'show'])->defaults('page', 'pricing')->name('pricing');
Route::get('/privacy', [PageController::class, 'show'])->defaults('page', 'privacy')->name('privacy');
Route::get('/terms', [PageController::class, 'show'])->defaults('page', 'terms')->name('terms');

Route::post('/kuda/webhook', [WebhookController::class, 'kudaWebhook'])->name('webhook.kuda')->middleware('throttle:webhook');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::get('/wallet/fund', [WalletController::class, 'fund'])->name('wallet.fund');
    Route::post('/wallet/fund', [WalletController::class, 'submitFundingRequest'])->name('wallet.fund.submit')->middleware('throttle:payment');
    Route::get('/wallet/transactions', [WalletController::class, 'transactions'])->name('wallet.transactions');
    Route::get('/wallet/withdraw', [WalletController::class, 'requestWithdrawal'])->name('wallet.withdraw');
    Route::post('/wallet/withdraw', [WalletController::class, 'submitWithdrawalRequest'])->name('wallet.withdraw.submit')->middleware('throttle:payment');
    Route::get('/wallet/bank-accounts', [WalletController::class, 'bankAccounts'])->name('wallet.bank-accounts');
    Route::post('/wallet/bank-accounts', [WalletController::class, 'storeBankAccount'])->name('wallet.bank-accounts.store');
    Route::delete('/wallet/bank-accounts/{bankAccount}', [WalletController::class, 'deleteBankAccount'])->name('wallet.bank-accounts.delete');
    Route::post('/wallet/bank-accounts/{bankAccount}/default', [WalletController::class, 'setDefaultBankAccount'])->name('wallet.bank-accounts.default');

    Route::get('/wallet/target-savings', [WalletController::class, 'showTargetSavings'])->name('wallet.target-savings');
    Route::get('/wallet/safelock', [WalletController::class, 'showSafelock'])->name('wallet.safelock');
    Route::get('/wallet/asset-savings', [WalletController::class, 'showAssetSavings'])->name('wallet.asset-savings');

    Route::post('/wallet/target-savings/deposit', [WalletController::class, 'depositTargetSavings'])->name('wallet.target-savings.deposit')->middleware('throttle:payment');
    Route::post('/wallet/target-savings/withdraw', [WalletController::class, 'withdrawTargetSavings'])->name('wallet.target-savings.withdraw')->middleware('throttle:payment');
    Route::post('/wallet/target-savings/goal', [WalletController::class, 'saveTargetSavingsGoal'])->name('wallet.target-savings.goal');

    Route::post('/wallet/safelock/deposit', [WalletController::class, 'depositSafelock'])->name('wallet.safelock.deposit')->middleware('throttle:payment');
    Route::post('/wallet/safelock/withdraw', [WalletController::class, 'withdrawSafelock'])->name('wallet.safelock.withdraw')->middleware('throttle:payment');

    Route::post('/wallet/asset-savings/deposit', [WalletController::class, 'depositAssetSavings'])->name('wallet.asset-savings.deposit')->middleware('throttle:payment');
    Route::post('/wallet/asset-savings/withdraw', [WalletController::class, 'withdrawAssetSavings'])->name('wallet.asset-savings.withdraw')->middleware('throttle:payment');
    Route::post('/wallet/asset-savings/goal', [WalletController::class, 'saveAssetSavingsGoal'])->name('wallet.asset-savings.goal');

    Route::get('/circles', [CircleController::class, 'index'])->name('circles.index');
    Route::get('/my-circles', [CircleController::class, 'myCircles'])->name('circles.my');
    Route::get('/circles/{circle}', [CircleController::class, 'show'])->name('circles.show');
    Route::get('/circles/{circle}/contributions', [CircleController::class, 'contributions'])->name('circles.contributions');
    Route::get('/circles/{circle}/calendar', [CircleController::class, 'calendar'])->name('circles.calendar');
    Route::get('/circles/{circle}/calendar-grid', [CircleController::class, 'visualCalendar'])->name('circles.visual-calendar');
    Route::get('/circles/{circle}/rules', [CircleController::class, 'review'])->name('circles.rules');
    Route::post('/circles/{circle}/join', [CircleController::class, 'join'])->name('circles.join')->middleware('throttle:payment');
    Route::post('/circles/{circle}/pay', [CircleController::class, 'pay'])->name('circles.pay')->middleware('throttle:payment');
    Route::post('/circles/{circle}/leave', [CircleController::class, 'leave'])->name('circles.leave');

    Route::get('/contributions', [ContributionController::class, 'index'])->name('contributions.index');
    Route::get('/contributions/upcoming', [ContributionController::class, 'upcoming'])->name('contributions.upcoming');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::post('/profile/bvn', [BvnVerificationController::class, 'verify'])->name('profile.bvn.verify')->middleware('throttle:5,1');

    Route::get('/profile/2fa', [TwoFactorAuthController::class, 'showSetup'])->name('profile.2fa.setup');
    Route::post('/profile/2fa/confirm', [TwoFactorAuthController::class, 'confirmSetup'])->name('profile.2fa.confirm');
    Route::post('/profile/2fa/disable', [TwoFactorAuthController::class, 'disable'])->name('profile.2fa.disable');
    Route::get('/profile/2fa/recovery-codes', [TwoFactorAuthController::class, 'recoveryCodes'])->name('profile.2fa.recovery-codes');
    Route::post('/profile/2fa/recovery-codes/regenerate', [TwoFactorAuthController::class, 'regenerateRecoveryCodes'])->name('profile.2fa.recovery-codes.regenerate');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread', [NotificationController::class, 'unreadStatus'])->name('notifications.unread');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.markRead');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');
    Route::post('/notifications/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences');

    Route::get('/support/tickets', [HomeController::class, 'myTickets'])->name('support.tickets');
    Route::get('/support/tickets/{ticket}', [HomeController::class, 'showTicket'])->name('support.tickets.show');

    Route::post('/push/subscribe', [\App\Http\Controllers\PushController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [\App\Http\Controllers\PushController::class, 'unsubscribe'])->name('push.unsubscribe');
});

Route::prefix('admin')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/circles', [AdminCircleController::class, 'index'])->name('admin.circles.index');
        Route::get('/circles/create', [AdminCircleController::class, 'create'])->name('admin.circles.create');
        Route::post('/circles', [AdminCircleController::class, 'store'])->name('admin.circles.store');
        Route::get('/circles/{circle}', [AdminCircleController::class, 'show'])->name('admin.circles.show');
        Route::put('/circles/{circle}/pause', [AdminCircleController::class, 'pause'])->name('admin.circles.pause');
        Route::put('/circles/{circle}/resume', [AdminCircleController::class, 'resume'])->name('admin.circles.resume');
        Route::put('/circles/{circle}/activate', [AdminCircleController::class, 'activate'])->name('admin.circles.activate');
        Route::put('/circles/{circle}/replace', [AdminCircleController::class, 'replaceMember'])->name('admin.circles.replace');
        Route::get('/circles/{circle}/edit', [AdminCircleController::class, 'edit'])->name('admin.circles.edit');
        Route::put('/circles/{circle}', [AdminCircleController::class, 'update'])->name('admin.circles.update');
        Route::get('/circles/{circle}/export', [AdminCircleController::class, 'export'])->name('admin.circles.export');
        Route::get('/circles/{circle}/import', [AdminCircleController::class, 'importForm'])->name('admin.circles.import-form');
        Route::post('/circles/{circle}/import', [AdminCircleController::class, 'import'])->name('admin.circles.import');
        Route::post('/circles/{circle}/emergency-payout', [AdminCircleController::class, 'emergencyPayout'])->name('admin.circles.emergency-payout')->middleware('throttle:payment');
        Route::post('/circles/{circle}/payouts/{payout}/paid', [AdminCircleController::class, 'markPayoutPaid'])->name('admin.circles.mark-payout-paid');
        Route::delete('/circles/{circle}', [AdminCircleController::class, 'destroy'])->name('admin.circles.destroy');
        Route::post('/circles/{circle}/add-member', [AdminCircleController::class, 'addMember'])->name('admin.circles.addMember');
        Route::post('/circles/{circle}/remove-member/{member}', [AdminCircleController::class, 'removeMember'])->name('admin.circles.removeMember');
        Route::post('/circles/{circle}/members/{member}/position', [AdminCircleController::class, 'assignPosition'])->name('admin.circles.assignPosition');
        Route::post('/circles/{circle}/pay-member/{member}', [AdminCircleController::class, 'payMember'])->name('admin.circles.payMember')->middleware('throttle:payment');
        Route::post('/circles/{circle}/members/{member}/record-payment', [AdminCircleController::class, 'recordMemberPayment'])->name('admin.circles.recordPayment')->middleware('throttle:payment');
        Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('admin.users.show');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
        Route::get('/users/search/json', [UserController::class, 'searchJson'])->name('admin.users.search');
        Route::post('/users/{user}/fund', [UserController::class, 'fundWallet'])->name('admin.users.fund')->middleware('throttle:payment');
        Route::get('/funding-requests', [FundingRequestController::class, 'index'])->name('admin.funding-requests.index');
        Route::get('/funding-requests/{fundingRequest}', [FundingRequestController::class, 'show'])->name('admin.funding-requests.show');
        Route::post('/funding-requests/{fundingRequest}/approve', [FundingRequestController::class, 'approve'])->name('admin.funding-requests.approve');
        Route::post('/funding-requests/{fundingRequest}/reject', [FundingRequestController::class, 'reject'])->name('admin.funding-requests.reject');
        Route::get('/withdrawal-requests', [WithdrawalRequestController::class, 'index'])->name('admin.withdrawal-requests.index');
        Route::get('/withdrawal-requests/{withdrawalRequest}', [WithdrawalRequestController::class, 'show'])->name('admin.withdrawal-requests.show');
        Route::post('/withdrawal-requests/{withdrawalRequest}/approve', [WithdrawalRequestController::class, 'approve'])->name('admin.withdrawal-requests.approve');
        Route::post('/withdrawal-requests/{withdrawalRequest}/reject', [WithdrawalRequestController::class, 'reject'])->name('admin.withdrawal-requests.reject');
        Route::post('/withdrawal-requests/{withdrawalRequest}/mark-paid', [WithdrawalRequestController::class, 'markPaid'])->name('admin.withdrawal-requests.mark-paid');
        Route::get('/payment-accounts', [PaymentAccountController::class, 'index'])->name('admin.payment-accounts.index');
        Route::post('/payment-accounts', [PaymentAccountController::class, 'store'])->name('admin.payment-accounts.store');
        Route::put('/payment-accounts/{paymentAccount}', [PaymentAccountController::class, 'update'])->name('admin.payment-accounts.update');
        Route::post('/payment-accounts/{paymentAccount}/toggle', [PaymentAccountController::class, 'toggle'])->name('admin.payment-accounts.toggle');
        Route::delete('/payment-accounts/{paymentAccount}', [PaymentAccountController::class, 'destroy'])->name('admin.payment-accounts.destroy');
        Route::get('/activities', [ActivityController::class, 'index'])->name('admin.activities');
        Route::get('/tickets', [SupportTicketController::class, 'index'])->name('admin.tickets');
        Route::get('/tickets/{ticket}', [SupportTicketController::class, 'show'])->name('admin.tickets.show');
        Route::put('/tickets/{ticket}', [SupportTicketController::class, 'update'])->name('admin.tickets.update');
        Route::get('/settings', [SettingController::class, 'index'])->name('admin.settings');
        Route::put('/settings', [SettingController::class, 'update'])->name('admin.settings.update');
        Route::post('/settings/test', [SettingController::class, 'test'])->name('admin.settings.test');
        Route::post('/settings/test-email', [SettingController::class, 'sendTestEmail'])->name('admin.settings.testEmail');
        Route::get('/content', [ContentController::class, 'index'])->name('admin.content.index');
        Route::put('/content', [ContentController::class, 'update'])->name('admin.content.update');
    });

Route::get('/2fa-challenge', [TwoFactorAuthController::class, 'showChallenge'])->name('2fa.challenge')->middleware('guest');
Route::post('/2fa-challenge', [TwoFactorAuthController::class, 'verifyChallenge'])->name('2fa.verify')->middleware(['guest', 'throttle:login']);

require __DIR__.'/auth.php';
