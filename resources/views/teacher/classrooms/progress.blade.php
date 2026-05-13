@extends('layouts.teacher')
@section('title', $classroom->name . ' — Ахиц дэвшил')
@section('page-title', '📈 ' . $classroom->name . ' — Ахиц дэвшил')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;max-width:1100px;">

    {{-- Week trend chart --}}
    @if($weeklyTrend->isNotEmpty())
    <div class="ey-card" style="padding:20px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:16px;">📅 Долоо хоногийн идэвхи (сүүлийн 4 долоо хоног)</div>
        <div style="display:flex;align-items:flex-end;gap:8px;height:100px;">
            @foreach($weeklyTrend as $w)
            @php $h = max(6, ($w->sessions / max(1, $weeklyTrend->max('sessions'))) * 90); @endphp
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;">
                <div style="font-size:10px;color:var(--text-3);">{{ $w->sessions }}</div>
                <div style="width:100%;height:{{ $h }}px;background:linear-gradient(to top,#6366f1,#a855f7);border-radius:4px 4px 0 0;opacity:.8;"></div>
                <div style="font-size:9px;color:var(--text-3);">{{ $w->yw }}</div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Exam results --}}
    @if($examResults->isNotEmpty())
    <div class="ey-card" style="padding:20px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">📋 Ангийн шалгалтын дүн</div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="background:var(--surface);border-bottom:1px solid var(--border);">
                        <th style="padding:9px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);">Шалгалт</th>
                        <th style="padding:9px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);">Оролдлого</th>
                        <th style="padding:9px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);">Дундаж</th>
                        <th style="padding:9px 14px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);">Харах</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($examResults as $ex)
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px 14px;font-weight:600;color:var(--text);">{{ $ex->title_mn }}</td>
                        <td style="padding:10px 12px;text-align:center;color:var(--text-3);">{{ $ex->attempt_count }}</td>
                        <td style="padding:10px 12px;text-align:center;">
                            @if($ex->avg_score !== null)
                            <span style="font-weight:700;color:{{ $ex->avg_score>=60?'#10b981':'#ef4444' }};">{{ round($ex->avg_score) }}%</span>
                            @else<span style="color:var(--text-3);">—</span>@endif
                        </td>
                        <td style="padding:10px 14px;text-align:right;">
                            <a href="{{ route('teacher.exams.show', $ex) }}" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:11px;">Дэлгэрэнгүй →</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Weak topics --}}
    @if($weakTopics->isNotEmpty())
    <div class="ey-card" style="padding:20px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">⚠️ Ангийн хүнд сэдвүүд</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;">
            @foreach($weakTopics as $wt)
            <div style="padding:12px 14px;background:rgba(239,68,68,.05);border:1px solid rgba(239,68,68,.12);border-radius:10px;">
                <div style="font-size:12px;font-weight:700;color:var(--text);">{{ $wt->topic->name_mn ?? '—' }}</div>
                <div style="font-size:10px;color:var(--text-3);margin-top:2px;">{{ $wt->topic->subject->name_mn ?? '' }}</div>
                <div style="display:flex;justify-content:space-between;margin-top:8px;">
                    <span style="font-size:11px;color:var(--text-3);">{{ $wt->student_count }} сурагч</span>
                    <span style="font-size:13px;font-weight:800;color:#ef4444;">{{ round($wt->avg_accuracy) }}%</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Student table --}}
    <div class="ey-card">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:13px;font-weight:800;color:var(--text);">👥 Сурагчдын дэлгэрэнгүй ахиц</div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="background:var(--surface);border-bottom:1px solid var(--border);">
                        <th style="padding:9px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Сурагч</th>
                        <th style="padding:9px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Шалгалт</th>
                        <th style="padding:9px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Дундаж</th>
                        <th style="padding:9px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">XP</th>
                        <th style="padding:9px 16px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Дэлгэрэнгүй</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $i => $s)
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:11px 16px;">
                            <div style="display:flex;align-items:center;gap:10px;">
                                <span style="font-size:11px;font-weight:700;color:var(--text-3);min-width:20px;">{{ $i+1 }}</span>
                                <img src="{{ $s->avatar_url }}" style="width:30px;height:30px;border-radius:50%;flex-shrink:0;" alt="">
                                <div>
                                    <div style="font-weight:600;color:var(--text);">{{ $s->name }}</div>
                                    <div style="font-size:10px;color:var(--text-3);">{{ $s->school ?? '' }}</div>
                                </div>
                            </div>
                        </td>
                        <td style="padding:11px 12px;text-align:center;color:var(--text-3);">{{ $s->completed_exams }}</td>
                        <td style="padding:11px 12px;text-align:center;">
                            @if($s->avg_score !== null)
                                <span style="font-weight:700;color:{{ $s->avg_score>=60?'#10b981':'#ef4444' }};">{{ round($s->avg_score) }}%</span>
                            @else<span style="color:var(--text-3);">—</span>@endif
                        </td>
                        <td style="padding:11px 12px;text-align:center;font-weight:700;color:#f59e0b;">{{ number_format($s->xp_points) }}</td>
                        <td style="padding:11px 16px;text-align:right;">
                            <a href="{{ route('teacher.students.progress', $s) }}" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:11px;">Тайлан →</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" style="padding:40px;text-align:center;color:var(--text-3);">Сурагч байхгүй байна</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <a href="{{ route('teacher.classrooms.show', $classroom) }}" class="ey-btn ey-btn-ghost">← Ангид буцах</a>
    </div>
</div>
@endsection
