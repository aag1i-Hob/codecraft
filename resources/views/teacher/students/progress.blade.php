@extends('layouts.teacher')
@section('title', $user->name . ' — Ахиц дэвшил')
@section('page-title', '📈 ' . $user->name . ' — Ахиц дэвшил')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;max-width:1100px;">

    {{-- Student info card --}}
    <div class="ey-card" style="padding:20px;">
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
            <img src="{{ $user->avatar_url }}" style="width:60px;height:60px;border-radius:50%;border:2px solid var(--border);flex-shrink:0;" alt="">
            <div style="flex:1;">
                <div style="font-size:17px;font-weight:900;color:var(--text);">{{ $user->name }}</div>
                <div style="font-size:12px;color:var(--text-3);margin-top:3px;">{{ $user->email }}</div>
                <div style="display:flex;gap:8px;margin-top:6px;flex-wrap:wrap;">
                    @if($user->school)<span style="font-size:11px;padding:2px 8px;border-radius:99px;background:var(--surface-2);color:var(--text-3);">🏫 {{ $user->school }}</span>@endif
                    @if($user->grade)<span style="font-size:11px;padding:2px 8px;border-radius:99px;background:var(--surface-2);color:var(--text-3);">{{ $user->grade }}-р анги</span>@endif
                </div>
            </div>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;min-width:240px;">
                @foreach([['🏆','XP',number_format($user->xp_points),'#f59e0b'],['⭐','Lv','Lv.'.$user->level,'#8b5cf6'],['📋','Шалгалт',$scoreTrend->count(),'#6366f1']] as [$icon,$label,$val,$color])
                <div style="text-align:center;padding:12px;background:var(--surface);border-radius:10px;border:1px solid var(--border);">
                    <div style="font-size:18px;">{{ $icon }}</div>
                    <div style="font-size:15px;font-weight:900;color:{{ $color }};margin-top:4px;">{{ $val }}</div>
                    <div style="font-size:10px;color:var(--text-3);">{{ $label }}</div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

        {{-- Score trend --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">📈 Оноо өөрчлөлт</div>
            @if($scoreTrend->isEmpty())
                <div style="text-align:center;padding:28px;color:var(--text-3);">Шалгалтын мэдээлэл байхгүй</div>
            @else
            <div style="display:flex;align-items:flex-end;gap:3px;height:80px;">
                @foreach($scoreTrend as $s)
                @php $h = max(4, ($s->percentage/100)*72); $c=$s->percentage>=60?'#10b981':'#ef4444'; @endphp
                <div title="{{ $s->exam->subject->name_mn??'' }}: {{ $s->percentage }}%" style="flex:1;height:{{ $h }}px;background:{{ $c }};border-radius:3px 3px 0 0;opacity:.7;transition:opacity .15s;cursor:pointer;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.7"></div>
                @endforeach
            </div>
            <div style="display:flex;justify-content:space-between;margin-top:5px;font-size:10px;color:var(--text-3);">
                <span>Хуучин</span><span>Сүүлийн</span>
            </div>
            @endif
        </div>

        {{-- Subject accuracy --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">📚 Хичээл тус бүрийн зөвшил</div>
            @forelse($subjectAccuracy as $s)
            <div style="margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
                    <span style="font-size:12px;color:var(--text);">{{ $s->name_mn }}</span>
                    <span style="font-size:12px;font-weight:700;color:{{ $s->accuracy>=60?'#10b981':'#ef4444' }};">{{ round($s->accuracy) }}%</span>
                </div>
                <div style="height:6px;background:var(--border);border-radius:3px;overflow:hidden;">
                    <div style="width:{{ min(100,$s->accuracy) }}%;height:100%;background:{{ $s->color??'#6366f1' }};border-radius:3px;"></div>
                </div>
            </div>
            @empty
            <div style="text-align:center;padding:28px;color:var(--text-3);font-size:13px;">Мэдээлэл байхгүй</div>
            @endforelse
        </div>

        {{-- Weak topics --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">⚠️ Хүнд сэдвүүд</div>
            @forelse($weakTopics as $wt)
            <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 10px;border-radius:8px;background:rgba(239,68,68,.05);border:1px solid rgba(239,68,68,.1);margin-bottom:6px;">
                <div>
                    <div style="font-size:12px;font-weight:600;color:var(--text);">{{ $wt->topic->name_mn ?? '—' }}</div>
                    <div style="font-size:10px;color:var(--text-3);">{{ $wt->topic->subject->name_mn ?? '' }}</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:13px;font-weight:800;color:#ef4444;">{{ round($wt->accuracy_rate) }}%</div>
                    <div style="font-size:10px;color:var(--text-3);">{{ $wt->attempts_count }} удаа</div>
                </div>
            </div>
            @empty
            <div style="text-align:center;padding:28px;color:var(--text-3);">Хүнд сэдэв алга ✅</div>
            @endforelse
        </div>

        {{-- XP History --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">⚡ XP Түүх</div>
            @forelse($xpHistory as $xp)
            <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid var(--border-light);">
                <span style="font-size:12px;color:var(--text-3);">{{ $xp->reason }}</span>
                <div style="text-align:right;">
                    <span style="font-size:13px;font-weight:700;color:#f59e0b;">+{{ $xp->amount }}</span>
                    <div style="font-size:10px;color:var(--text-3);">{{ $xp->created_at->diffForHumans() }}</div>
                </div>
            </div>
            @empty
            <div style="text-align:center;padding:28px;color:var(--text-3);">XP олгогдоогүй байна</div>
            @endforelse
        </div>
    </div>

    {{-- Classroom exam results --}}
    @if($classroomExams->isNotEmpty())
    <div class="ey-card">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:13px;font-weight:800;color:var(--text);">📋 Ангийн шалгалтын дүн</div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="background:var(--surface);border-bottom:1px solid var(--border);">
                        <th style="padding:9px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);">Шалгалт</th>
                        <th style="padding:9px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);">Оноо</th>
                        <th style="padding:9px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);">Зөв/Нийт</th>
                        <th style="padding:9px 16px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);">Огноо</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($classroomExams as $s)
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px 16px;font-weight:600;color:var(--text);">{{ $s->exam->title_mn ?? '—' }}</td>
                        <td style="padding:10px 12px;text-align:center;font-weight:800;color:{{ $s->percentage>=60?'#10b981':'#ef4444' }};">{{ $s->percentage }}%</td>
                        <td style="padding:10px 12px;text-align:center;color:var(--text-3);">{{ $s->score }}/{{ $s->total_questions }}</td>
                        <td style="padding:10px 16px;text-align:right;font-size:11px;color:var(--text-3);">{{ $s->completed_at?->format('Y.m.d H:i') ?? '' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div>
        <a href="{{ route('teacher.students.show', $user) }}" class="ey-btn ey-btn-ghost">← Сурагч руу буцах</a>
    </div>
</div>
@endsection
