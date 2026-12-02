<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BankAccountController;
use App\Http\Controllers\Api\V1\CircleController;
use App\Http\Controllers\Api\V1\ContributionController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\MetaController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PushController;
use App\Http\Controllers\Api\V1\SavingsController;
use App\Http\Controllers\Api\V1\SupportController;
use App\Http\Controllers\Api\V1\TwoFactorController;
use App\Http\Controllers\Api\V1\WalletController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', [MetaController::class, 'health']);
    Route::get('/config', [MetaController::class, 'config']);

    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
        Route::post('/2fa/verify', [AuthController::class, 'verifyTwoFactor'])
            ->middleware(['auth:sanctum', 'throttle:login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password');
    });

    Route::middleware(['auth:sanctum', 'ability:member', 'throttle:api'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);

        Route::put('/profile', [ProfileController::class, 'update']);
        Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->middleware('throttle:payment');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
        Route::post('/profile/bvn', [ProfileController::class, 'verifyBvn'])->middleware('throttle:password');

        Route::get('/profile/2fa', [TwoFactorController::class, 'setup']);
        Route::post('/profile/2fa/confirm', [TwoFactorController::class, 'confirm']);
        Route::post('/profile/2fa/disable', [TwoFactorController::class, 'disable']);
        Route::get('/profile/2fa/recovery-codes', [TwoFactorController::class, 'recoveryCodes']);

        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::get('/wallet', [WalletController::class, 'index']);
        Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
        Route::get('/wallet/fund', [WalletController::class, 'fund']);
        Route::post('/wallet/fund', [WalletController::class, 'submitFunding'])->middleware('throttle:payment');
        Route::get('/wallet/withdrawals', [WalletController::class, 'withdrawals']);
        Route::post('/wallet/withdraw', [WalletController::class, 'submitWithdrawal'])->middleware('throttle:payment');

        Route::get('/wallet/bank-accounts', [BankAccountController::class, 'index']);
        Route::post('/wallet/bank-accounts', [BankAccountController::class, 'store']);
        Route::delete('/wallet/bank-accounts/{bankAccount}', [BankAccountController::class, 'destroy']);
        Route::post('/wallet/bank-accounts/{bankAccount}/default', [BankAccountController::class, 'setDefault']);

        Route::post('/wallet/target-savings/deposit', [SavingsController::class, 'depositTargetSavings'])->middleware('throttle:payment');
        Route::post('/wallet/target-savings/withdraw', [SavingsController::class, 'withdrawTargetSavings'])->middleware('throttle:payment');
        Route::post('/wallet/target-savings/goal', [SavingsController::class, 'saveTargetSavingsGoal']);
        Route::post('/wallet/safelock/deposit', [SavingsController::class, 'depositSafelock'])->middleware('throttle:payment');
        Route::post('/wallet/safelock/withdraw', [SavingsController::class, 'withdrawSafelock'])->middleware('throttle:payment');
        Route::post('/wallet/asset-savings/deposit', [SavingsController::class, 'depositAssetSavings'])->middleware('throttle:payment');
        Route::post('/wallet/asset-savings/withdraw', [SavingsController::class, 'withdrawAssetSavings'])->middleware('throttle:payment');
        Route::post('/wallet/asset-savings/goal', [SavingsController::class, 'saveAssetSavingsGoal']);

        Route::get('/circles', [CircleController::class, 'index']);
        Route::get('/circles/mine', [CircleController::class, 'mine']);
        Route::get('/circles/{circle}', [CircleController::class, 'show']);
        Route::get('/circles/{circle}/rules', [CircleController::class, 'rules']);
        Route::get('/circles/{circle}/calendar', [CircleController::class, 'calendar']);
        Route::get('/circles/{circle}/contributions', [CircleController::class, 'contributions']);
        Route::post('/circles/{circle}/join', [CircleController::class, 'join'])->middleware('throttle:payment');
        Route::post('/circles/{circle}/pay', [CircleController::class, 'pay'])->middleware('throttle:payment');
        Route::post('/circles/{circle}/leave', [CircleController::class, 'leave']);

        Route::get('/contributions', [ContributionController::class, 'index']);
        Route::get('/contributions/upcoming', [ContributionController::class, 'upcoming']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread', [NotificationController::class, 'unread']);
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::put('/notifications/preferences', [NotificationController::class, 'updatePreferences']);

        Route::get('/support/faqs', [SupportController::class, 'faqs']);
        Route::get('/support/tickets', [SupportController::class, 'index']);
        Route::post('/support/tickets', [SupportController::class, 'store']);
        Route::get('/support/tickets/{ticket}', [SupportController::class, 'show']);

        Route::post('/push/subscribe', [PushController::class, 'subscribe']);
        Route::post('/push/unsubscribe', [PushController::class, 'unsubscribe']);
    });
});
