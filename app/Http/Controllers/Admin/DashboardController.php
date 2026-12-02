<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Circle;
use App\Models\FundingRequest;
use App\Models\Ledger;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // ── Determine DB driver for date formatting ──
        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        // ── Zone 1: Core KPI Stats ──
        $stats = [
            'total_users'          => User::count(),
            'total_circles'        => Circle::count(),
            'active_circles'       => Circle::where('status', 'active')->count(),
            'pending_circles'      => Circle::where('status', 'pending')->count(),
            'paused_circles'       => Circle::where('status', 'paused')->count(),
            'completed_circles'    => Circle::where('status', 'completed')->count(),
            'expired_circles'      => Circle::where('status', 'expired')->count(),
            'pending_funding'      => FundingRequest::where('status', FundingRequest::STATUS_PENDING)->count(),
            'pending_withdrawals'  => WithdrawalRequest::where('status', WithdrawalRequest::STATUS_PENDING)->count(),
            'approved_withdrawals' => WithdrawalRequest::where('status', WithdrawalRequest::STATUS_APPROVED)->count(),
        ];

        // ── Zone 1: Financial KPIs ──
        $totalContributions = Ledger::where('type', 'contribution')->sum('amount');
        $totalPayouts       = Ledger::where('type', 'payout')->sum('amount');
        $totalPenalties     = Ledger::where('type', 'penalty')->sum('amount');
        $totalCommissions   = Ledger::where('type', 'commission')->sum('amount');

        // Total platform savings = all wallet locked + available balances combined
        $totalSaved = Wallet::sum(DB::raw('available_balance + locked_balance'));

        // ── Zone 2: Revenue Overview — monthly Contributions, Payouts, Penalties ──
        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $months->push(now()->subMonths($i)->format('Y-m'));
        }

        $ledgerByMonth = Ledger::select(
                DB::raw("{$monthExpr} as month"),
                'type',
                DB::raw('SUM(amount) as total')
            )
            ->whereIn('type', ['contribution', 'payout', 'penalty', 'commission'])
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->groupBy('month', 'type')
            ->orderBy('month')
            ->get()
            ->groupBy('month');

        $revenueLabels       = $months->toArray();
        $revenueContribs     = [];
        $revenuePayouts      = [];
        $revenuePenalties    = [];
        $revenueCommissions  = [];

        foreach ($months as $m) {
            $bucket = $ledgerByMonth->get($m, collect());
            $revenueContribs[]    = (float) ($bucket->firstWhere('type', 'contribution')?->total ?? 0);
            $revenuePayouts[]     = (float) ($bucket->firstWhere('type', 'payout')?->total ?? 0);
            $revenuePenalties[]   = (float) ($bucket->firstWhere('type', 'penalty')?->total ?? 0);
            $revenueCommissions[] = (float) ($bucket->firstWhere('type', 'commission')?->total ?? 0);
        }

        // ── Zone 2: Circle Health Donut ──
        $circlesByStatus = Circle::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // ── Zone 3: Member Growth — new users per month ──
        $usersByMonth = User::select(DB::raw("{$monthExpr} as month"), DB::raw('count(*) as count'))
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        // Ensure all 6 months present (fill gaps with 0)
        $userGrowthData = [];
        foreach ($months as $m) {
            $userGrowthData[] = $usersByMonth[$m] ?? 0;
        }

        // ── Zone 3: New Circles by Month ──
        $circlesByMonth = Circle::select(DB::raw("{$monthExpr} as month"), DB::raw('count(*) as count'))
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        $circleGrowthData = [];
        foreach ($months as $m) {
            $circleGrowthData[] = $circlesByMonth[$m] ?? 0;
        }

        // ── Zone 4: Top 5 Most Active Circles by Contribution Volume ──
        $topCircles = Ledger::select('circle_id', DB::raw('SUM(amount) as total_contributed'))
            ->where('type', 'contribution')
            ->groupBy('circle_id')
            ->orderByDesc('total_contributed')
            ->limit(5)
            ->with('circle:id,name')
            ->get()
            ->filter(fn($r) => $r->circle !== null)
            ->values();

        $topCircleLabels = $topCircles->pluck('circle.name')->toArray();
        $topCircleData   = $topCircles->map(fn($r) => (float) $r->total_contributed)->toArray();

        // ── Zone 4: Payment Method Split ──
        $methodSplit = Ledger::select('method', DB::raw('count(*) as count'))
            ->where('type', 'contribution')
            ->whereNotNull('method')
            ->groupBy('method')
            ->pluck('count', 'method')
            ->toArray();

        // ── Zone 5: Recent Circles ──
        $recentCircles = Circle::with('creator')->latest()->take(10)->get();

        // ── Circle frequency distribution (for reference) ──
        $circlesByFrequency = Circle::select('cycle_frequency', DB::raw('count(*) as count'))
            ->groupBy('cycle_frequency')
            ->pluck('count', 'cycle_frequency')
            ->toArray();

        return view('admin.dashboard', compact(
            'stats',
            'totalContributions', 'totalPayouts', 'totalPenalties', 'totalCommissions', 'totalSaved',
            'revenueLabels', 'revenueContribs', 'revenuePayouts', 'revenuePenalties', 'revenueCommissions',
            'circlesByStatus',
            'userGrowthData', 'circleGrowthData',
            'topCircleLabels', 'topCircleData',
            'methodSplit',
            'recentCircles', 'circlesByFrequency',
            // Legacy aliases so any other views using these still work
            'usersByMonth',
        ));
    }
}
