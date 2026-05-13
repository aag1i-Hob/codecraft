@extends('layouts.app')
@section('title','Профайл')
@section('page-title','👤 Профайл')

@section('content')
@include('student.partials.profile-header')
@include('student.partials.profile-tabs', ['active' => 'show'])

<div style="display:flex;flex-direction:column;gap:18px;">

    {{-- ═══ KPI КАРТУУД ═══ --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;">
        @php
            $cards = [
                ['🎯', 'Нийт тест',      $stats['total_exams'],                '',      '#6366f1'],
                ['❓', 'Нийт асуулт',     $stats['total_questions'],            '',      '#a855f7'],
                ['✅', 'Зөв хариулт',     $stats['total_correct'],              '',      '#10b981'],
                ['❌', 'Буруу хариулт',   $stats['total_wrong'],                '',      '#ef4444'],
                ['📈', 'Дундаж',         $stats['avg_percent'],                '%',     '#f59e0b'],
                ['🏆', 'Шилдэг оноо',    $stats['best_percent'],               '%',     '#fbbf24'],
                ['⏱',  'Нийт хугацаа',  gmdate('H:i', $stats['total_time']),  '',      '#06b6d4'],
            ];
        @endphp
        @foreach($cards as [$icon, $lbl, $val, $suffix, $color])
            <div class="card" style="padding:18px;border-left:3px solid {{ $color }}40;">
                <div style="font-size:22px;margin-bottom:6px;">{{ $icon }}</div>
                <div style="font-size:24px;font-weight:900;color:{{ $color }};line-height:1;">{{ $val }}{{ $suffix }}</div>
                <div style="font-size:12px;color:var(--text-3);font-weight:600;margin-top:4px;">{{ $lbl }}</div>
            </div>
        @endforeach
    </div>

    {{-- ═══ ACTIVITY CALENDAR + SUBJECT STATS ═══ --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">

        {{-- 14 хоногийн идэвх --}}
        <div class="card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">
                📅 Сүүлийн 14 хоногийн идэвх
            </div>
            <div style="display:flex;gap:6px;align-items:flex-end;flex-wrap:wrap;">
                @foreach($activityDays as $date => $cnt)
                    @php
                        $level = $cnt === 0 ? 0 : ($cnt === 1 ? 1 : ($cnt === 2 ? 2 : ($cnt === 3 ? 3 : 4)));
                        $bgs   = ['var(--border)', 'rgba(99,102,241,.25)', 'rgba(99,102,241,.5)', 'rgba(99,102,241,.8)', '#6366f1'];
                        $day   = \Carbon\Carbon::parse($date)->format('m/d');
                    @endphp
                    <div style="display:flex;flex-direction:column;align-items:center;gap:4px;"
                         title="{{ \Carbon\Carbon::parse($date)->format('Y.m.d') }}: {{ $cnt }} тест">
                        <span style="font-size:9px;color:var(--text-3);min-height:12px;">{{ $cnt > 0 ? $cnt : '' }}</span>
                        <div style="width:18px;height:18px;border-radius:4px;background:{{ $bgs[$level] }};"></div>
                        <span style="font-size:9px;color:var(--text-3);">{{ $day }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Сэдэвийн дундаж --}}
        <div class="card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">
                📚 Хичээлээр дундаж
            </div>
            @if($subjectStats->isEmpty())
                <div style="padding:24px;text-align:center;color:var(--text-3);font-size:13px;">
                    Шалгалт өгсний дараа эндэх харагдана
                </div>
            @else
                <div style="display:flex;flex-direction:column;gap:10px;">
                    @foreach($subjectStats as $name => $s)
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                                <span style="font-size:12px;color:var(--text-2);font-weight:600;">{{ $s['icon'] }} {{ $name }}</span>
                                <span style="font-size:12px;color:{{ $s['color'] }};font-weight:800;">{{ $s['avg'] }}%</span>
                            </div>
                            <div style="height:5px;background:rgba(99,102,241,.08);border-radius:99px;overflow:hidden;">
                                <div style="height:100%;width:{{ $s['avg'] }}%;background:{{ $s['color'] }};border-radius:99px;"></div>
                            </div>
                            <div style="font-size:10px;color:var(--text-3);margin-top:3px;">
                                {{ $s['count'] }} тест · Шилдэг: {{ $s['best'] }}%
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ═══ ШИЛДЭГ ТЕСТҮҮД ═══ --}}
    @if($topSessions->isNotEmpty())
        <div class="card" style="overflow:hidden;">
            <div style="padding:14px 22px;border-bottom:1px solid var(--border);
                        display:flex;align-items:center;justify-content:space-between;">
                <div style="font-size:13px;font-weight:800;color:var(--text);">🏆 Шилдэг 5 тест</div>
                <a href="{{ route('profile.history') }}" style="font-size:12px;color:#818cf8;text-decoration:none;font-weight:700;">
                    Бүгдийг харах →
                </a>
            </div>
            <div>
                @foreach($topSessions as $i => $s)
                    @php
                        $pct = round($s->percentage);
                        $color = $pct >= 70 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
                        $rankColors = ['#fbbf24', '#94a3b8', '#d97706', '#94a3b8', '#94a3b8'];
                        $rc = $rankColors[$i] ?? '#94a3b8';
                    @endphp
                    <div style="display:flex;align-items:center;gap:14px;padding:12px 22px;
                                border-bottom:1px solid var(--border-light);">
                        <div style="width:30px;height:30px;border-radius:8px;
                                    display:flex;align-items:center;justify-content:center;
                                    font-size:13px;font-weight:900;background:{{ $rc }}25;color:{{ $rc }};flex-shrink:0;">
                            {{ $i+1 }}
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:13px;font-weight:700;color:var(--text);">
                                {{ $s->exam->title_mn ?? $s->exam->title }}
                            </div>
                            <div style="font-size:11px;color:var(--text-3);margin-top:2px;">
                                {{ $s->exam->subject->name_mn ?? '' }} ·
                                {{ $s->completed_at?->format('Y.m.d') }}
                            </div>
                        </div>
                        <div style="text-align:right;flex-shrink:0;">
                            <div style="font-size:18px;font-weight:900;color:{{ $color }};">{{ $pct }}%</div>
                            <div style="font-size:10px;color:var(--text-3);">{{ $s->score }}/{{ $s->total_questions }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
