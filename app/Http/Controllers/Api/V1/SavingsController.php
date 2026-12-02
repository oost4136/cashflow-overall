<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\WalletResource;
use App\Services\SavingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavingsController extends Controller
{
    public function depositTargetSavings(Request $request): JsonResponse
    {
        $validated = $request->validate(['amount' => 'required|numeric|min:100']);

        $result = app(SavingsService::class)->deposit(
            $request->user(), SavingsService::TARGET, (float) $validated['amount']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->error($this->message($result, SavingsService::TARGET), $this->status($result));
        }

        return response()->json([
            'message' => 'Transferred ₦'.number_format((float) $validated['amount'], 2).' to Target Savings.',
            'wallet' => new WalletResource($result['wallet']),
        ]);
    }

    public function withdrawTargetSavings(Request $request): JsonResponse
    {
        $validated = $request->validate(['amount' => 'required|numeric|min:100']);

        $result = app(SavingsService::class)->withdraw(
            $request->user(), SavingsService::TARGET, (float) $validated['amount']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->error($this->message($result, SavingsService::TARGET), $this->status($result));
        }

        return response()->json([
            'message' => 'Withdrew ₦'.number_format((float) $validated['amount'], 2).' from Target Savings.',
            'wallet' => new WalletResource($result['wallet']),
        ]);
    }

    public function saveTargetSavingsGoal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'goal_name' => 'nullable|string|max:100',
            'goal_amount' => 'required|numeric|min:1',
        ]);
        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return $this->error('No wallet found. Please contact support.', 404);
        }

        $wallet->update([
            'target_savings_goal_name' => $validated['goal_name'] ?: null,
            'target_savings_goal' => $validated['goal_amount'],
        ]);

        return response()->json([
            'message' => 'Target savings goal saved. Keep saving to reach it!',
            'wallet' => new WalletResource($wallet->fresh()),
        ]);
    }

    public function depositSafelock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100',
            'lock_period' => 'required|integer|min:30',
        ]);

        $result = app(SavingsService::class)->deposit(
            $request->user(), SavingsService::SAFELOCK, (float) $validated['amount'], (int) $validated['lock_period']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->error($this->message($result, SavingsService::SAFELOCK), $this->status($result));
        }

        return response()->json([
            'message' => 'Locked ₦'.number_format((float) $validated['amount'], 2).' in SafeLock for '.$validated['lock_period'].' days.',
            'wallet' => new WalletResource($result['wallet']),
        ]);
    }

    public function withdrawSafelock(Request $request): JsonResponse
    {
        $validated = $request->validate(['amount' => 'required|numeric|min:100']);

        $result = app(SavingsService::class)->withdraw(
            $request->user(), SavingsService::SAFELOCK, (float) $validated['amount']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->error($this->message($result, SavingsService::SAFELOCK), $this->status($result));
        }

        return response()->json([
            'message' => 'Withdrew ₦'.number_format((float) $validated['amount'], 2).' from SafeLock.',
            'wallet' => new WalletResource($result['wallet']),
        ]);
    }

    public function depositAssetSavings(Request $request): JsonResponse
    {
        $validated = $request->validate(['amount' => 'required|numeric|min:100']);

        $result = app(SavingsService::class)->deposit(
            $request->user(), SavingsService::ASSET, (float) $validated['amount']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->error($this->message($result, SavingsService::ASSET), $this->status($result));
        }

        return response()->json([
            'message' => 'Transferred ₦'.number_format((float) $validated['amount'], 2).' to Asset Savings.',
            'wallet' => new WalletResource($result['wallet']),
        ]);
    }

    public function withdrawAssetSavings(Request $request): JsonResponse
    {
        $validated = $request->validate(['amount' => 'required|numeric|min:100']);

        $result = app(SavingsService::class)->withdraw(
            $request->user(), SavingsService::ASSET, (float) $validated['amount']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->error($this->message($result, SavingsService::ASSET), $this->status($result));
        }

        return response()->json([
            'message' => 'Withdrew ₦'.number_format((float) $validated['amount'], 2).' from Asset Savings.',
            'wallet' => new WalletResource($result['wallet']),
        ]);
    }

    public function saveAssetSavingsGoal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'goal_name' => 'nullable|string|max:100',
            'goal_amount' => 'required|numeric|min:1',
        ]);
        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return $this->error('No wallet found. Please contact support.', 404);
        }

        $wallet->update([
            'asset_savings_goal_name' => $validated['goal_name'] ?: null,
            'asset_savings_goal' => $validated['goal_amount'],
        ]);

        return response()->json([
            'message' => 'Asset savings goal saved. Keep saving to reach it!',
            'wallet' => new WalletResource($wallet->fresh()),
        ]);
    }

    private function status(array $result): int
    {
        return $result['status'] === SavingsService::NO_WALLET ? 404 : 422;
    }

    private function message(array $result, string $bucket): string
    {
        switch ($result['status']) {
            case SavingsService::NO_WALLET:
                return 'No wallet found. Please contact support.';
            case SavingsService::INSUFFICIENT_AVAILABLE:
                return 'Insufficient available balance.';
            case SavingsService::INSUFFICIENT_BUCKET:
                return match ($bucket) {
                    SavingsService::TARGET => 'Insufficient Target Savings balance.',
                    SavingsService::SAFELOCK => 'Insufficient SafeLock balance.',
                    SavingsService::ASSET => 'Insufficient Asset Savings balance.',
                };
            case SavingsService::STILL_LOCKED:
                return 'Funds are still locked until '.$result['detail'].'.';
            default:
                return 'Unable to complete the transfer.';
        }
    }

    private function error(string $message, int $status = 422): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }
}
