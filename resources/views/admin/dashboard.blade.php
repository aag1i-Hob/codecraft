@extends('layouts.admin')
@section('title', 'Админ панел')
@section('page-title', '🏠 Хянах самбар')
@section('page-subtitle', now()->format('Y оны M сарын d, H:i') . ' · Тавтай морилно уу, ' . auth()->user()->name)

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

    {{-- ═══ ҮНДСЭН KPI КАРТУУД ═══ --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;">
        @php
            $cards = [
                ['👥', $stats['total_users'],     'Нийт суралцагч',      "+{$stats['new_users_today']} өнөөдөр",      '#6366f1'],
                ['👨‍🏫', $stats['total_teachers'], 'Багш',                 "Нийт {$stats['total_admins']} админтай",     '#a855f7'],
                ['❓', $stats['total_questions'], 'Нийт асуулт',          "{$stats['eyesh_questions']} ЭЕШ архив",      '#8b5cf6'],
                ['📝', $stats['sessions_today'],  'Өнөөдрийн тест',       "{$stats['sessions_week']} долоо хоногт",     '#3b82f6'],
                ['🎯', $stats['avg_score'].'%',   'Дундаж оноо',          "{$stats['pass_rate']}% тэнцэлт",            '#10b981'],
                ['🔥', $stats['active_today'],    'Идэвхтэй өнөөдөр',     number_format($stats['total_xp_given']).' XP', '#f59e0b'],
                ['💎', $stats['premium_users'],   'Premium хэрэглэгч',    "{$stats['pending_subs']} pending",          '#fbbf24'],
                ['🔍', $stats['pending_review'],  'Pending review',       'Шийдвэр шаардлагатай',                       '#ef4444'],
            ];
        @endphp
        @foreach($cards as [$icon, $val, $lbl, $sub, $color])
            <div class="stat-card" style="border-left:3px solid {{ $color }}40;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <span style="font-size:20px;">{{ $icon }}</span>
                    <div style="width:28px;height:28px;border-radius:8px;background:{{ $color }}15;display:flex;align-items:center;justify-content:center;">
                        <div style="width:8px;height:8px;border-radius:50%;background:{{ $color }};box-shadow:0 0 6px {{ $color }};"></div>
                    </div>
                </div>
                <div style="font-size:24px;font-weight:900;color:var(--text);line-height:1;margin-bottom:4px;">{{ $val }}</div>
                <div style="font-size:13px;color:var(--text-2);font-weight:700;">{{ $lbl }}</div>
                <div style="font-size:11px;color:var(--text-3);margin-top:3px;">{{ $sub }}</div>
            </div>
        @endforeach
    </div>

    {{-- ═══ ХУРДАН ҮЙЛДЭЛ ═══ --}}
    <div class="card" style="padding:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);">⚡ Хурдан үйлдэл</div>
            <form method="POST" action="{{ route('admin.cache.refresh') }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-ghost" style="font-size:11px;padding:6px 12px;">🔄 Кэш цэвэрлэх</button>
            </form>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="{{ route('admin.questions.create') }}" class="btn btn-primary">➕ Асуулт нэмэх</a>
            <a href="{{ route('admin.questions.import') }}" class="btn btn-ghost">📥 CSV импорт</a>
            <a href="{{ route('admin.exams.create') }}" class="btn btn-ghost">📋 Шалгалт үүсгэх</a>
            <a href="{{ route('admin.users.create') }}" class="btn btn-ghost">👤 Хэрэглэгч нэмэх</a>
            <a href="{{ route('admin.notifications.index') }}" class="btn btn-ghost">📢 Мэдэгдэл илгээх</a>
            @if($stats['pending_review'] > 0)
                <a href="{{ route('admin.questions.review') }}" class="btn btn-ghost" style="border-color:rgba(239,68,68,.3);color:#fca5a5;">
                    🔍 {{ $stats['pending_review'] }} pending review →
                </a>
            @endif
            @if($stats['pending_subs'] > 0)
                <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-ghost" style="border-color:rgba(245,158,11,.3);color:#fbbf24;">
                    💳 {{ $stats['pending_subs'] }} pending захиалга →
                </a>
            @endif
        </div>
    </div>

    {{-- ═══ ГРАФИК + ХИЧЭЭЛИЙН ХУРААНГУЙ ═══ --}}
    <div style="display:grid;grid-template-columns:1fr 320px;gap:16px;">
        {{-- Activity chart --}}
        <div class="card" style="padding:22px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
                <div style="font-size:14px;font-weight:800;color:var(--text);">📊 14 хоногийн идэвх</div>
                <div style="display:flex;gap:12px;font-size:11px;color:var(--text-3);">
                    <span style="display:flex;align-items:center;gap:4px;"><span style="width:10px;height:3px;background:#6366f1;border-radius:2px;display:inline-block;"></span>Шалгалт</span>
                    <span style="display:flex;align-items:center;gap:4px;"><span style="width:10px;height:3px;background:#10b981;border-radius:2px;display:inline-block;"></span>Дундаж оноо</span>
                </div>
            </div>
            <canvas id="activityChart" height="140"></canvas>
        </div>

        {{-- Subject stats --}}
        <div class="card" style="padding:20px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:16px;">📚 Хичээлийн асуулт</div>
            <div style="display:flex;flex-direction:column;gap:10px;">
                @foreach($subjectStats as $s)
                    <div>
                        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
                            <span style="font-weight:700;color:var(--text-2);">{{ $s->icon ?? '📚' }} {{ $s->name_mn }}</span>
                            <span style="font-weight:800;color:var(--text);">{{ $s->questions_count }}</span>
                        </div>
                        <div style="height:4px;background:rgba(99,102,241,0.08);border-radius:99px;overflow:hidden;display:flex;gap:1px;">
                            @if($s->questions_count > 0)
                                <div style="height:100%;background:#10b981;width:{{ $s->easy_count   / max($s->questions_count,1) * 100 }}%;"></div>
                                <div style="height:100%;background:#f59e0b;width:{{ $s->medium_count / max($s->questions_count,1) * 100 }}%;"></div>
                                <div style="height:100%;background:#ef4444;border-radius:0 99px 99px 0;width:{{ $s->hard_count   / max($s->questions_count,1) * 100 }}%;"></div>
                            @else
                                <div style="height:100%;background:rgba(99,102,241,0.12);width:100%;border-radius:99px;"></div>
                            @endif
                        </div>
                    </div>
                @endforeach
                <div style="display:flex;gap:10px;margin-top:4px;font-size:10px;color:var(--text-3);">
                    <span style="display:flex;align-items:center;gap:3px;"><span style="width:8px;height:8px;background:#10b981;border-radius:2px;display:inline-block;"></span>Хялбар</span>
                    <span style="display:flex;align-items:center;gap:3px;"><span style="width:8px;height:8px;background:#f59e0b;border-radius:2px;display:inline-block;"></span>Дунд</span>
                    <span style="display:flex;align-items:center;gap:3px;"><span style="width:8px;height:8px;background:#ef4444;border-radius:2px;display:inline-block;"></span>Хэцүү</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══ СҮҮЛИЙН ШАЛГАЛТ + ШИЛДЭГ СУРАЛЦАГЧИД ═══ --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">

        {{-- Recent sessions --}}
        <div class="card" style="overflow:hidden;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                <div style="font-size:14px;font-weight:800;color:var(--text);">📝 Сүүлийн шалгалтууд</div>
                <a href="{{ route('admin.exams.index') }}" style="font-size:12px;color:#818cf8;text-decoration:none;font-weight:700;">Бүгдийг →</a>
            </div>
            @forelse($recentSessions as $s)
                @php
                    $gc = ['A'=>'#34d399','B'=>'#60a5fa','C'=>'#fbbf24','D'=>'#fb923c','F'=>'#f87171'];
                    $c  = $gc[$s->grade] ?? '#94a3b8';
                @endphp
                <div class="table-row" style="padding:12px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;">
                    <img src="{{ $s->user->avatar_url }}" style="width:32px;height:32px;border-radius:8px;flex-shrink:0;" alt="">
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:13px;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $s->user->name }}</div>
                        <div style="font-size:11px;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ Str::limit($s->exam->title_mn ?: $s->exam->title, 28) }}</div>
                    </div>
                    <div style="text-align:right;flex-shrink:0;">
                        <div style="font-size:13px;font-weight:800;color:{{ $c }};">{{ $s->grade }} · {{ $s->percentage }}%</div>
                        <div style="font-size:10px;color:var(--text-3);">{{ $s->created_at->diffForHumans() }}</div>
                    </div>
                </div>
            @empty
                <div style="padding:32px;text-align:center;color:var(--text-3);font-size:13px;">Шалгалт байхгүй</div>
            @endforelse
        </div>

        {{-- Top students --}}
        <div class="card" style="overflow:hidden;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                <div style="font-size:14px;font-weight:800;color:var(--text);">🏆 Шилдэг суралцагчид</div>
                <a href="{{ route('admin.users.index') }}" style="font-size:12px;color:#818cf8;text-decoration:none;font-weight:700;">Бүгдийг →</a>
            </div>
            @forelse($topStudents as $i => $st)
                @php
                    $rankColors = ['#fbbf24', '#94a3b8', '#d97706'];
                    $rc = $rankColors[$i] ?? 'var(--text-3)';
                @endphp
                <div class="table-row" style="padding:12px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;">
                    <div style="width:26px;height:26px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:900;flex-shrink:0;background:{{ $i < 3 ? $rc.'20' : 'var(--surface-2)' }};color:{{ $i < 3 ? $rc : 'var(--text-3)' }};">{{ $i+1 }}</div>
                    <img src="{{ $st->avatar_url }}" style="width:32px;height:32px;border-radius:8px;flex-shrink:0;" alt="">
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:13px;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $st->name }}</div>
                        <div style="font-size:11px;color:var(--text-3);">{{ $st->school ?? $st->city ?? '—' }}</div>
                    </div>
                    <div style="text-align:right;flex-shrink:0;">
                        <div style="font-size:13px;font-weight:800;color:#fbbf24;">⚡ {{ number_format($st->xp_points) }}</div>
                        <div style="font-size:10px;color:var(--text-3);">Lv.{{ $st->level }}</div>
                    </div>
                </div>
            @empty
                <div style="padding:32px;text-align:center;color:var(--text-3);font-size:13px;">Суралцагч байхгүй</div>
            @endforelse
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const actData = @json($dailyActivity);
new Chart(document.getElementById('activityChart'), {
    type: 'bar',
    data: {
        labels: actData.map(d => {
            const dt = new Date(d.date);
            return dt.toLocaleDateString('mn-MN', { month:'short', day:'numeric' });
        }),
        datasets: [
            {
                label: 'Шалгалт',
                data: actData.map(d => d.count),
                backgroundColor: 'rgba(99,102,241,0.5)',
                borderColor: '#6366f1',
                borderWidth: 1, borderRadius: 5,
                yAxisID: 'y',
            },
            {
                label: 'Дундаж оноо',
                type: 'line',
                data: actData.map(d => Math.round(d.avg_score || 0)),
                borderColor: '#10b981',
                backgroundColor: 'transparent',
                borderWidth: 2,
                pointBackgroundColor: '#34d399',
                pointRadius: 3,
                tension: 0.4,
                yAxisID: 'y1',
            },
        ],
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { backgroundColor: '#1c1733', borderColor: 'rgba(99,102,241,0.3)', borderWidth: 1, titleColor: '#a5b4fc', bodyColor: '#e0e7ff' },
        },
        scales: {
            y:  { grid: { color: 'rgba(99,102,241,0.06)' }, ticks: { color: 'rgba(180,170,240,0.35)' }, position: 'left' },
            y1: { grid: { display: false }, ticks: { color: 'rgba(180,170,240,0.35)', callback: v => v + '%' }, position: 'right', min: 0, max: 100 },
            x:  { grid: { display: false }, ticks: { color: 'rgba(180,170,240,0.35)' } },
        },
    },
});
</script>
@endpush
