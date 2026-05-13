@extends('layouts.teacher')
@section('title','Багшийн самбар')
@section('page-title','🏠 Хянах самбар')
@section('page-subtitle', 'Тавтай морилно уу, ' . auth()->user()->name . ' · ' . now()->format('Y оны M сарын d, H:i'))

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

    {{-- ═══ WELCOME BANNER ═══ --}}
    <div style="background:linear-gradient(135deg,rgba(16,185,129,.12),rgba(5,150,105,.06));
                border:1px solid rgba(16,185,129,.2);border-radius:16px;
                padding:20px 24px;display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
        <img src="{{ auth()->user()->avatar_url }}" style="width:60px;height:60px;border-radius:50%;border:3px solid rgba(16,185,129,.4);flex-shrink:0;" alt="">
        <div style="flex:1;min-width:200px;">
            <div style="font-size:18px;font-weight:900;color:var(--text);">Сайн байна уу, {{ auth()->user()->name }}! 👋</div>
            <div style="font-size:12px;color:var(--text-3);margin-top:4px;">
                {{ auth()->user()->school ?? 'Сургууль тодорхойгүй' }}
                @if(auth()->user()->isPremium())
                    · <span style="color:#fbbf24;font-weight:700;">💎 Premium багш</span>
                @endif
                @if(($stats['my_questions'] ?? 0) > 0)
                    · {{ $stats['my_questions'] }} асуулт, {{ $stats['my_exams'] ?? 0 }} шалгалт үүсгэсэн
                @endif
            </div>
        </div>
        @if($stats['pending_count'] > 0)
            <a href="{{ route('teacher.classrooms.index') }}"
               style="background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.3);border-radius:10px;padding:12px 18px;text-align:center;text-decoration:none;flex-shrink:0;">
                <div style="font-size:20px;font-weight:900;color:#f59e0b;">{{ $stats['pending_count'] }}</div>
                <div style="font-size:11px;color:rgba(245,158,11,.8);">Хүлээгдэж буй урилга</div>
            </a>
        @endif
        <div style="flex-shrink:0;min-width:160px;">
            <x-eyesh-countdown :compact="true" />
        </div>
    </div>

    {{-- ═══ KPI CARDS ═══ --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;">
        @php
            $cards = [
                ['🏫', $stats['classroom_count'], 'Анги',           "{$stats['pending_count']} pending урилга",       '#6366f1'],
                ['👨‍🎓', $stats['total_students'], 'Сурагч',         "{$stats['active_today']} өнөөдөр идэвхтэй",     '#10b981'],
                ['📝', $stats['exams_today'],    'Өнөөдрийн шалгалт', 'Дууссан',                                       '#8b5cf6'],
                ['🎯', $stats['avg_score'] . '%', 'Дундаж оноо',    'Бүх цаг үед',                                      '#f59e0b'],
                ['❓', $stats['my_questions'],   'Миний асуулт',   'Асуултын сан дээр',                                '#ec4899'],
                ['📋', $stats['my_exams'] ?? 0,  'Шалгалт',         'Өөрийн үүсгэсэн',                                 '#06b6d4'],
            ];
        @endphp
        @foreach($cards as [$icon, $val, $lbl, $sub, $color])
            <div class="stat-card" style="border-left:3px solid {{ $color }}40;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <span style="font-size:20px;">{{ $icon }}</span>
                    <div style="width:8px;height:8px;border-radius:50%;background:{{ $color }};box-shadow:0 0 6px {{ $color }};"></div>
                </div>
                <div style="font-size:24px;font-weight:900;color:{{ $color }};line-height:1;">{{ $val }}</div>
                <div style="font-size:13px;color:var(--text-2);font-weight:700;margin-top:4px;">{{ $lbl }}</div>
                <div style="font-size:11px;color:var(--text-3);margin-top:3px;">{{ $sub }}</div>
            </div>
        @endforeach
    </div>

    {{-- ═══ QUICK ACTIONS ═══ --}}
    <div class="card" style="padding:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);">⚡ Хурдан үйлдэл</div>
            <form method="POST" action="{{ route('teacher.cache.refresh') }}" style="margin:0;">
                @csrf
                <button type="submit" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:11px;">🔄 Шинэчлэх</button>
            </form>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="{{ route('teacher.classrooms.create') }}" class="ey-btn ey-btn-primary ey-btn-sm">+ Анги үүсгэх</a>
            <a href="{{ route('teacher.questions.create') }}"  class="ey-btn ey-btn-ghost ey-btn-sm">❓ Асуулт нэмэх</a>
            <a href="{{ route('teacher.exams.create') }}"      class="ey-btn ey-btn-ghost ey-btn-sm">📋 Шалгалт үүсгэх</a>
            <a href="{{ route('teacher.announcements.index') }}" class="ey-btn ey-btn-ghost ey-btn-sm">📢 Зарлал нийтлэх</a>
            <a href="{{ route('teacher.questions.import') }}"  class="ey-btn ey-btn-ghost ey-btn-sm">📥 CSV импорт</a>
            @if(auth()->user()->isPremium())
                <a href="{{ route('teacher.ai.question-generator') }}" class="ey-btn ey-btn-ghost ey-btn-sm" style="border-color:rgba(251,191,36,.3);color:#fbbf24;">🤖 AI асуулт</a>
            @endif
        </div>
    </div>

    {{-- ═══ ACTIVITY CHART + WEAK TOPICS ═══ --}}
    <div style="display:grid;grid-template-columns:1fr 320px;gap:16px;">

        {{-- Activity chart --}}
        <div class="card" style="padding:22px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
                <div style="font-size:14px;font-weight:800;color:var(--text);">📊 7 хоногийн идэвх</div>
                <div style="display:flex;gap:12px;font-size:11px;color:var(--text-3);">
                    <span style="display:flex;align-items:center;gap:4px;"><span style="width:10px;height:3px;background:#10b981;border-radius:2px;"></span>Шалгалт</span>
                    <span style="display:flex;align-items:center;gap:4px;"><span style="width:10px;height:3px;background:#6366f1;border-radius:2px;"></span>Дундаж оноо</span>
                </div>
            </div>
            <canvas id="activityChart" height="140"></canvas>
        </div>

        {{-- Top weak topics --}}
        <div class="card" style="padding:20px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">⚠️ Хамгийн сул сэдвүүд</div>
            @forelse($topWeakTopics as $wt)
                <div style="padding:10px 0;border-bottom:1px solid var(--border);">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                        <span style="font-size:12px;font-weight:700;color:var(--text);">
                            {{ $wt->topic->name_mn ?? '—' }}
                        </span>
                        <span style="font-size:12px;font-weight:800;color:#ef4444;">
                            {{ round($wt->avg_accuracy) }}%
                        </span>
                    </div>
                    <div style="font-size:10px;color:var(--text-3);">
                        {{ $wt->topic->subject->name_mn ?? '' }} · {{ $wt->student_count }} сурагч
                    </div>
                    <div style="height:3px;background:rgba(239,68,68,0.1);border-radius:99px;margin-top:6px;overflow:hidden;">
                        <div style="height:100%;width:{{ $wt->avg_accuracy }}%;background:#ef4444;border-radius:99px;"></div>
                    </div>
                </div>
            @empty
                <div style="text-align:center;padding:24px;color:var(--text-3);font-size:12px;">
                    <div style="font-size:28px;margin-bottom:6px;">📊</div>
                    Сурагчид шалгалт өгсний дараа сул сэдвүүд эндэх харагдана
                </div>
            @endforelse
        </div>
    </div>

    {{-- ═══ ANGI + ACTIVITY ═══ --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">

        {{-- Classrooms --}}
        <div class="card" style="overflow:hidden;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                <div style="font-size:14px;font-weight:800;color:var(--text);">🏫 Миний ангиуд</div>
                <a href="{{ route('teacher.classrooms.create') }}" class="ey-btn ey-btn-primary ey-btn-sm" style="font-size:11px;">+ Үүсгэх</a>
            </div>
            @forelse($classrooms as $cls)
                <a href="{{ route('teacher.classrooms.show', $cls) }}"
                   style="display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid var(--border-light);
                          text-decoration:none;transition:background .15s;"
                   onmouseover="this.style.background='rgba(16,185,129,.03)'"
                   onmouseout="this.style.background='transparent'">
                    <div style="width:36px;height:36px;border-radius:9px;background:rgba(16,185,129,.12);
                                display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;">🏫</div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $cls->name }}</div>
                        <div style="font-size:11px;color:var(--text-3);">{{ $cls->students_count }} сурагч · Код: <code style="font-size:10px;">{{ $cls->code }}</code></div>
                    </div>
                    <span style="font-size:11px;color:#10b981;flex-shrink:0;">→</span>
                </a>
            @empty
                <div style="padding:36px;text-align:center;color:var(--text-3);">
                    <div style="font-size:32px;margin-bottom:8px;">🏫</div>
                    <div style="font-size:13px;">Анги үүсгэж эхэлнэ үү</div>
                </div>
            @endforelse
        </div>

        {{-- Recent activity --}}
        <div class="card" style="overflow:hidden;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:14px;font-weight:800;color:var(--text);">
                ⚡ Сурагчдын сүүлийн идэвх
            </div>
            @forelse($recentActivity as $act)
                @php
                    $gc = ['A'=>'#34d399','B'=>'#60a5fa','C'=>'#fbbf24','D'=>'#fb923c','F'=>'#f87171'];
                    $c  = $gc[$act->grade] ?? '#94a3b8';
                @endphp
                <div style="padding:12px 20px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;gap:10px;">
                    <img src="{{ $act->user->avatar_url }}" style="width:30px;height:30px;border-radius:50%;flex-shrink:0;" alt="">
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:12px;font-weight:700;color:var(--text);">{{ $act->user->name }}</div>
                        <div style="font-size:11px;color:var(--text-3);">{{ Str::limit($act->exam->title_mn ?: $act->exam->title, 28) }}</div>
                    </div>
                    <div style="text-align:right;flex-shrink:0;">
                        <div style="font-size:13px;font-weight:800;color:{{ $c }};">{{ $act->percentage }}%</div>
                        <div style="font-size:10px;color:var(--text-3);">{{ $act->created_at->diffForHumans() }}</div>
                    </div>
                </div>
            @empty
                <div style="padding:36px;text-align:center;color:var(--text-3);font-size:13px;">Идэвх байхгүй</div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const actData = @json($activityTrend);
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
                backgroundColor: 'rgba(16,185,129,0.5)',
                borderColor: '#10b981',
                borderWidth: 1, borderRadius: 5,
                yAxisID: 'y',
            },
            {
                label: 'Дундаж оноо',
                type: 'line',
                data: actData.map(d => Math.round(d.avg_score || 0)),
                borderColor: '#6366f1',
                backgroundColor: 'transparent',
                borderWidth: 2,
                pointBackgroundColor: '#a5b4fc',
                pointRadius: 3,
                tension: 0.4,
                yAxisID: 'y1',
            },
        ],
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y:  { grid: { color: 'rgba(99,102,241,0.06)' }, ticks: { color: 'rgba(180,170,240,0.35)' }, beginAtZero: true, position: 'left' },
            y1: { grid: { display: false }, ticks: { color: 'rgba(180,170,240,0.35)', callback: v => v + '%' }, position: 'right', min: 0, max: 100 },
            x:  { grid: { display: false }, ticks: { color: 'rgba(180,170,240,0.35)' } },
        },
    },
});
</script>
@endpush
@endsection
