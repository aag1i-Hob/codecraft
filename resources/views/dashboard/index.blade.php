@extends('layouts.app')
@section('title', 'Нүүр хуудас')
@section('page-title', 'Нүүр хуудас')

@section('content')

{{-- ── HERO ── --}}
<div class="ey-card-dark ey-mb-lg" style="padding:28px;">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px;">
        <div>
            <div style="display:inline-flex;align-items:center;gap:7px;background:rgba(79,70,229,.18);border:1px solid rgba(79,70,229,.3);color:#a5b4fc;padding:4px 13px;border-radius:999px;font-size:10px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;margin-bottom:14px;">
                <div style="width:6px;height:6px;border-radius:50%;background:#818cf8;" class="ey-pulse"></div>
                Сайн уу, {{ explode(' ', $user->name)[0] }}!
            </div>
            <h1 style="font-family:var(--font-heading);font-size:30px;font-weight:700;color:#fff;line-height:1.15;margin-bottom:9px;letter-spacing:-.02em;">
                ЭЕШ-д бэлдэх<br><span style="color:#a5b4fc;">ухаалаг арга</span>
            </h1>
            <p style="color:rgba(255,255,255,.5);font-size:13.5px;max-width:380px;line-height:1.65;">
                Өнөөдрийн дасгалаа дуусга. Мэдлэгээ бататга. ЭЕШ-д тэнц.
            </p>
        </div>
        @if($stats['days_until_exam'] > 0)
        <x-eyesh-countdown :dark="true" />
        @endif
    </div>
    <div style="display:flex;gap:10px;margin-top:22px;flex-wrap:wrap;">
        <a href="{{ route('exams.index') }}" class="ey-btn ey-btn-primary">▶ Шалгалт эхлэх</a>
        <a href="{{ route('ai.chat') }}" class="ey-btn" style="background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.14);">🤖 AI-тай ярих</a>
        <a href="{{ route('ai.study-plan') }}" class="ey-btn" style="background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.14);">📅 Төлөвлөгөө</a>
    </div>
</div>

{{-- ── STATS ── --}}
<div class="ey-stat-grid ey-mb-lg">
    <div class="ey-stat accent">
        <div class="ey-stat-val accent">{{ $stats['total_exams'] }}</div>
        <div class="ey-stat-label">Нийт тест</div>
        <div class="ey-stat-trend">↑ Идэвхтэй</div>
    </div>
    <div class="ey-stat green">
        <div class="ey-stat-val green">{{ $stats['average_score'] }}%</div>
        <div class="ey-stat-label">Дундаж оноо</div>
    </div>
    <div class="ey-stat gold">
        <div class="ey-stat-val gold">{{ number_format($stats['xp_points']) }}</div>
        <div class="ey-stat-label">XP оноо</div>
    </div>
    <div class="ey-stat orange">
        <div class="ey-stat-val orange">{{ $stats['streak'] }} 🔥</div>
        <div class="ey-stat-label">Дараалал</div>
    </div>
</div>

{{-- ── XP LEVEL ── --}}
<div class="ey-card ey-mb-lg">
    <div class="ey-card-body">
        <div class="ey-xp-bar-wrap">
            <div class="ey-xp-row">
                <div style="display:flex;align-items:center;gap:9px;">
                    <div class="ey-xp-level-badge">Lv.{{ $stats['level'] }}</div>
                    <span style="font-size:12.5px;color:var(--text-3);">Дунд түвшний сурагч</span>
                </div>
                @php $xpForLevel = ($stats['level']) * 500 + 2500; $xpPct = min(100, round($stats['xp_points'] / $xpForLevel * 100)); @endphp
                <div class="ey-xp-nums"><strong>{{ number_format($stats['xp_points']) }}</strong> / {{ number_format($xpForLevel) }} XP</div>
            </div>
            <div class="ey-progress ey-progress-lg">
                <div class="ey-progress-fill accent" style="width:{{ $xpPct }}%;"></div>
            </div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:6px;">Дараагийн түвшин хүртэл {{ number_format($xpForLevel - $stats['xp_points']) }} XP үлдлээ</div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;" class="ey-mb-lg">

    {{-- ── DAILY CHALLENGE ── --}}
    <div>
        <div class="ey-flex-between ey-mb-sm">
            <h2 class="ey-heading" style="font-size:14px;">🔥 Өдрийн сорилт</h2>
            <span style="font-size:11px;color:var(--text-3);">+{{ config('eyesh.daily_challenge_xp', 50) }} XP</span>
        </div>

        @if($dailyChallenge && !$challengeCompleted)
        <div class="ey-challenge-card">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:13px;">
                <div class="ey-badge ey-badge-dark">🎯 +{{ config('eyesh.daily_challenge_xp', 50) }} XP</div>
                <div class="ey-timer">⏱ <span id="ey-challenge-timer" data-seconds="300">05:00</span></div>
            </div>
            <p style="font-size:13.5px;line-height:1.65;color:rgba(255,255,255,.88);margin-bottom:4px;">
                {!! nl2br(e($dailyChallenge->question->body)) !!}
            </p>
            <div class="ey-challenge-opts" id="ey-challenge-form" data-challenge-id="{{ $dailyChallenge->id }}">
                @foreach($dailyChallenge->question->answers as $answer)
                <button class="ey-opt" data-answer-id="{{ $answer->id }}">
                    <span class="ey-opt-label">{{ $answer->label }}</span>
                    {{ $answer->body }}
                </button>
                @endforeach
            </div>
            <div id="ey-challenge-xp" class="d-none" style="margin-top:12px;font-size:14px;font-weight:700;color:#34d399;text-align:center;"></div>
        </div>

        @elseif($challengeCompleted)
        <div class="ey-challenge-card">
            <div style="text-align:center;padding:24px 0;">
                <div style="font-size:44px;margin-bottom:10px;">✅</div>
                <div style="font-family:var(--font-heading);font-size:17px;font-weight:700;color:#fff;margin-bottom:6px;">Өнөөдрийн сорилт дууссан!</div>
                <div style="font-size:12.5px;color:rgba(255,255,255,.5);">Маргааш шинэ сорилт гарна</div>
                <div style="margin-top:14px;" class="ey-badge ey-badge-dark">🎉 +{{ config('eyesh.daily_challenge_xp', 50) }} XP олдлоо</div>
            </div>
        </div>

        @else
        <div class="ey-challenge-card">
            <div style="text-align:center;padding:24px 0;">
                <div style="font-size:36px;margin-bottom:10px;">📭</div>
                <div style="font-size:13px;color:rgba(255,255,255,.55);">Өнөөдрийн сорилт бэлэн болоогүй байна</div>
            </div>
        </div>
        @endif
    </div>

    {{-- ── STREAK + WEEKLY ── --}}
    <div class="ey-stack-md">
        <div class="ey-card">
            <div class="ey-card-body" style="display:flex;align-items:center;gap:16px;">
                <div style="font-size:42px;">🔥</div>
                <div style="flex:1;">
                    <div style="font-family:var(--font-heading);font-size:34px;font-weight:700;color:var(--orange);line-height:1;letter-spacing:-.02em;">{{ $stats['streak'] }}</div>
                    <div style="font-size:12px;color:var(--text-3);margin-top:2px;">Өдрийн дараалал</div>
                    <div class="ey-streak-days">
                        @php
                            $days = ['Да','Мя','Лх','Пү','Ба','Бя','Ня'];
                            $actDates = $activityData->pluck('date')->toArray();
                        @endphp
                        @foreach($days as $i => $day)
                        @php
                            $date = now()->startOfWeek()->addDays($i)->format('Y-m-d');
                            $isDone = in_array($date, $actDates);
                            $isToday = $date === now()->format('Y-m-d');
                            $cls = $isToday ? 'today' : ($isDone ? 'done' : 'miss');
                        @endphp
                        <div class="ey-day-dot {{ $cls }}">{{ $day }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="ey-card">
            <div class="ey-card-header">
                <span class="ey-card-title">7 хоногийн динамик</span>
                @if($weeklyData->isNotEmpty())
                <span style="font-size:11px;color:var(--green);font-weight:600;">↑ Дэвшилтэй</span>
                @endif
            </div>
            <div class="ey-card-body">
                <div style="display:flex;align-items:flex-end;gap:5px;height:56px;">
                    @foreach($weeklyData as $day)
                    @php $h = max(4, round($day->avg_score * 0.56)); @endphp
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;">
                        <div style="width:100%;height:{{ $h }}px;border-radius:3px 3px 0 0;background:{{ $day->avg_score >= 80 ? 'var(--green)' : ($day->avg_score >= 60 ? 'var(--accent)' : 'var(--orange)') }};opacity:.85;"></div>
                        <div style="font-size:9px;color:var(--text-muted);font-weight:600;">{{ \Carbon\Carbon::parse($day->date)->format('d') }}</div>
                    </div>
                    @endforeach
                    @if($weeklyData->isEmpty())
                    <div style="width:100%;text-align:center;color:var(--text-muted);font-size:12px;align-self:center;">Өгөгдөл байхгүй</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── SUBJECT PERFORMANCE + WEAK TOPICS ── --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;" class="ey-mb-lg">
    <div class="ey-card">
        <div class="ey-card-header">
            <span class="ey-card-title">📊 Хичээлийн гүйцэтгэл</span>
            <a href="{{ route('exams.index') }}" style="font-size:11px;color:var(--accent);font-weight:600;">Бүгд →</a>
        </div>
        <div class="ey-card-body ey-stack">
            @forelse($subjectPerformance as $subj)
            @php
                $score = round($subj->avg_score);
                $color = $score >= 80 ? 'var(--green)' : ($score >= 60 ? 'var(--accent)' : ($score >= 40 ? 'var(--orange)' : 'var(--red)'));
                $fillClass = $score >= 80 ? 'green' : ($score >= 60 ? 'accent' : 'orange');
            @endphp
            <div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:5px;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-size:16px;">{{ $subj->icon ?? '📖' }}</span>
                        <span style="font-size:13px;font-weight:600;color:var(--brand);">{{ $subj->name_mn ?? $subj->name }}</span>
                    </div>
                    <span style="font-family:var(--font-heading);font-size:14px;font-weight:700;color:{{ $color }};">{{ $score }}%</span>
                </div>
                <div class="ey-progress ey-progress-sm">
                    <div class="ey-progress-fill {{ $fillClass }}" style="width:{{ $score }}%;"></div>
                </div>
            </div>
            @empty
            <div style="text-align:center;color:var(--text-3);font-size:13px;padding:24px;">
                Одоохондоо шалгалт өгөөгүй байна.<br>
                <a href="{{ route('exams.index') }}" class="ey-btn ey-btn-primary ey-btn-sm" style="margin-top:12px;display:inline-flex;">Эхлэх →</a>
            </div>
            @endforelse
        </div>
    </div>

    <div class="ey-card">
        <div class="ey-card-header">
            <span class="ey-card-title">⚠️ Сул сэдвүүд</span>
            <button id="ey-weak-analyze-btn" class="ey-btn ey-btn-sm" style="background:var(--accent-light);color:var(--accent);border:1px solid #c7d2fe;">🤖 AI шинжилгээ</button>
        </div>
        <div class="ey-card-body ey-stack">
            <div id="ey-weak-analysis" class="d-none"></div>
            @forelse($weakTopics as $wt)
            <div class="ey-weak-item">
                <div style="flex:1;">
                    <div style="font-size:13px;font-weight:600;color:var(--brand);">{{ $wt->topic->name_mn ?? $wt->topic->name }}</div>
                    <div style="font-size:11px;color:var(--text-3);">{{ $wt->topic->subject->name_mn ?? '' }} · {{ $wt->total_attempts }} оролдлого</div>
                    <div class="ey-progress ey-progress-sm" style="margin-top:5px;">
                        <div class="ey-progress-fill red" style="width:{{ $wt->accuracy_rate }}%;"></div>
                    </div>
                </div>
                <div class="ey-weak-pct">{{ round($wt->accuracy_rate) }}%</div>
            </div>
            @empty
            <div style="text-align:center;color:var(--text-3);font-size:13px;padding:24px;">
                🎉 Сул сэдэв байхгүй. Маш сайн!
            </div>
            @endforelse
        </div>
    </div>
</div>

{{-- ── SUBJECT GRID ── --}}
<div class="ey-card ey-mb-lg">
    <div class="ey-card-header">
        <span class="ey-card-title">📚 Хичээлүүд</span>
        <a href="{{ route('exams.index') }}" style="font-size:11px;color:var(--accent);font-weight:600;">Бүгд харах →</a>
    </div>
    <div class="ey-card-body">
        <div class="ey-subject-grid">
            @foreach([
                ['icon'=>'📐','name'=>'Математик','color'=>'#4f46e5'],
                ['icon'=>'📖','name'=>'Монгол хэл','color'=>'#059669'],
                ['icon'=>'⚡','name'=>'Физик','color'=>'#d97706'],
                ['icon'=>'🧪','name'=>'Хими','color'=>'#dc2626'],
                ['icon'=>'🌿','name'=>'Биологи','color'=>'#059669'],
                ['icon'=>'🏛️','name'=>'Түүх','color'=>'#7c3aed'],
                ['icon'=>'🌍','name'=>'Газарзүй','color'=>'#0891b2'],
                ['icon'=>'🇬🇧','name'=>'Англи хэл','color'=>'#1f2937'],
            ] as $subj)
            @php
                $perfSubj = $subjectPerformance->first(fn($s) => str_contains($s->name_mn ?? '', $subj['name']) || str_contains($s->name ?? '', $subj['name']));
                $score = $perfSubj ? round($perfSubj->avg_score) : null;
            @endphp
            <a href="{{ route('exams.index', ['subject_name' => $subj['name']]) }}" class="ey-subj-card">
                <span class="ey-subj-icon">{{ $subj['icon'] }}</span>
                <div class="ey-subj-name">{{ $subj['name'] }}</div>
                @if($score !== null)
                <div class="ey-progress ey-progress-sm" style="margin-top:7px;">
                    <div class="ey-progress-fill" style="width:{{ $score }}%;background:{{ $subj['color'] }};"></div>
                </div>
                <div class="ey-subj-score" style="color:{{ $subj['color'] }};">{{ $score }}% дундаж</div>
                @else
                <div style="margin-top:8px;font-size:11px;color:var(--text-muted);">Өгөөгүй байна</div>
                @endif
            </a>
            @endforeach
        </div>
    </div>
</div>

{{-- ── RECENT SESSIONS ── --}}
@if($recentSessions->isNotEmpty())
<div class="ey-card ey-mb-lg">
    <div class="ey-card-header">
        <span class="ey-card-title">🕐 Сүүлийн шалгалтууд</span>
        <a href="{{ route('exams.history') }}" style="font-size:11px;color:var(--accent);font-weight:600;">Бүх түүх →</a>
    </div>
    <div style="display:flex;flex-direction:column;">
        @foreach($recentSessions as $sess)
        @php
            $pct = $sess->percentage;
            $color = $pct >= 80 ? 'var(--green)' : ($pct >= 60 ? 'var(--accent)' : ($pct >= 40 ? 'var(--orange)' : 'var(--red)'));
        @endphp
        <a href="{{ route('exams.results', $sess) }}" style="display:flex;align-items:center;gap:13px;padding:13px 20px;border-bottom:.5px solid var(--border-light);text-decoration:none;transition:background var(--t);" onmouseover="this.style.background='var(--border-light)'" onmouseout="this.style.background=''">
            <div style="width:40px;height:40px;border-radius:10px;background:var(--accent-light);display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;">
                {{ $sess->exam->subject->icon ?? '📝' }}
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-size:13px;font-weight:600;color:var(--brand);" class="ey-truncate">{{ $sess->exam->title_mn ?? $sess->exam->title }}</div>
                <div style="font-size:11px;color:var(--text-3);margin-top:2px;">{{ $sess->score }}/{{ $sess->total_questions }} зөв · {{ \Carbon\Carbon::parse($sess->completed_at)->diffForHumans() }}</div>
            </div>
            <div style="text-align:right;flex-shrink:0;">
                <div style="font-family:var(--font-heading);font-size:17px;font-weight:700;color:{{ $color }};">{{ round($pct) }}%</div>
                <div style="font-size:10px;color:var(--text-muted);">+100 XP</div>
            </div>
        </a>
        @endforeach
    </div>
</div>
@endif

{{-- ── PREMIUM BANNER ── --}}
@if(!auth()->user()->isPremium())
<div class="ey-premium-banner">
    <div style="color:#818cf8;font-size:10.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;margin-bottom:10px;">✨ Хязгааргүй боломж</div>
    <h2 style="font-family:var(--font-heading);font-size:26px;font-weight:700;color:#fff;margin-bottom:8px;letter-spacing:-.02em;">Premium болж ЭЕШ-д тэнц!</h2>
    <div style="font-family:var(--font-heading);font-size:30px;font-weight:700;color:#f59e0b;margin-bottom:18px;">₮19,900<span style="font-size:14px;color:rgba(255,255,255,.35);font-weight:400;">/сар</span></div>
    <div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-bottom:22px;">
        @foreach(['∞ Хязгааргүй шалгалт','🤖 AI туслагч','📊 Дэлгэрэнгүй шинжилгээ','🎯 Хувийн төлөвлөгөө','🔥 Mock ЭЕШ шалгалт','📚 Бүх хичээл'] as $feat)
        <div style="background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.1);color:rgba(255,255,255,.7);padding:5px 14px;border-radius:999px;font-size:12px;">{{ $feat }}</div>
        @endforeach
    </div>
    <a href="{{ route('premium.index') }}" class="ey-btn ey-btn-gold ey-btn-lg" style="min-width:220px;">Premium авах ↗</a>
</div>
@endif

@endsection
