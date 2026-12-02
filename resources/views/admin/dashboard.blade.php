@extends('layouts.app')

@section('title', 'Analytics Dashboard — CashFlow Circle Admin')

@push('styles')
<style>
/* ── Analytics Dashboard Styles ── */
.analytics-page { padding-bottom: 2rem; }

/* Page Header */
.analytics-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 1.75rem;
}
.analytics-header h4 {
    font-size: 1.35rem;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.analytics-header h4 .icon-badge {
    width: 36px; height: 36px;
    background: linear-gradient(135deg, var(--primary), #7c3aed);
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 0.95rem;
}
.last-updated {
    font-size: 0.78rem;
    color: var(--text-muted);
    display: flex; align-items: center; gap: 0.35rem;
}
.last-updated .dot {
    width: 7px; height: 7px; border-radius: 50%;
    background: #22c55e;
    animation: pulse-dot 2s ease-in-out infinite;
}
@keyframes pulse-dot {
    0%,100% { opacity:1; transform:scale(1); }
    50%      { opacity:0.5; transform:scale(1.3); }
}

/* ── Zone 1: KPI Cards ── */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
}
@media (max-width: 1199px) { .kpi-grid { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 767px)  { .kpi-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 480px)  { .kpi-grid { grid-template-columns: 1fr; } }

.kpi-card {
    background: #fff;
    border-radius: var(--radius-lg);
    padding: 1.25rem 1.25rem 1rem;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--border);
    position: relative;
    overflow: hidden;
    transition: transform var(--transition-base), box-shadow var(--transition-base);
}
.kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-md);
}
.kpi-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    border-radius: var(--radius-lg) var(--radius-lg) 0 0;
}
.kpi-card.k-blue::before   { background: linear-gradient(90deg, #2563eb, #7c3aed); }
.kpi-card.k-green::before  { background: linear-gradient(90deg, #22c55e, #16a34a); }
.kpi-card.k-teal::before   { background: linear-gradient(90deg, #0ea5e9, #06b6d4); }
.kpi-card.k-gold::before   { background: linear-gradient(90deg, #f59e0b, #d97706); }
.kpi-card.k-purple::before { background: linear-gradient(90deg, #8b5cf6, #7c3aed); }

.kpi-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 0.75rem;
}
.kpi-icon {
    width: 42px; height: 42px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem;
}
.k-blue   .kpi-icon { background: #eff6ff; color: #2563eb; }
.k-green  .kpi-icon { background: #f0fdf4; color: #16a34a; }
.k-teal   .kpi-icon { background: #f0f9ff; color: #0284c7; }
.k-gold   .kpi-icon { background: #fffbeb; color: #d97706; }
.k-purple .kpi-icon { background: #f5f3ff; color: #7c3aed; }

.kpi-trend {
    font-size: 0.72rem;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 20px;
}
.kpi-trend.up   { background: #f0fdf4; color: #16a34a; }
.kpi-trend.down { background: #fef2f2; color: #dc2626; }
.kpi-trend.flat { background: #f8fafc; color: #64748b; }

.kpi-value {
    font-size: 1.75rem;
    font-weight: 800;
    color: var(--text-primary);
    line-height: 1;
    margin-bottom: 0.3rem;
    font-variant-numeric: tabular-nums;
}
.kpi-label {
    font-size: 0.78rem;
    color: var(--text-muted);
    font-weight: 500;
}

/* ── Chart Cards ── */
.chart-card {
    background: #fff;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--border);
    overflow: hidden;
    height: 100%;
}
.chart-card-header {
    padding: 1rem 1.25rem 0.75rem;
    border-bottom: 1px solid var(--border-light);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.chart-card-header h5 {
    font-size: 0.9rem;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0;
    display: flex; align-items: center; gap: 0.4rem;
}
.chart-card-header h5 .chart-icon {
    font-size: 0.85rem;
    color: var(--text-muted);
}
.chart-badge {
    font-size: 0.7rem;
    padding: 3px 10px;
    border-radius: 20px;
    font-weight: 600;
    background: var(--primary-light, #eff6ff);
    color: var(--primary);
}
.chart-card-body {
    padding: 1rem 1.25rem 1.25rem;
    position: relative;
}
.chart-card-body canvas {
    max-height: 240px;
}

/* ── Zone 4: Top Circles List (horizontal bars done with CSS) ── */
.top-circle-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.6rem 0;
    border-bottom: 1px solid var(--border-light);
}
.top-circle-row:last-child { border-bottom: none; }
.tc-rank {
    width: 26px; height: 26px;
    border-radius: 8px;
    background: var(--bg-body);
    color: var(--text-muted);
    font-size: 0.75rem;
    font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.tc-rank.gold   { background: #fffbeb; color: #d97706; }
.tc-rank.silver { background: #f8fafc; color: #64748b; }
.tc-rank.bronze { background: #fff7ed; color: #c2410c; }
.tc-name {
    flex: 1;
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--text-primary);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.tc-amount {
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--accent);
    white-space: nowrap;
}
.tc-bar-wrap {
    width: 100%;
    height: 4px;
    background: var(--border-light);
    border-radius: 2px;
    margin-top: 3px;
}
.tc-bar {
    height: 4px;
    border-radius: 2px;
    background: linear-gradient(90deg, #22c55e, #0ea5e9);
    transition: width 1s ease-out;
}

/* ── Method Split Legend ── */
.method-legend {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    padding: 0.5rem 0;
}
.ml-row {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    font-size: 0.82rem;
}
.ml-dot {
    width: 10px; height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}
.ml-label { flex: 1; color: var(--text-secondary); font-weight: 500; }
.ml-pct   { font-weight: 700; color: var(--text-primary); }

/* ── Section Divider Label ── */
.section-label {
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--text-muted);
    margin: 1.5rem 0 0.75rem;
    display: flex; align-items: center; gap: 0.5rem;
}
.section-label::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
}

/* ── Alert Badges Row ── */
.alert-strip {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 1.25rem;
}
.alert-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.4rem 0.85rem;
    border-radius: 20px;
    font-size: 0.78rem;
    font-weight: 600;
    text-decoration: none;
    transition: all var(--transition-fast);
}
.alert-chip:hover { transform: translateY(-1px); }
.alert-chip.orange { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
.alert-chip.blue   { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.alert-chip.green  { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
.alert-chip.gray   { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }

/* ── Quick action sidebar ── */
.quick-action-btn {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.65rem 1rem;
    border-radius: var(--radius-sm);
    text-decoration: none;
    font-size: 0.83rem;
    font-weight: 500;
    color: var(--text-secondary);
    transition: all var(--transition-fast);
    border: 1px solid transparent;
    margin-bottom: 0.4rem;
    width: 100%;
}
.quick-action-btn:hover {
    background: var(--bg-body);
    color: var(--primary);
    border-color: var(--border);
}
.quick-action-btn i { width: 18px; text-align: center; color: var(--text-muted); }
.quick-action-btn:hover i { color: var(--primary); }

/* ── Counter animation ── */
.kpi-value[data-count] { transition: none; }
</style>
@endpush

@section('content')
<div class="analytics-page">

{{-- ── Page Header ── --}}
<div class="analytics-header">
    <h4>
        <div class="icon-badge"><i class="fas fa-chart-line"></i></div>
        Analytics Dashboard
    </h4>
    <div class="last-updated">
        <span class="dot"></span>
        Live data · {{ now()->format('D, d M Y · H:i') }}
        <a href="{{ route('admin.dashboard') }}" class="ms-2 text-muted" title="Refresh">
            <i class="fas fa-sync-alt fa-xs"></i>
        </a>
    </div>
</div>

{{-- ── Alert Strip: Action Items ── --}}
@if($stats['pending_funding'] > 0 || $stats['pending_withdrawals'] > 0 || $stats['approved_withdrawals'] > 0)
<div class="alert-strip">
    @if($stats['pending_funding'] > 0)
    <a href="{{ route('admin.funding-requests.index') }}" class="alert-chip orange">
        <i class="fas fa-hourglass-half fa-xs"></i>
        {{ $stats['pending_funding'] }} pending funding {{ Str::plural('request', $stats['pending_funding']) }}
    </a>
    @endif
    @if($stats['pending_withdrawals'] > 0)
    <a href="{{ route('admin.withdrawal-requests.index') }}" class="alert-chip orange">
        <i class="fas fa-money-bill-transfer fa-xs"></i>
        {{ $stats['pending_withdrawals'] }} pending withdrawal{{ $stats['pending_withdrawals'] != 1 ? 's' : '' }}
    </a>
    @endif
    @if($stats['approved_withdrawals'] > 0)
    <a href="{{ route('admin.withdrawal-requests.index', ['status' => 'approved']) }}" class="alert-chip blue">
        <i class="fas fa-clock fa-xs"></i>
        {{ $stats['approved_withdrawals'] }} awaiting transfer
    </a>
    @endif
</div>
@endif

{{-- ── Zone 1: KPI Strip ── --}}
<div class="section-label">Platform Overview</div>
<div class="kpi-grid">
    <div class="kpi-card k-blue">
        <div class="kpi-top">
            <div class="kpi-icon"><i class="fas fa-users"></i></div>
            <span class="kpi-trend up"><i class="fas fa-arrow-up fa-xs"></i> Members</span>
        </div>
        <div class="kpi-value" data-count="{{ $stats['total_users'] }}">0</div>
        <div class="kpi-label">Total Users</div>
    </div>

    <div class="kpi-card k-green">
        <div class="kpi-top">
            <div class="kpi-icon"><i class="fas fa-circle-nodes"></i></div>
            <span class="kpi-trend up"><i class="fas fa-arrow-up fa-xs"></i> Running</span>
        </div>
        <div class="kpi-value" data-count="{{ $stats['active_circles'] }}">0</div>
        <div class="kpi-label">Active Circles</div>
    </div>

    <div class="kpi-card k-teal">
        <div class="kpi-top">
            <div class="kpi-icon"><i class="fas fa-piggy-bank"></i></div>
            <span class="kpi-trend flat">Platform</span>
        </div>
        <div class="kpi-value" id="kpi-saved">₦0</div>
        <div class="kpi-label">Total Saved (Wallets)</div>
    </div>

    <div class="kpi-card k-gold">
        <div class="kpi-top">
            <div class="kpi-icon"><i class="fas fa-hand-holding-dollar"></i></div>
            <span class="kpi-trend up"><i class="fas fa-arrow-up fa-xs"></i> All time</span>
        </div>
        <div class="kpi-value" id="kpi-payouts">₦0</div>
        <div class="kpi-label">Total Paid Out</div>
    </div>

    <div class="kpi-card k-purple">
        <div class="kpi-top">
            <div class="kpi-icon"><i class="fas fa-coins"></i></div>
            <span class="kpi-trend up"><i class="fas fa-arrow-up fa-xs"></i> Earned</span>
        </div>
        <div class="kpi-value" id="kpi-fees">₦0</div>
        <div class="kpi-label">Platform Fees (Commission)</div>
    </div>
</div>

{{-- ── Zone 2: Financial Charts ── --}}
<div class="section-label">Financial Activity</div>
<div class="row g-3 mb-3">
    <div class="col-xl-8 col-lg-7">
        <div class="chart-card">
            <div class="chart-card-header">
                <h5><i class="fas fa-chart-line chart-icon"></i> Revenue Overview — Last 6 Months</h5>
                <span class="chart-badge">Monthly ₦</span>
            </div>
            <div class="chart-card-body">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-lg-5">
        <div class="chart-card">
            <div class="chart-card-header">
                <h5><i class="fas fa-circle-half-stroke chart-icon"></i> Circle Health</h5>
                <span class="chart-badge">{{ $stats['total_circles'] }} total</span>
            </div>
            <div class="chart-card-body">
                <canvas id="healthChart" style="max-height:200px;"></canvas>
                <div class="method-legend mt-3">
                    @php
                        $healthColors = ['active'=>'#22c55e','pending'=>'#3b82f6','paused'=>'#f59e0b','completed'=>'#8b5cf6','expired'=>'#ef4444'];
                        $healthLabels = ['active'=>'Active','pending'=>'Pending','paused'=>'Paused','completed'=>'Completed','expired'=>'Expired'];
                        $total = max(array_sum($circlesByStatus), 1);
                    @endphp
                    @foreach($healthLabels as $key => $label)
                    @if(($circlesByStatus[$key] ?? 0) > 0)
                    <div class="ml-row">
                        <div class="ml-dot" style="background:{{ $healthColors[$key] }};"></div>
                        <span class="ml-label">{{ $label }}</span>
                        <span class="ml-pct">{{ round(($circlesByStatus[$key] ?? 0) / $total * 100) }}%</span>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Zone 3: Growth Charts ── --}}
<div class="section-label">Growth Trends</div>
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="chart-card">
            <div class="chart-card-header">
                <h5><i class="fas fa-user-plus chart-icon"></i> Member Growth</h5>
                <span class="chart-badge">6 months</span>
            </div>
            <div class="chart-card-body">
                <canvas id="membersChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="chart-card">
            <div class="chart-card-header">
                <h5><i class="fas fa-plus-circle chart-icon"></i> New Circles Created</h5>
                <span class="chart-badge">6 months</span>
            </div>
            <div class="chart-card-body">
                <canvas id="circlesGrowthChart"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- ── Zone 4: Top Circles + Payment Methods ── --}}
<div class="section-label">Activity Breakdown</div>
<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="chart-card h-100">
            <div class="chart-card-header">
                <h5><i class="fas fa-trophy chart-icon"></i> Top 5 Circles by Volume</h5>
                <span class="chart-badge">Contributions</span>
            </div>
            <div class="chart-card-body">
                @if($topCircleData)
                @php $maxVal = max($topCircleData) ?: 1; @endphp
                @foreach($topCircleLabels as $idx => $name)
                <div class="top-circle-row">
                    <div class="tc-rank {{ $idx === 0 ? 'gold' : ($idx === 1 ? 'silver' : ($idx === 2 ? 'bronze' : '')) }}">
                        {{ $idx + 1 }}
                    </div>
                    <div style="flex:1; min-width:0;">
                        <div class="d-flex justify-content-between">
                            <span class="tc-name">{{ $name }}</span>
                            <span class="tc-amount">₦{{ number_format($topCircleData[$idx] / 1000, 1) }}k</span>
                        </div>
                        <div class="tc-bar-wrap">
                            <div class="tc-bar" style="width: {{ round($topCircleData[$idx] / $maxVal * 100) }}%;"></div>
                        </div>
                    </div>
                </div>
                @endforeach
                @else
                <p class="text-muted text-center py-4" style="font-size:0.85rem;">No contribution data yet.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="chart-card h-100">
            <div class="chart-card-header">
                <h5><i class="fas fa-credit-card chart-icon"></i> Payment Method Split</h5>
                <span class="chart-badge">Contributions</span>
            </div>
            <div class="chart-card-body">
                <canvas id="methodChart" style="max-height:180px;"></canvas>
                @php
                    $methodColors = ['wallet'=>'#2563eb','auto'=>'#22c55e','offline'=>'#f59e0b','admin'=>'#8b5cf6'];
                    $methodNames  = ['wallet'=>'Wallet','auto'=>'Auto-Debit','offline'=>'Bank Transfer','admin'=>'Admin'];
                    $methodTotal  = max(array_sum($methodSplit), 1);
                @endphp
                <div class="method-legend mt-3">
                    @foreach($methodNames as $key => $label)
                    @if(($methodSplit[$key] ?? 0) > 0)
                    <div class="ml-row">
                        <div class="ml-dot" style="background:{{ $methodColors[$key] }};"></div>
                        <span class="ml-label">{{ $label }}</span>
                        <span class="ml-pct">{{ round(($methodSplit[$key] ?? 0) / $methodTotal * 100) }}%</span>
                    </div>
                    @endif
                    @endforeach
                    @if(empty(array_filter($methodSplit)))
                    <p class="text-muted" style="font-size:0.82rem;">No data yet.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="chart-card h-100">
            <div class="chart-card-header">
                <h5><i class="fas fa-bolt chart-icon"></i> Quick Actions</h5>
            </div>
            <div class="chart-card-body" style="padding-top:0.75rem;">
                <a href="{{ route('admin.circles.create') }}" class="quick-action-btn">
                    <i class="fas fa-plus-circle"></i> Create Circle
                </a>
                <a href="{{ route('admin.circles.index') }}" class="quick-action-btn">
                    <i class="fas fa-circle-nodes"></i> All Circles
                </a>
                <a href="{{ route('admin.users.index') }}" class="quick-action-btn">
                    <i class="fas fa-users"></i> Manage Users
                </a>
                <a href="{{ route('admin.funding-requests.index') }}" class="quick-action-btn">
                    <i class="fas fa-hourglass-half"></i> Funding Requests
                </a>
                <a href="{{ route('admin.withdrawal-requests.index') }}" class="quick-action-btn">
                    <i class="fas fa-money-bill-transfer"></i> Withdrawals
                </a>
                <a href="{{ route('admin.tickets') }}" class="quick-action-btn">
                    <i class="fas fa-headset"></i> Support Tickets
                </a>
                <a href="{{ route('admin.settings') }}" class="quick-action-btn">
                    <i class="fas fa-gear"></i> Settings
                </a>
                <a href="{{ route('admin.activities') }}" class="quick-action-btn">
                    <i class="fas fa-history"></i> Activity Log
                </a>
            </div>
        </div>
    </div>
</div>

{{-- ── Zone 5: Recent Circles Table ── --}}
<div class="section-label">Recent Circles</div>
<div class="chart-card mb-3">
    <div class="chart-card-header">
        <h5><i class="fas fa-table chart-icon"></i> Latest Circles</h5>
        <a href="{{ route('admin.circles.create') }}" class="btn btn-sm btn-primary" style="border-radius:8px;font-size:0.78rem;padding:4px 12px;">
            <i class="fas fa-plus fa-xs"></i> New
        </a>
    </div>
    <div class="chart-card-body" style="padding:0;">
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:0.83rem;">
                <thead style="background:var(--bg-body);border-bottom:1px solid var(--border);">
                    <tr>
                        <th style="padding:0.6rem 1.25rem;font-weight:600;color:var(--text-secondary);">Name</th>
                        <th style="padding:0.6rem 0.75rem;font-weight:600;color:var(--text-secondary);">Drop Amount</th>
                        <th style="padding:0.6rem 0.75rem;font-weight:600;color:var(--text-secondary);">Hands</th>
                        <th style="padding:0.6rem 0.75rem;font-weight:600;color:var(--text-secondary);">Frequency</th>
                        <th style="padding:0.6rem 0.75rem;font-weight:600;color:var(--text-secondary);">Status</th>
                        <th style="padding:0.6rem 0.75rem;font-weight:600;color:var(--text-secondary);">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentCircles as $circle)
                    <tr>
                        <td style="padding:0.65rem 1.25rem;vertical-align:middle;">
                            <a href="{{ route('admin.circles.show', $circle) }}" style="font-weight:600;color:var(--text-primary);text-decoration:none;">
                                {{ $circle->name }}
                            </a>
                            <div style="font-size:0.72rem;color:var(--text-muted);">by {{ $circle->creator?->name ?? 'N/A' }}</div>
                        </td>
                        <td style="padding:0.65rem 0.75rem;vertical-align:middle;font-weight:600;">₦{{ number_format($circle->contribution_amount, 0) }}</td>
                        <td style="padding:0.65rem 0.75rem;vertical-align:middle;">{{ $circle->getSlotsUsed() }}/{{ $circle->max_members }}</td>
                        <td style="padding:0.65rem 0.75rem;vertical-align:middle;text-transform:capitalize;">{{ str_replace('_',' ',$circle->cycle_frequency) }}</td>
                        <td style="padding:0.65rem 0.75rem;vertical-align:middle;">
                            <span class="badge bg-{{ $circle->getStatusBadgeClass() }}" style="font-size:0.7rem;border-radius:6px;">
                                {{ $circle->getStatusLabel() }}
                            </span>
                        </td>
                        <td style="padding:0.65rem 0.75rem;vertical-align:middle;">
                            @if($circle->status === 'active')
                                <form method="POST" action="{{ route('admin.circles.pause', $circle) }}" class="d-inline">
                                    @csrf @method('PUT')
                                    <button class="btn btn-sm btn-warning" style="font-size:0.72rem;padding:2px 10px;border-radius:6px;">Pause</button>
                                </form>
                            @elseif($circle->status === 'paused')
                                <form method="POST" action="{{ route('admin.circles.resume', $circle) }}" class="d-inline">
                                    @csrf @method('PUT')
                                    <button class="btn btn-sm btn-success" style="font-size:0.72rem;padding:2px 10px;border-radius:6px;">Resume</button>
                                </form>
                            @endif
                            <a href="{{ route('admin.circles.export', $circle) }}" class="btn btn-sm btn-outline-secondary ms-1" style="font-size:0.72rem;padding:2px 8px;border-radius:6px;" title="Export">
                                <i class="fas fa-download fa-xs"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                    @if($recentCircles->isEmpty())
                    <tr><td colspan="6" class="text-center text-muted py-4">No circles yet.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>{{-- /analytics-page --}}
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
// ── Shared Chart.js defaults ──
Chart.defaults.font.family = "'Inter', -apple-system, sans-serif";
Chart.defaults.font.size   = 11;
Chart.defaults.color       = '#94a3b8';
Chart.defaults.plugins.legend.display = false;
Chart.defaults.plugins.tooltip.backgroundColor = '#1e293b';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 8;
Chart.defaults.plugins.tooltip.titleColor = '#f8fafc';
Chart.defaults.plugins.tooltip.bodyColor  = '#cbd5e1';

// ── Animated Number Counters ──
function animateCounter(el, target, prefix, suffix, decimals, duration) {
    prefix  = prefix  || '';
    suffix  = suffix  || '';
    decimals = decimals || 0;
    duration = duration || 1200;
    let start = 0, startTime = null;

    function step(ts) {
        if (!startTime) startTime = ts;
        const progress = Math.min((ts - startTime) / duration, 1);
        const eased    = 1 - Math.pow(1 - progress, 3);
        const current  = eased * target;
        el.textContent = prefix + current.toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + suffix;
        if (progress < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
}

document.addEventListener('DOMContentLoaded', () => {
    // Integer KPI cards
    document.querySelectorAll('.kpi-value[data-count]').forEach(el => {
        const target = parseInt(el.dataset.count) || 0;
        animateCounter(el, target, '', '', 0);
    });

    // Money KPIs
    const totalSaved    = {{ (float) $totalSaved }};
    const totalPayouts  = {{ (float) $totalPayouts }};
    const totalFees     = {{ (float) $totalCommissions }};

    function moneyFormat(n) {
        if (n >= 1_000_000) return '₦' + (n/1_000_000).toFixed(1) + 'M';
        if (n >= 1_000)     return '₦' + (n/1_000).toFixed(1) + 'k';
        return '₦' + n.toFixed(0);
    }

    function animateMoney(el, target, duration) {
        let startTime = null;
        function step(ts) {
            if (!startTime) startTime = ts;
            const progress = Math.min((ts - startTime) / (duration||1400), 1);
            const eased    = 1 - Math.pow(1 - progress, 3);
            el.textContent = moneyFormat(eased * target);
            if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }

    animateMoney(document.getElementById('kpi-saved'),   totalSaved,   1400);
    animateMoney(document.getElementById('kpi-payouts'), totalPayouts, 1400);
    animateMoney(document.getElementById('kpi-fees'),    totalFees,    1400);

    // ── Chart 1: Revenue Overview (Multi-Line) ──
    const revenueLabels = @json($revenueLabels);
    const shortLabels   = revenueLabels.map(m => {
        const [y, mo] = m.split('-');
        return new Date(y, parseInt(mo)-1).toLocaleString('en', { month:'short' });
    });

    new Chart(document.getElementById('revenueChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: shortLabels,
            datasets: [
                {
                    label: 'Contributions',
                    data: @json($revenueContribs),
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34,197,94,0.08)',
                    borderWidth: 2.5,
                    pointRadius: 4, pointHoverRadius: 6,
                    pointBackgroundColor: '#22c55e',
                    fill: true, tension: 0.4,
                },
                {
                    label: 'Payouts',
                    data: @json($revenuePayouts),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59,130,246,0.06)',
                    borderWidth: 2.5,
                    pointRadius: 4, pointHoverRadius: 6,
                    pointBackgroundColor: '#3b82f6',
                    fill: true, tension: 0.4,
                },
                {
                    label: 'Penalties',
                    data: @json($revenuePenalties),
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245,158,11,0.06)',
                    borderWidth: 2, borderDash: [4, 3],
                    pointRadius: 3, pointHoverRadius: 5,
                    pointBackgroundColor: '#f59e0b',
                    fill: false, tension: 0.4,
                },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    align: 'end',
                    labels: { boxWidth: 10, padding: 14, usePointStyle: true, pointStyleWidth: 10 }
                },
                tooltip: {
                    callbacks: {
                        label: ctx => ' ₦' + ctx.parsed.y.toLocaleString()
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9', lineWidth: 1 },
                    border: { display: false, dash: [4,4] },
                    ticks: {
                        callback: v => v >= 1000 ? '₦' + (v/1000).toFixed(0) + 'k' : '₦' + v
                    }
                }
            }
        }
    });

    // ── Chart 2: Circle Health Donut ──
    const healthData = [
        {{ $circlesByStatus['active'] ?? 0 }},
        {{ $circlesByStatus['pending'] ?? 0 }},
        {{ $circlesByStatus['paused'] ?? 0 }},
        {{ $circlesByStatus['completed'] ?? 0 }},
        {{ $circlesByStatus['expired'] ?? 0 }},
    ];
    new Chart(document.getElementById('healthChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Active', 'Pending', 'Paused', 'Completed', 'Expired'],
            datasets: [{
                data: healthData,
                backgroundColor: ['#22c55e','#3b82f6','#f59e0b','#8b5cf6','#ef4444'],
                borderWidth: 2,
                borderColor: '#fff',
                hoverBorderColor: '#fff',
                hoverOffset: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            cutout: '68%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => ' ' + ctx.label + ': ' + ctx.parsed + ' circles'
                    }
                }
            }
        }
    });

    // ── Chart 3: Member Growth (Area) ──
    new Chart(document.getElementById('membersChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: shortLabels,
            datasets: [{
                label: 'New Members',
                data: @json($userGrowthData),
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37,99,235,0.12)',
                borderWidth: 2.5,
                pointRadius: 5, pointHoverRadius: 7,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#2563eb',
                pointBorderWidth: 2,
                fill: true, tension: 0.4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    border: { display: false },
                    ticks: { stepSize: 1 }
                }
            }
        }
    });

    // ── Chart 4: New Circles Bar ──
    new Chart(document.getElementById('circlesGrowthChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: shortLabels,
            datasets: [{
                label: 'New Circles',
                data: @json($circleGrowthData),
                backgroundColor: ctx => {
                    const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 220);
                    g.addColorStop(0, 'rgba(34,197,94,0.85)');
                    g.addColorStop(1, 'rgba(34,197,94,0.2)');
                    return g;
                },
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    border: { display: false },
                    ticks: { stepSize: 1 }
                }
            }
        }
    });

    // ── Chart 5: Payment Method Pie ──
    const methodData   = @json(array_values($methodSplit));
    const methodKeys   = @json(array_keys($methodSplit));
    const methodColors = { wallet: '#2563eb', auto: '#22c55e', offline: '#f59e0b', admin: '#8b5cf6' };
    const methodLabels = { wallet: 'Wallet', auto: 'Auto-Debit', offline: 'Bank Transfer', admin: 'Admin' };

    if (methodData.length > 0 && methodData.some(v => v > 0)) {
        new Chart(document.getElementById('methodChart').getContext('2d'), {
            type: 'pie',
            data: {
                labels: methodKeys.map(k => methodLabels[k] || k),
                datasets: [{
                    data: methodData,
                    backgroundColor: methodKeys.map(k => methodColors[k] || '#94a3b8'),
                    borderWidth: 2,
                    borderColor: '#fff',
                    hoverOffset: 5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ' ' + ctx.label + ': ' + ctx.parsed + ' transactions'
                        }
                    }
                }
            }
        });
    } else {
        document.getElementById('methodChart').closest('.chart-card-body').querySelector('canvas').style.display = 'none';
    }
});
</script>
@endpush
