@extends('layouts.app')
@section('title','Тестийн түүх')
@section('page-title','📋 Тестийн түүх')

@section('content')
@include('student.partials.profile-header')
@include('student.partials.profile-tabs', ['active' => 'history'])

<div style="display:flex;flex-direction:column;gap:18px;">

    {{-- ═══ КОМПАКТ STATS ═══ --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;">
        @foreach([
            ['🎯', 'Нийт',    $stats['total_exams']],
            ['📈', 'Дундаж',  $stats['avg_percent'] . '%'],
            ['🏆', 'Шилдэг',  $stats['best_percent'] . '%'],
            ['⏱',  'Хугацаа', gmdate('H:i', $stats['total_time'])],
        ] as [$icon, $lbl, $val])
            <div class="card" style="padding:14px;text-align:center;">
                <div style="font-size:20px;margin-bottom:4px;">{{ $icon }}</div>
                <div style="font-size:18px;font-weight:900;color:var(--text);">{{ $val }}</div>
                <div style="font-size:11px;color:var(--text-3);">{{ $lbl }}</div>
            </div>
        @endforeach
    </div>

    {{-- ═══ ХҮСНЭГТ ═══ --}}
    <div class="card" style="overflow:hidden;">
        <div style="padding:14px 22px;border-bottom:1px solid var(--border);
                    font-size:13px;font-weight:800;color:var(--text);">
            📋 Бүх тест ({{ $sessions->count() }})
        </div>

        @if($sessions->isEmpty())
            <div style="padding:60px;text-align:center;color:var(--text-3);">
                <div style="font-size:48px;margin-bottom:12px;">📭</div>
                <div style="font-size:14px;font-weight:700;color:var(--text);margin-bottom:6px;">Тест өгөөгүй байна</div>
                <div style="font-size:12px;">Шалгалт өгсний дараа эндэх жагсаагдана</div>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="background:var(--surface);border-bottom:1px solid var(--border);">
                            <th style="text-align:left;padding:10px 16px;color:var(--text-3);font-size:11px;font-weight:700;text-transform:uppercase;">Шалгалт</th>
                            <th style="text-align:left;padding:10px 12px;color:var(--text-3);font-size:11px;font-weight:700;text-transform:uppercase;">Хичээл</th>
                            <th style="text-align:center;padding:10px 12px;color:var(--text-3);font-size:11px;font-weight:700;text-transform:uppercase;">Оноо</th>
                            <th style="text-align:center;padding:10px 12px;color:var(--text-3);font-size:11px;font-weight:700;text-transform:uppercase;">Зөв/Нийт</th>
                            <th style="text-align:center;padding:10px 12px;color:var(--text-3);font-size:11px;font-weight:700;text-transform:uppercase;">Хугацаа</th>
                            <th style="text-align:right;padding:10px 16px;color:var(--text-3);font-size:11px;font-weight:700;text-transform:uppercase;">Огноо</th>
                            <th style="padding:10px 16px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sessions as $s)
                            @php
                                $pct = round($s->percentage ?? 0);
                                $color = $pct >= 70 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
                                $grade = $pct >= 90 ? 'A' : ($pct >= 80 ? 'B' : ($pct >= 70 ? 'C' : ($pct >= 60 ? 'D' : 'F')));
                            @endphp
                            <tr style="border-bottom:1px solid var(--border-light);">
                                <td style="padding:12px 16px;">
                                    <div style="font-weight:600;color:var(--text);">{{ $s->exam->title_mn ?? $s->exam->title }}</div>
                                </td>
                                <td style="padding:12px;color:var(--text-3);">{{ $s->exam->subject->name_mn ?? '—' }}</td>
                                <td style="padding:12px;text-align:center;">
                                    <div style="display:inline-flex;align-items:center;gap:6px;">
                                        <span style="width:28px;height:28px;border-radius:7px;
                                                     display:inline-flex;align-items:center;justify-content:center;
                                                     font-size:12px;font-weight:900;
                                                     background:{{ $color }}20;color:{{ $color }};">{{ $grade }}</span>
                                        <span style="font-size:15px;font-weight:900;color:{{ $color }};">{{ $pct }}%</span>
                                    </div>
                                </td>
                                <td style="padding:12px;text-align:center;color:var(--text-2);">
                                    <strong style="color:#10b981;">{{ $s->score }}</strong>/{{ $s->total_questions }}
                                </td>
                                <td style="padding:12px;text-align:center;color:var(--text-3);font-size:12px;">
                                    {{ gmdate('i:s', $s->time_taken ?? 0) }}
                                </td>
                                <td style="padding:12px 16px;text-align:right;color:var(--text-3);font-size:11px;">
                                    {{ $s->completed_at?->format('m.d H:i') ?? '—' }}
                                    <div style="font-size:10px;">{{ $s->completed_at?->diffForHumans() }}</div>
                                </td>
                                <td style="padding:12px 16px;text-align:right;">
                                    <a href="{{ route('exams.results', $s) }}" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:11px;">📊 Үр дүн</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
