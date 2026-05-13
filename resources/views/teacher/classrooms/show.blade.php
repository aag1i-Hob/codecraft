@extends('layouts.teacher')
@section('title', $classroom->name)
@section('page-title', '🏫 ' . $classroom->name)

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

  {{-- Header stats --}}
  <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;">
    @foreach([
      ['👨‍🎓','Нийт сурагч',$stats['total'],'#6366f1'],
      ['⏳','Хүлээгдэж байгаа',$stats['pending'],'#f59e0b'],
      ['📊','Дундаж оноо',$stats['avg_score'].'%','#10b981'],
      ['🔑','Ангийн код',$classroom->code,'#8b5cf6'],
    ] as [$icon,$label,$val,$color])
    <div class="stat-card" style="text-align:center;padding:20px;">
      <div style="font-size:28px;margin-bottom:6px;">{{ $icon }}</div>
      <div style="font-size:22px;font-weight:900;color:{{ $color }};">{{ $val }}</div>
      <div style="font-size:12px;color:var(--text-3);margin-top:2px;">{{ $label }}</div>
    </div>
    @endforeach
  </div>

  <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start;">
    {{-- Students --}}
    <div>
      <div class="card" style="padding:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
          <div style="font-size:14px;font-weight:800;color:var(--text);">👨‍🎓 Сурагчид</div>
          <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <a href="{{ route('teacher.classrooms.attendance.index', $classroom) }}"
               class="ey-btn ey-btn-ghost" style="font-size:12px;padding:6px 14px;">📅 Ирц</a>
            <a href="{{ route('teacher.classrooms.progress', $classroom) }}"
               class="ey-btn ey-btn-ghost" style="font-size:12px;padding:6px 14px;">📈 Прогресс</a>
            <a href="{{ route('teacher.classrooms.analytics', $classroom) }}"
               class="ey-btn ey-btn-primary" style="font-size:12px;padding:6px 14px;">📊 Аналитик</a>
          </div>
        </div>

        {{-- Pending --}}
        @php $pending = $classroom->students->where('pivot.status','pending'); @endphp
        @if($pending->isNotEmpty())
        <div style="background:rgba(245,158,11,.06);border:1px solid rgba(245,158,11,.2);border-radius:10px;padding:14px;margin-bottom:14px;">
          <div style="font-size:12px;font-weight:800;color:#f59e0b;margin-bottom:10px;">⏳ Хүлээгдэж байгаа ({{ $pending->count() }})</div>
          @foreach($pending as $s)
          <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(245,158,11,.1);">
            <div>
              <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $s->name }}</div>
              <div style="font-size:11px;color:var(--text-3);">{{ $s->pivot->invited_email }}</div>
            </div>
            <form method="POST" action="{{ route('teacher.classrooms.students.remove', [$classroom, $s]) }}">
              @csrf @method('DELETE')
              <button type="submit" style="background:none;border:none;cursor:pointer;font-size:11px;color:rgba(239,68,68,.6);">Цуцлах</button>
            </form>
          </div>
          @endforeach
        </div>
        @endif

        {{-- Accepted --}}
        @php $accepted = $classroom->students->where('pivot.status','accepted'); @endphp
        @if($accepted->isEmpty())
        <div style="text-align:center;padding:32px;color:var(--text-3);font-size:14px;">
          Ангид сурагч байхгүй байна.<br>Имэйлээр урьж эхэлнэ үү.
        </div>
        @else
        <div style="display:flex;flex-direction:column;gap:0;">
          @foreach($accepted as $s)
          <div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--border);">
            <img src="{{ $s->avatar_url }}" style="width:38px;height:38px;border-radius:50%;flex-shrink:0;" alt="">
            <div style="flex:1;min-width:0;">
              <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $s->name }}</div>
              <div style="font-size:11px;color:var(--text-3);">{{ $s->grade ? $s->grade.'-р анги · ' : '' }}{{ $s->completed_exams ?? 0 }} шалгалт</div>
            </div>
            <div style="text-align:right;margin-right:12px;">
              <div style="font-size:15px;font-weight:800;color:{{ ($s->avg_score ?? 0) >= 70 ? '#10b981' : (($s->avg_score ?? 0) >= 50 ? '#f59e0b' : '#ef4444') }};">
                {{ $s->avg_score ? round($s->avg_score).'%' : '—' }}
              </div>
              <div style="font-size:10px;color:var(--text-3);">дундаж</div>
            </div>
            <div style="display:flex;gap:8px;">
              <a href="{{ route('teacher.students.show', $s) }}"
                 style="font-size:11px;color:#818cf8;font-weight:700;text-decoration:none;">Харах</a>
              <form method="POST" action="{{ route('teacher.classrooms.students.remove', [$classroom, $s]) }}" style="display:inline;">
                @csrf @method('DELETE')
                <button type="submit" style="background:none;border:none;cursor:pointer;font-size:11px;color:rgba(239,68,68,.5);">Хасах</button>
              </form>
            </div>
          </div>
          @endforeach
        </div>
        @endif
      </div>
    </div>

    {{-- Sidebar --}}
    <div style="display:flex;flex-direction:column;gap:14px;">
      {{-- Invite --}}
      <div class="card" style="padding:20px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:12px;">📧 Сурагч урих</div>
        <form method="POST" action="{{ route('teacher.classrooms.invite', $classroom) }}">
          @csrf
          <div style="margin-bottom:10px;">
            <textarea name="emails" rows="3" class="ey-input"
              style="width:100%;resize:none;font-size:13px;"
              placeholder="email1@gmail.com, email2@gmail.com"></textarea>
            <div style="font-size:11px;color:var(--text-3);margin-top:4px;">Таслалаар тусгаарлаж олон имэйл оруулж болно</div>
          </div>
          <button type="submit" class="ey-btn ey-btn-primary ey-btn-full">✉️ Урилга илгээх</button>
        </form>

        {{-- Код --}}
        <div style="margin-top:16px;padding:12px;background:var(--surface-2);border-radius:10px;text-align:center;border:1px dashed var(--border);">
          <div style="font-size:11px;color:var(--text-3);margin-bottom:6px;">Ангийн нэгдэх код</div>
          <div style="font-size:28px;font-weight:900;color:#6366f1;letter-spacing:4px;">{{ $classroom->code }}</div>
          <div style="font-size:11px;color:var(--text-3);margin-top:4px;">Сурагч профайл хуудаснаас кодоор нэгдэж болно</div>
        </div>
      </div>

      {{-- AI Report --}}
      @if(auth()->user()->isPremium() && $accepted->count() > 0)
      <div class="card" style="padding:20px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:8px;">🤖 AI Тайлан</div>
        <button id="ai-report-btn"
                style="width:100%;padding:10px;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;">
          AI Тайлан үүсгэх
        </button>
        <div id="ai-report-result" style="display:none;margin-top:12px;font-size:13px;color:var(--text);line-height:1.7;white-space:pre-wrap;"></div>
      </div>
      @endif

      {{-- Ангийн шалгалтууд --}}
      @php $classExams = \App\Models\Exam::where('classroom_id',$classroom->id)->with('subject')->latest()->get(); @endphp
      <div class="card" style="padding:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
          <div style="font-size:13px;font-weight:800;color:var(--text);">📋 Шалгалтууд</div>
          <a href="{{ route('teacher.exams.create') }}?classroom_id={{ $classroom->id }}"
             class="ey-btn ey-btn-primary" style="font-size:11px;padding:5px 12px;">+ Шалгалт нэмэх</a>
        </div>
        @forelse($classExams as $ex)
        <div style="padding:10px 12px;border-radius:8px;background:var(--surface-2);border:1px solid var(--border);margin-bottom:8px;">
          <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $ex->title_mn }}</div>
          <div style="font-size:11px;color:var(--text-3);margin-top:3px;">
            {{ $ex->subject->name_mn ?? '' }} · {{ $ex->total_questions }} асуулт · {{ $ex->duration_minutes }} мин
            <span style="color:{{ $ex->is_active?'#10b981':'#ef4444' }};font-weight:700;margin-left:6px;">
              {{ $ex->is_active?'✅ Идэвхтэй':'⛔ Идэвхгүй' }}
            </span>
          </div>
        </div>
        @empty
        <div style="text-align:center;padding:20px;font-size:13px;color:var(--text-3);">Шалгалт байхгүй</div>
        @endforelse
      </div>

      {{-- Danger zone --}}
      <div class="card" style="padding:16px;border-color:rgba(239,68,68,.2);">
        <div style="font-size:12px;font-weight:800;color:rgba(239,68,68,.7);margin-bottom:10px;">⚠️ Аюултай бүс</div>
        <form method="POST" action="{{ route('teacher.classrooms.destroy', $classroom) }}"
              onsubmit="return confirm('Ангийг устгах уу? Бүх сурагч хасагдана.')">
          @csrf @method('DELETE')
          <button type="submit" class="ey-btn ey-btn-full" style="background:rgba(239,68,68,.1);color:#f87171;border-color:rgba(239,68,68,.2);font-size:12px;">
            🗑 Анги устгах
          </button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function(){
  var btn = document.getElementById('ai-report-btn');
  if (!btn) return;
  var BASE = (function(){
    var p = window.location.pathname;
    var idx = p.indexOf('/teacher/');
    return idx !== -1 ? window.location.origin + p.substring(0, idx) : window.location.origin;
  })();
  var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  btn.addEventListener('click', function(){
    btn.disabled = true; btn.textContent = '⏳ Боловсруулж байна...';
    fetch(BASE + '/teacher/classrooms/{{ $classroom->id }}/ai-report', {
      method: 'POST',
      headers: {'X-CSRF-TOKEN':CSRF,'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
      btn.disabled = false; btn.textContent = '🔄 Дахин үүсгэх';
      var res = document.getElementById('ai-report-result');
      res.textContent = d.report || 'Тайлан үүсгэж чадсангүй.';
      res.style.display = 'block';
    })
    .catch(function(){
      btn.disabled = false; btn.textContent = 'AI Тайлан үүсгэх';
    });
  });
})();
</script>
@endpush
