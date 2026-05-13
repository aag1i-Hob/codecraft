@extends('layouts.admin')
@section('title', 'Санхүү')
@section('page-title', '💰 Санхүүгийн тайлан')
@section('page-subtitle', 'Захиалгын орлого, plan-ы хуваарилалт, өсөлт')

@section('content')
<div class="ey-stack-lg">

    {{-- ═══ ХУРААНГУЙ КАРТУУД ═══ --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;">
        <div class="ey-card" style="padding:18px;border-left:3px solid #10b98140;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;">💎 ИДЭВХТЭЙ ЗАХИАЛГА</div>
            <div style="font-size:26px;font-weight:900;color:#10b981;margin-top:6px;">{{ number_format($summary['total_active']) }}</div>
        </div>
        <div class="ey-card" style="padding:18px;border-left:3px solid #6366f140;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;">💵 НИЙТ ОРЛОГО</div>
            <div style="font-size:26px;font-weight:900;color:#6366f1;margin-top:6px;">₮{{ number_format($summary['total_revenue']) }}</div>
        </div>
        <div class="ey-card" style="padding:18px;border-left:3px solid #a855f740;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;">📅 ЭНЭ САР</div>
            <div style="font-size:26px;font-weight:900;color:#a855f7;margin-top:6px;">₮{{ number_format($summary['this_month']) }}</div>
        </div>
        <div class="ey-card" style="padding:18px;border-left:3px solid #f59e0b40;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;">⏳ PENDING</div>
            <div style="font-size:26px;font-weight:900;color:#f59e0b;margin-top:6px;">{{ $summary['pending_count'] }}</div>
        </div>
        <div class="ey-card" style="padding:18px;border-left:3px solid #94a3b840;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;">⏰ ХУГАЦАА ДУУССАН</div>
            <div style="font-size:26px;font-weight:900;color:#94a3b8;margin-top:6px;">{{ $summary['expired_count'] }}</div>
        </div>
        @if($summary['growth_percent'] !== null)
            <div class="ey-card" style="padding:18px;border-left:3px solid {{ $summary['growth_percent'] >= 0 ? '#10b981' : '#ef4444' }}40;">
                <div style="font-size:11px;color:var(--text-3);font-weight:700;">📈 ӨСӨЛТ</div>
                <div style="font-size:26px;font-weight:900;color:{{ $summary['growth_percent'] >= 0 ? '#10b981' : '#ef4444' }};margin-top:6px;">
                    {{ $summary['growth_percent'] >= 0 ? '↑' : '↓' }} {{ abs($summary['growth_percent']) }}%
                </div>
            </div>
        @endif
    </div>

    {{-- ═══ ХУГАЦАА СОНГОХ ═══ --}}
    <form method="GET" class="ey-card" style="padding:14px 18px;display:flex;gap:8px;align-items:center;">
        <span style="font-size:12px;font-weight:700;color:var(--text-2);">Хугацаа:</span>
        <select name="period" onchange="this.form.submit()" class="ey-select" style="max-width:160px;">
            <option value="week"  @selected($period === 'week')>📅 7 хоног</option>
            <option value="month" @selected($period === 'month')>📅 30 хоног</option>
            <option value="year"  @selected($period === 'year')>📅 1 жил</option>
        </select>
        <span style="margin-left:auto;font-size:12px;color:var(--text-3);">
            Орлого: <strong style="color:var(--text);">₮{{ number_format($summary['period_revenue']) }}</strong>
            @if($summary['previous_revenue'] > 0)
                <span style="color:var(--text-3);">(өмнөх: ₮{{ number_format($summary['previous_revenue']) }})</span>
            @endif
        </span>
    </form>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

        {{-- ═══ REVENUE TIMELINE ═══ --}}
        <div class="ey-card" style="padding:22px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📈 Орлогын динамик</div>
            <canvas id="revChart" height="180"></canvas>
        </div>

        {{-- ═══ PLAN BREAKDOWN ═══ --}}
        <div class="ey-card" style="padding:22px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">🎯 Plan хуваарилалт</div>
            @if($planBreakdown->isEmpty())
                <div style="padding:32px;text-align:center;color:var(--text-3);">Идэвхтэй захиалга байхгүй</div>
            @else
                @php $maxRevenue = $planBreakdown->max('total') ?: 1; @endphp
                <div style="display:flex;flex-direction:column;gap:14px;">
                    @foreach($planBreakdown as $p)
                        <div>
                            <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
                                <strong style="color:var(--text);text-transform:uppercase;">{{ $p->plan }}</strong>
                                <span style="color:var(--text-3);">{{ $p->count }} ширхэг · <strong style="color:#10b981;">₮{{ number_format($p->total) }}</strong></span>
                            </div>
                            <div style="height:8px;background:rgba(99,102,241,0.06);border-radius:99px;overflow:hidden;">
                                <div style="height:100%;width:{{ ($p->total / $maxRevenue) * 100 }}%;background:linear-gradient(90deg,#6366f1,#a855f7);border-radius:99px;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ═══ СҮҮЛИЙН ЗАХИАЛГА ═══ --}}
    <div class="ey-card" style="overflow:hidden;">
        <div style="padding:14px 22px;border-bottom:1px solid var(--border);font-size:14px;font-weight:800;color:var(--text);">
            🛒 Сүүлийн 20 захиалга
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border);background:var(--surface);">
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Хэрэглэгч</th>
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Plan</th>
                        <th style="padding:10px 14px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Дүн</th>
                        <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Статус</th>
                        <th style="padding:10px 14px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Огноо</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentSubs as $s)
                        <tr class="table-row" style="border-bottom:1px solid var(--border-light);">
                            <td style="padding:10px 14px;">
                                <div style="display:flex;align-items:center;gap:8px;">
                                    @if($s->user)
                                        <img src="{{ $s->user->avatar_url }}" style="width:26px;height:26px;border-radius:50%;" alt="">
                                        <span style="font-weight:600;color:var(--text);">{{ $s->user->name }}</span>
                                    @else
                                        <span style="color:var(--text-3);">—</span>
                                    @endif
                                </div>
                            </td>
                            <td style="padding:10px 14px;">
                                <span style="font-size:11px;font-weight:700;padding:2px 10px;border-radius:99px;background:rgba(168,85,247,.1);color:#c084fc;text-transform:uppercase;">{{ $s->plan }}</span>
                            </td>
                            <td style="padding:10px 14px;text-align:right;font-weight:700;color:#10b981;">₮{{ number_format($s->amount) }}</td>
                            <td style="padding:10px 14px;text-align:center;">
                                @php
                                    $sc = match($s->status) {
                                        'active'   => ['#10b981', '✓'],
                                        'pending'  => ['#f59e0b', '⏳'],
                                        'rejected' => ['#ef4444', '✕'],
                                        'expired'  => ['#94a3b8', '⊘'],
                                        default    => ['#94a3b8', '?'],
                                    };
                                @endphp
                                <span style="font-size:11px;font-weight:700;padding:2px 10px;border-radius:99px;background:{{ $sc[0] }}20;color:{{ $sc[0] }};">
                                    {{ $sc[1] }} {{ $s->status }}
                                </span>
                            </td>
                            <td style="padding:10px 14px;text-align:right;color:var(--text-3);font-size:11px;">{{ $s->created_at->format('Y.m.d') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="padding:32px;text-align:center;color:var(--text-3);">Захиалга байхгүй</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const rev = @json($revenue);
new Chart(document.getElementById('revChart'), {
    type: 'bar',
    data: {
        labels: rev.map(r => r.month),
        datasets: [{
            data: rev.map(r => r.total),
            backgroundColor: 'rgba(16,185,129,0.5)',
            borderColor: '#10b981',
            borderWidth: 1, borderRadius: 5,
        }],
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => '₮' + Number(ctx.parsed.y).toLocaleString() } },
        },
        scales: {
            y: { grid: { color: 'rgba(99,102,241,0.06)' }, ticks: { color: 'rgba(180,170,240,0.35)', callback: v => '₮' + v.toLocaleString() }, beginAtZero: true },
            x: { grid: { display: false }, ticks: { color: 'rgba(180,170,240,0.35)' } },
        },
    },
});
</script>
@endpush
@endsection
