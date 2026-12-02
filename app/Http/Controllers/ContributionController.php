<?php

namespace App\Http\Controllers;

use App\Services\LedgerService;
use Illuminate\Http\Request;

class ContributionController extends Controller
{
    public function index(Request $request)
    {
        $ledgerService = new LedgerService();
        $contributions = $ledgerService->getUserContributions($request->user());
        $payouts = $ledgerService->getUserPayouts($request->user());

        return view('pages.contributions', compact('contributions', 'payouts'));
    }

    public function upcoming(Request $request)
    {
        $user = $request->user();
        $circles = $user->circles()->where('circles.status', 'active')->get();

        $upcoming = [];
        foreach ($circles as $circle) {
            $payoutOrder = $circle->pivot->payout_order ?? null;
            $upcoming[] = [
                'circle' => $circle,
                'next_deduction' => $circle->current_cycle + 1,
                'payout_order' => $payoutOrder,
                'is_my_payout' => $payoutOrder == $circle->current_cycle + 1,
            ];
        }

        return view('pages.upcoming', compact('upcoming'));
    }
}
