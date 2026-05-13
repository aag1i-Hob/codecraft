@extends('layouts.teacher')
@section('title', $classroom->name . ' — Аналитик')
@section('page-title', '📊 ' . $classroom->name . ' — Аналитик')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

  <div style="display:flex;align-items:center;gap:12px;margin-bottom:4px;">
    <a href="{{ route('teacher.classrooms.show', $classroom) }}" class="ey-btn ey-btn-ghost" style="font-size:12px;">← Буцах</a>
    <span style="font-size:13px;color:var(--text-3);">{{ $students->count() }} сурагч</span>
  </div>

  {{-- Subject stats --}}
  @if($subjectStats->isNotEmpty())
  <div class="card" style="padding:20px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:16px;">📚 Хичээл тус бүрийн дундаж</div>
    <div style="display:flex;flex-direction:column;gap:10px;">
      @foreach($subjectStats as $s)
      @php $pct = round($s->avg_score); $color = $pct>=70?'#10b981':($pct>=50?'#f59e0b':'#ef4444'); @endphp
      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
          <span style="font-size:13px;font-weight:700;color:var(--text);">{{ $s->name_mn }}</span>
          <div style="display:flex;align-items:center;gap:16px;">
            <span style="font-size:11px;color:var(--text-3);">{{ $s->total }} шалгалт · {{ $s->min_score }}%–{{ $s->max_score }}%</span>
            <span style="font-size:15px;font-weight:900;color:{{ $color }};">{{ $pct }}%</span>
          </div>
        </div>
        <div style="height:7px;background:var(--border-light);border-radius:99px;overflow:hidden;">
          <div style="height:100%;width:{{ $pct }}%;background:{{ $color }};border-radius:99px;transition:width .6s;"></div>
        </div>
      </div>
      @endforeach
    </div>
  </div>
  @endif

  {{-- Weak topics --}}
  @if($weakTopics->isNotEmpty())
  <div class="card" style="padding:20px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:4px;">⚠️ Ангийн сул сэдвүүд</div>
    <div style="font-size:12px;color:var(--text-3);margin-bottom:16px;">60%-аас доош дундаж оноотой сэдвүүд</div>
    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;">
      @foreach($weakTopics as $wt)
      @php $acc = round($wt->avg_accuracy); @endphp
      <div style="padding:14px 16px;background:rgba(239,68,68,.05);border:1px solid rgba(239,68,68,.12);border-radius:10px;">
        <div style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:4px;">{{ $wt->topic->name_mn }}</div>
        <div style="font-size:11px;color:var(--text-3);margin-bottom:8px;">{{ $wt->topic->subject->name_mn ?? '' }} · {{ $wt->student_count }} сурагч</div>
        <div style="display:flex;align-items:center;justify-content:space-between;">
          <div style="height:5px;flex:1;background:var(--border-light);border-radius:99px;overflow:hidden;margin-right:10px;">
            <div style="height:100%;width:{{ $acc }}%;background:#ef4444;border-radius:99px;"></div>
          </div>
          <span style="font-size:13px;font-weight:900;color:#ef4444;">{{ $acc }}%</span>
        </div>
      </div>
      @endforeach
    </div>
  </div>
  @endif

  {{-- Students ranking --}}
  <div class="card" style="padding:20px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:16px;">🏆 Сурагчдын жагсаалт</div>
    <div style="display:flex;flex-direction:column;gap:0;">
      @foreach($students as $i => $s)
      @php $avg = round($s->avg_score ?? 0); $color = $avg>=70?'#10b981':($avg>=50?'#f59e0b':'#ef4444'); @endphp
      <div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--border);">
        <div style="width:28px;text-align:center;font-size:14px;font-weight:900;color:{{ ['#f59e0b','#94a3b8','#c97c45'][min($i,2)] ?? 'var(--text-3)' }};">
          {{ $i === 0 ? '🥇' : ($i === 1 ? '🥈' : ($i === 2 ? '🥉' : $i+1)) }}
        </div>
        <img src="{{ $s->avatar_url }}" style="width:36px;height:36px;border-radius:50%;" alt="">
        <div style="flex:1;">
          <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $s->name }}</div>
          <div style="font-size:11px;color:var(--text-3);">{{ $s->completed_exams ?? 0 }} шалгалт · {{ number_format($s->xp_points ?? 0) }} XP</div>
        </div>
        <div style="text-align:right;">
          <div style="font-size:16px;font-weight:900;color:{{ $color }};">{{ $avg > 0 ? $avg.'%' : '—' }}</div>
        </div>
        <a href="{{ route('teacher.students.show', $s) }}" style="font-size:11px;color:#818cf8;font-weight:700;text-decoration:none;">Харах</a>
      </div>
      @endforeach
    </div>
  </div>
</div>
@endsection
