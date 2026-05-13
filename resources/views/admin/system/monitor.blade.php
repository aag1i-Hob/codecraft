@extends('layouts.admin')
@section('title', 'Real-time монитор')
@section('page-title', '📡 Real-time монитор')
@section('page-subtitle', 'Системийн идэвхийг 10 секунд тутамд шинэчилнэ')

@section('content')
<div class="ey-stack-lg">

    {{-- ═══ LIVE SNAPSHOT ═══ --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;">
        @php
            $live_cards = [
                ['🔴', 'live-active',     $live['active_sessions'] ?? 0, 'Идэвхтэй сесс',   '#ef4444'],
                ['👤', 'live-online',     $live['online_users']    ?? 0, 'Онлайн (сүүлийн 5 мин)', '#10b981'],
                ['📝', 'live-completed',  $todayStats['completed'],      'Өнөөдөр дууссан', '#3b82f6'],
                ['🆕', 'live-new',        $todayStats['new_users'],      'Шинэ хэрэглэгч',  '#a855f7'],
                ['🎯', 'live-avg',        $todayStats['avg_today'].'%',  'Дундаж оноо',     '#f59e0b'],
                ['⚡', 'live-xp',         number_format($todayStats['xp_today']), 'XP олгосон', '#fbbf24'],
            ];
        @endphp
        @foreach($live_cards as [$icon, $id, $val, $lbl, $color])
            <div class="ey-card" style="padding:16px;border-left:3px solid {{ $color }}40;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                    <span style="font-size:18px;">{{ $icon }}</span>
                    <div style="width:8px;height:8px;border-radius:50%;background:{{ $color }};box-shadow:0 0 6px {{ $color }};animation:pulse 2s infinite;"></div>
                </div>
                <div id="{{ $id }}" style="font-size:24px;font-weight:900;color:{{ $color }};line-height:1;">{{ $val }}</div>
                <div style="font-size:11px;color:var(--text-3);margin-top:4px;">{{ $lbl }}</div>
            </div>
        @endforeach
    </div>

    {{-- ═══ АНХААРАЛ ШААРДЛАГАТАЙ ═══ --}}
    @if($pendingReviews > 0 || $pendingSubscriptions > 0 || $failedSessions > 0)
        <div class="ey-card" style="padding:14px 18px;border-left:3px solid #f59e0b;background:rgba(245,158,11,.05);">
            <div style="font-size:13px;font-weight:800;color:#fbbf24;margin-bottom:8px;">⚠️ Анхаарал шаардлагатай</div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                @if($pendingReviews > 0)
                    <a href="{{ route('admin.questions.review') }}" class="ey-btn ey-btn-sm" style="background:rgba(239,68,68,.1);color:#fca5a5;">
                        🔍 {{ $pendingReviews }} pending review
                    </a>
                @endif
                @if($pendingSubscriptions > 0)
                    <a href="{{ route('admin.subscriptions.index') }}" class="ey-btn ey-btn-sm" style="background:rgba(245,158,11,.1);color:#fbbf24;">
                        💳 {{ $pendingSubscriptions }} pending захиалга
                    </a>
                @endif
                @if($failedSessions > 0)
                    <span class="ey-btn ey-btn-sm" style="background:rgba(148,163,184,.1);color:#94a3b8;">
                        ⊘ {{ $failedSessions }} орхисон сесс өнөөдөр
                    </span>
                @endif
            </div>
        </div>
    @endif

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">

        {{-- ═══ ЦАГИЙН ИДЭВХ ═══ --}}
        <div class="ey-card" style="padding:22px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📊 Сүүлийн 12 цагийн идэвх</div>
            <canvas id="hourlyChart" height="160"></canvas>
        </div>

        {{-- ═══ ИДЭВХТЭЙ СЕСС ═══ --}}
        <div class="ey-card" style="overflow:hidden;">
            <div style="padding:14px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                <div style="font-size:14px;font-weight:800;color:var(--text);">🔴 Одоогийн идэвхтэй сесс</div>
                <span style="font-size:11px;font-weight:700;padding:2px 8px;background:rgba(239,68,68,.1);color:#ef4444;border-radius:99px;">LIVE</span>
            </div>
            <div style="max-height:380px;overflow-y:auto;">
                @forelse($liveSessions as $s)
                    <div class="table-row" style="padding:10px 20px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;gap:10px;">
                        <img src="{{ $s->user->avatar_url }}" style="width:30px;height:30px;border-radius:50%;flex-shrink:0;" alt="">
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:12px;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $s->user->name }}</div>
                            <div style="font-size:10px;color:var(--text-3);">{{ Str::limit($s->exam->title_mn ?: $s->exam->title, 32) }}</div>
                        </div>
                        <div style="font-size:10px;color:#10b981;font-weight:700;flex-shrink:0;">
                            ● {{ $s->created_at->diffForHumans(['short' => true]) }}
                        </div>
                    </div>
                @empty
                    <div style="padding:32px;text-align:center;color:var(--text-3);font-size:13px;">Идэвхтэй сесс байхгүй</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ═══ СҮҮЛД ДУУССАН ═══ --}}
    <div class="ey-card" style="overflow:hidden;">
        <div style="padding:14px 20px;border-bottom:1px solid var(--border);font-size:14px;font-weight:800;color:var(--text);">
            ✅ Өнөөдөр дууссан шалгалт
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border);background:var(--surface);">
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Хэрэглэгч</th>
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Шалгалт</th>
                        <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Оноо</th>
                        <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Хугацаа</th>
                        <th style="padding:10px 14px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Дууссан</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentCompletions as $s)
                        <tr class="table-row" style="border-bottom:1px solid var(--border-light);">
                            <td style="padding:10px 14px;">
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <img src="{{ $s->user->avatar_url }}" style="width:26px;height:26px;border-radius:50%;" alt="">
                                    <span style="font-weight:600;color:var(--text);">{{ $s->user->name }}</span>
                                </div>
                            </td>
                            <td style="padding:10px 14px;color:var(--text-2);">{{ Str::limit($s->exam->title_mn ?: $s->exam->title, 35) }}</td>
                            <td style="padding:10px 14px;text-align:center;font-weight:700;color:#10b981;">{{ $s->percentage }}%</td>
                            <td style="padding:10px 14px;text-align:center;color:var(--text-3);">{{ round($s->time_taken / 60) }} мин</td>
                            <td style="padding:10px 14px;text-align:right;color:var(--text-3);font-size:11px;">{{ $s->completed_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="padding:32px;text-align:center;color:var(--text-3);">Өнөөдөр дууссан шалгалт байхгүй</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
// ═══ HOURLY CHART ═══
const hourly = @json($hourlyActivity);
new Chart(document.getElementById('hourlyChart'), {
    type: 'line',
    data: {
        labels: hourly.map(h => h.hour + ':00'),
        datasets: [{
            label: 'Шалгалт',
            data: hourly.map(h => h.count),
            borderColor: '#6366f1',
            backgroundColor: 'rgba(99,102,241,0.15)',
            borderWidth: 2,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#a5b4fc',
            pointRadius: 3,
        }],
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { grid: { color: 'rgba(99,102,241,0.06)' }, ticks: { color: 'rgba(180,170,240,0.35)' }, beginAtZero: true },
            x: { grid: { display: false }, ticks: { color: 'rgba(180,170,240,0.35)' } },
        },
    },
});

// ═══ LIVE POLLING (10s) ═══
async function refreshLive() {
    try {
        const r = await fetch('{{ route("admin.system.monitor.api") }}', {
            headers: { 'Accept': 'application/json' },
        });
        if (!r.ok) return;
        const d = await r.json();
        document.getElementById('live-active').textContent = d.active_sessions ?? 0;
        document.getElementById('live-online').textContent = d.online_users ?? 0;
    } catch (e) {
        console.error('Live polling failed:', e);
    }
}
setInterval(refreshLive, 10000);
</script>
@endpush
@endsection
