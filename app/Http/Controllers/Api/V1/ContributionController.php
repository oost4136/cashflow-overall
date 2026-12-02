<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CircleResource;
use App\Http\Resources\LedgerResource;
use App\Services\LedgerService;
use Illuminate\Http\Request;

class ContributionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $ledgerService = app(LedgerService::class);

        $contributions = $ledgerService->getUserContributions($user);
        $payouts = $ledgerService->getUserPayouts($user);

        return response()->json([
            'summary' => [
                'total_contributed' => (float) $contributions->sum('amount'),
                'total_paid_out' => (float) $payouts->sum('amount'),
                'contributions_count' => $contributions->count(),
                'payouts_count' => $payouts->count(),
            ],
            'contributions' => LedgerResource::collection($contributions),
            'payouts' => LedgerResource::collection($payouts),
        ]);
    }

    public function upcoming(Request $request)
    {
        $user = $request->user();
        $circles = $user->circles()->where('circles.status', 'active')->get();

        $upcoming = $circles->map(function ($circle) {
            $payoutOrder = $circle->pivot->payout_order ?? null;

            return [
                'circle' => new CircleResource($circle),
                'next_deduction_cycle' => (int) $circle->current_cycle + 1,
                'payout_order' => $payoutOrder,
                'is_my_payout' => $payoutOrder == $circle->current_cycle + 1,
                'contribution_amount' => (float) $circle->contribution_amount * (int) ($circle->pivot->slots_count ?? 1),
                'next_cycle_due_at' => $circle->next_cycle_due_at?->toIso8601String(),
            ];
        })->values();

        return response()->json(['upcoming' => $upcoming]);
    }
}
