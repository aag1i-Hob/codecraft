@extends('layouts.teacher')
@section('title', 'Learning Analytics')
@section('page-title', '🧠 Learning Analytics')
@section('page-subtitle', 'Сурагчдын суралцах хэв маягийн дэлгэрэнгүй шинжилгээ')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;max-width:1200px;">

    {{-- Period filter --}}
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        @foreach(['7'=>'7 хоног','14'=>'14 хоног','30'=>'30 хоног','90'=>'3 сар'] as $days=>$label)
        <a href="{{ route('teacher.learning-analytics', ['period'=>$days]) }}"
           class="ey-btn ey-btn-sm {{ $period==$days ? 'ey-btn-primary' : 'ey-btn-ghost' }}">{{ $label }}</a>
        @endforeach
        <span style="margin-left:auto;font-size:12px;color:var(--text-3);">Нийт {{ $myStudentIds->count() }} сурагч</span>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

        {{-- Time-of-day heatmap --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:4px;">🕐 Хэдэн цагт суралцдаг вэ?</div>
            <div style="font-size:11px;color:var(--text-3);margin-bottom:14px;">Шалгалт өгсөн цаг (0–23)</div>
            @if($hourlyActivity->isNotEmpty())
            <div style="display:flex;align-items:flex-end;gap:3px;height:80px;">
                @php $maxH = $hourlyActivity->max('count') ?: 1; @endphp
                @for($h=0; $h<24; $h++)
                @php $data = $hourlyActivity->firstWhere('hour', $h); $cnt = $data->count ?? 0; $ht = $cnt > 0 ? max(4, ($cnt/$maxH)*72) : 2; @endphp
                <div title="{{ $h }}:00 — {{ $cnt }} тест" style="flex:1;height:{{ $ht }}px;background:{{ $cnt>0 ? 'linear-gradient(to top,#6366f1,#a855f7)' : 'var(--border)' }};border-radius:2px 2px 0 0;opacity:{{ $cnt>0 ? .8 : .3 }};transition:opacity .15s;cursor:pointer;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity={{ $cnt>0 ? .8 : .3 }}"></div>
                @endfor
            </div>
            <div style="display:flex;justify-content:space-between;margin-top:4px;font-size:10px;color:var(--text-3);">
                <span>Шөнө дунд</span><span>Өглөө</span><span>Өдөр</span><span>Орой</span>
            </div>
            @php
                $peakHour = $hourlyActivity->sortByDesc('count')->first();
            @endphp
            @if($peakHour)
            <div style="margin-top:10px;padding:10px;background:rgba(99,102,241,.06);border-radius:8px;font-size:12px;color:var(--text-3);">
                📌 Хамгийн идэвхтэй цаг: <strong style="color:#6366f1;">{{ $peakHour->hour }}:00–{{ $peakHour->hour+1 }}:00</strong> ({{ $peakHour->count }} тест)
            </div>
            @endif
            @else
            <div style="text-align:center;padding:28px;color:var(--text-3);">Мэдээлэл байхгүй</div>
            @endif
        </div>

        {{-- Day of week --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:4px;">📅 Долоо хоногийн хуваарь</div>
            <div style="font-size:11px;color:var(--text-3);margin-bottom:14px;">Аль өдөр хамгийн идэвхтэй байдаг вэ</div>
            @php
                $dowLabels = [1=>'Ня',2=>'Да',3=>'Мя',4=>'Лх',5=>'Пү',6=>'Ба',7=>'Бя'];
                $maxDow = $weekdayActivity->max('sessions') ?: 1;
            @endphp
            @if($weekdayActivity->isNotEmpty())
            <div style="display:flex;align-items:flex-end;gap:8px;height:80px;">
                @for($d=1; $d<=7; $d++)
                @php $data = $weekdayActivity->firstWhere('dow', $d); $cnt = $data->sessions ?? 0; $ht = $cnt>0 ? max(6, ($cnt/$maxDow)*72) : 4; @endphp
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;">
                    <span style="font-size:9px;color:var(--text-3);">{{ $cnt }}</span>
                    <div title="{{ $dowLabels[$d] }}: {{ $cnt }} тест" style="width:100%;height:{{ $ht }}px;background:{{ $cnt>0 ? 'linear-gradient(to top,#10b981,#34d399)' : 'var(--border)' }};border-radius:4px 4px 0 0;opacity:.8;"></div>
                    <span style="font-size:10px;color:{{ in_array($d,[1,7])?'#f59e0b':'var(--text-3)' }};">{{ $dowLabels[$d] }}</span>
                </div>
                @endfor
            </div>
            @else
            <div style="text-align:center;padding:28px;color:var(--text-3);">Мэдээлэл байхгүй</div>
            @endif
        </div>
    </div>

    {{-- Score distribution --}}
    <div class="ey-card" style="padding:20px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">📊 Оноогийн тархалт</div>
        <div style="display:flex;align-items:flex-end;gap:8px;height:80px;">
            @php $maxScore = $scoreDistribution->max('count') ?: 1; @endphp
            @foreach($scoreDistribution as $i => $bin)
            @php
                $ht = $bin['count'] > 0 ? max(4, ($bin['count']/$maxScore)*72) : 2;
                $color = $i >= 7 ? '#10b981' : ($i >= 5 ? '#f59e0b' : '#ef4444');
            @endphp
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;">
                <span style="font-size:9px;color:var(--text-3);">{{ $bin['count'] }}</span>
                <div title="{{ $bin['range'] }}%: {{ $bin['count'] }} сурагч" style="width:100%;height:{{ $ht }}px;background:{{ $color }};border-radius:4px 4px 0 0;opacity:.75;"></div>
                <span style="font-size:9px;color:var(--text-3);">{{ $bin['range'] }}</span>
            </div>
            @endforeach
        </div>
        <div style="display:flex;gap:16px;margin-top:10px;font-size:11px;color:var(--text-3);">
            <span><span style="color:#ef4444;font-weight:700;">●</span> 0–49% (доогуур)</span>
            <span><span style="color:#f59e0b;font-weight:700;">●</span> 50–69% (дунд)</span>
            <span><span style="color:#10b981;font-weight:700;">●</span> 70–100% (сайн)</span>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

        {{-- Retention --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">🔄 Долоо хоногийн идэвхтэй сурагч</div>
            @foreach($retentionWeeks as $week)
            @php $pct = $week['total'] > 0 ? round($week['active']/$week['total']*100) : 0; @endphp
            <div style="margin-bottom:12px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                    <span style="font-size:12px;color:var(--text);">{{ $week['week'] }}</span>
                    <span style="font-size:12px;font-weight:700;color:{{ $pct>=50?'#10b981':'#ef4444' }};">{{ $week['active'] }}/{{ $week['total'] }} · {{ $pct }}%</span>
                </div>
                <div style="height:8px;background:var(--border);border-radius:4px;overflow:hidden;">
                    <div style="width:{{ $pct }}%;height:100%;background:{{ $pct>=50?'#10b981':'#ef4444' }};border-radius:4px;transition:width .5s;"></div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Subject performance --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">📚 Хичээл тус бүрийн гүйцэтгэл</div>
            @forelse($subjectPerformance as $sp)
            <div style="margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
                    <span style="font-size:12px;color:var(--text);">{{ $sp->name_mn }}</span>
                    <span style="font-size:12px;font-weight:700;color:{{ $sp->accuracy>=60?'#10b981':'#ef4444' }};">{{ round($sp->accuracy) }}%</span>
                </div>
                <div style="height:6px;background:var(--border);border-radius:3px;overflow:hidden;">
                    <div style="width:{{ min(100,$sp->accuracy) }}%;height:100%;background:{{ $sp->color??'#6366f1' }};border-radius:3px;"></div>
                </div>
                <div style="font-size:10px;color:var(--text-3);margin-top:2px;">{{ $sp->student_count }} сурагч · {{ number_format($sp->attempts) }} хариулт</div>
            </div>
            @empty
            <div style="text-align:center;padding:28px;color:var(--text-3);">Мэдээлэл байхгүй</div>
            @endforelse
        </div>
    </div>

    {{-- Top improvers --}}
    @if($improvements->isNotEmpty())
    <div class="ey-card" style="padding:20px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">🚀 Хамгийн их дэвшил гаргасан сурагчид</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;">
            @foreach($improvements as $s)
            <div style="padding:14px;border-radius:12px;border:1px solid {{ $s->improvement>0?'rgba(16,185,129,.2)':'rgba(239,68,68,.15)' }};background:{{ $s->improvement>0?'rgba(16,185,129,.05)':'rgba(239,68,68,.04)' }};">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                    <img src="{{ $s->avatar_url }}" style="width:32px;height:32px;border-radius:50%;" alt="">
                    <div>
                        <div style="font-size:12px;font-weight:700;color:var(--text);">{{ $s->name }}</div>
                        <div style="font-size:10px;color:var(--text-3);">{{ $s->completed_exams }} тест</div>
                    </div>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text-3);">
                    <span>{{ $s->first_avg }}% → {{ $s->last_avg }}%</span>
                    <span style="font-weight:800;color:{{ $s->improvement>0?'#10b981':'#ef4444' }};">{{ $s->improvement>0?'+':'' }}{{ $s->improvement }}%</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>
@endsection
