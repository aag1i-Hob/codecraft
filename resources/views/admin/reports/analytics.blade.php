@extends('layouts.admin')
@section('title', 'Аналитик')
@section('page-title', '📊 Аналитик тайлан')
@section('page-subtitle', 'Хичээлийн зөвшил, mock vs practice, бүртгэл, шилдгүүд')

@section('content')
<div class="ey-stack-lg">

    {{-- ═══ MOCK vs PRACTICE ═══ --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="ey-card" style="padding:22px;">
            <div style="font-size:13px;color:var(--text-3);margin-bottom:6px;">📋 MOCK ШАЛГАЛТ</div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;">
                <div>
                    <div style="font-size:11px;color:var(--text-3);">Дундаж</div>
                    <div style="font-size:24px;font-weight:900;color:#6366f1;">{{ round($mockStats->avg ?? 0, 1) }}%</div>
                </div>
                <div>
                    <div style="font-size:11px;color:var(--text-3);">Нийт өгсөн</div>
                    <div style="font-size:24px;font-weight:900;color:var(--text);">{{ number_format($mockStats->total ?? 0) }}</div>
                </div>
                <div>
                    <div style="font-size:11px;color:var(--text-3);">Хамгийн өндөр</div>
                    <div style="font-size:24px;font-weight:900;color:#10b981;">{{ round($mockStats->best ?? 0, 1) }}%</div>
                </div>
            </div>
        </div>
        <div class="ey-card" style="padding:22px;">
            <div style="font-size:13px;color:var(--text-3);margin-bottom:6px;">🎯 ДАСГАЛ</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <div>
                    <div style="font-size:11px;color:var(--text-3);">Дундаж</div>
                    <div style="font-size:24px;font-weight:900;color:#a855f7;">{{ round($practiceStats->avg ?? 0, 1) }}%</div>
                </div>
                <div>
                    <div style="font-size:11px;color:var(--text-3);">Нийт өгсөн</div>
                    <div style="font-size:24px;font-weight:900;color:var(--text);">{{ number_format($practiceStats->total ?? 0) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══ ХИЧЭЭЛИЙН ЗӨВШИЛ ═══ --}}
    <div class="ey-card" style="padding:22px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">🎓 Хичээл бүрийн дундаж зөвшил</div>
        @if($subjectAccuracy->isEmpty())
            <div style="padding:32px;text-align:center;color:var(--text-3);">Хариулт өгөгдсөн дата байхгүй</div>
        @else
            <div style="display:flex;flex-direction:column;gap:12px;">
                @foreach($subjectAccuracy as $sa)
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;">
                            <span style="font-size:13px;font-weight:700;color:var(--text);">{{ $sa->name }}</span>
                            <span style="font-size:12px;color:var(--text-3);">
                                <strong style="color:{{ $sa->color ?? '#6366f1' }};">{{ round($sa->avg_accuracy, 1) }}%</strong>
                                · {{ number_format($sa->total_responses) }} хариулт
                            </span>
                        </div>
                        <div style="height:8px;background:rgba(99,102,241,0.06);border-radius:99px;overflow:hidden;">
                            <div style="height:100%;width:{{ $sa->avg_accuracy }}%;background:{{ $sa->color ?? '#6366f1' }};border-radius:99px;transition:width .4s;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

        {{-- ═══ DAILY REGISTRATIONS ═══ --}}
        <div class="ey-card" style="padding:22px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📈 30 хоногийн бүртгэл</div>
            <canvas id="regChart" height="180"></canvas>
        </div>

        {{-- ═══ MONTHLY ACTIVITY ═══ --}}
        <div class="ey-card" style="padding:22px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📊 6 сарын идэвх</div>
            <canvas id="monthlyChart" height="180"></canvas>
        </div>
    </div>

    {{-- ═══ TOP STUDENTS ═══ --}}
    <div class="ey-card" style="overflow:hidden;">
        <div style="padding:14px 22px;border-bottom:1px solid var(--border);font-size:14px;font-weight:800;color:var(--text);">
            🏆 Шилдэг 10 суралцагч
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border);background:var(--surface);">
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;width:50px;">#</th>
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Хэрэглэгч</th>
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Сургууль</th>
                        <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Анги</th>
                        <th style="padding:10px 14px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">XP</th>
                        <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Lv</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($topStudents as $i => $st)
                        @php
                            $rankColors = ['#fbbf24', '#94a3b8', '#d97706'];
                            $rc = $rankColors[$i] ?? 'var(--text-3)';
                        @endphp
                        <tr class="table-row" style="border-bottom:1px solid var(--border-light);">
                            <td style="padding:12px 14px;">
                                <div style="width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:900;background:{{ $i < 3 ? $rc.'20' : 'var(--surface-2)' }};color:{{ $i < 3 ? $rc : 'var(--text-3)' }};">{{ $i+1 }}</div>
                            </td>
                            <td style="padding:12px 14px;">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <img src="{{ $st->avatar_url }}" style="width:32px;height:32px;border-radius:50%;" alt="">
                                    <div>
                                        <div style="font-weight:700;color:var(--text);">{{ $st->name }}</div>
                                        <div style="font-size:11px;color:var(--text-3);">{{ $st->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td style="padding:12px 14px;color:var(--text-3);">{{ $st->school ?? '—' }}</td>
                            <td style="padding:12px 14px;text-align:center;color:var(--text-3);">{{ $st->grade ?? '—' }}</td>
                            <td style="padding:12px 14px;text-align:right;font-weight:800;color:#fbbf24;">⚡ {{ number_format($st->xp_points) }}</td>
                            <td style="padding:12px 14px;text-align:center;font-weight:700;color:var(--text);">{{ $st->level }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ═══ EXPORT ═══ --}}
    <div class="ey-card" style="padding:18px 22px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:10px;">📥 CSV-ээр татах</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('admin.reports.export', ['type' => 'sessions']) }}" class="ey-btn ey-btn-ghost ey-btn-sm">📝 Шалгалтын сесс</a>
            <a href="{{ route('admin.reports.export', ['type' => 'users']) }}"    class="ey-btn ey-btn-ghost ey-btn-sm">👥 Хэрэглэгчид</a>
            <a href="{{ route('admin.reports.export', ['type' => 'subjects']) }}" class="ey-btn ey-btn-ghost ey-btn-sm">📚 Хичээлийн нэгтгэл</a>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const reg = @json($dailyRegistrations);
new Chart(document.getElementById('regChart'), {
    type: 'line',
    data: {
        labels: reg.map(d => new Date(d.date).toLocaleDateString('mn-MN', { month: 'short', day: 'numeric' })),
        datasets: [{
            data: reg.map(d => d.count),
            borderColor: '#a855f7',
            backgroundColor: 'rgba(168,85,247,0.15)',
            borderWidth: 2,
            fill: true, tension: 0.4,
            pointBackgroundColor: '#c084fc', pointRadius: 3,
        }],
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { grid: { color: 'rgba(99,102,241,0.06)' }, ticks: { color: 'rgba(180,170,240,0.35)' }, beginAtZero: true },
            x: { grid: { display: false }, ticks: { color: 'rgba(180,170,240,0.35)', maxTicksLimit: 10 } },
        },
    },
});

const monthly = @json($monthlyActivity);
new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
        labels: monthly.map(m => m.month),
        datasets: [{
            data: monthly.map(m => m.count),
            backgroundColor: 'rgba(99,102,241,0.5)',
            borderColor: '#6366f1',
            borderWidth: 1, borderRadius: 5,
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
</script>
@endpush
@endsection
