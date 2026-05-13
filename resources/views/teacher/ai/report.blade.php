@extends('layouts.teacher')
@section('title','AI Тайлан')
@section('page-title','🤖 AI Тайлан')

@push('styles')
<style>
.stat-box { background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:16px;text-align:center; }
.prog-bar { height:7px;background:var(--border-light);border-radius:99px;overflow:hidden;margin-top:6px; }
.prog-fill { height:100%;border-radius:99px;transition:width .6s; }
</style>
@endpush

@section('content')
<div style="max-width:900px;display:flex;flex-direction:column;gap:20px;">

  {{-- Анги сонгох --}}
  <div class="card" style="padding:24px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:16px;">🏫 Анги сонгох</div>
    @if($classrooms->isEmpty())
      <div style="text-align:center;padding:32px;color:var(--text-3);">
        <div style="font-size:32px;margin-bottom:8px;">🏫</div>
        Анги байхгүй байна. <a href="{{ route('teacher.classrooms.create') }}" style="color:#10b981;">Анги үүсгэх →</a>
      </div>
    @else
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:10px;margin-bottom:16px;">
      @foreach($classrooms as $cls)
      <button class="cls-btn" data-id="{{ $cls->id }}"
              style="padding:14px;border-radius:12px;border:1.5px solid var(--border);
                     background:var(--surface-2);cursor:pointer;text-align:left;transition:all .15s;font-family:inherit;">
        <div style="font-size:20px;margin-bottom:6px;">🏫</div>
        <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $cls->name }}</div>
      </button>
      @endforeach
    </div>
    <button id="run-btn" disabled
            style="padding:12px 28px;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;
                   font-weight:800;font-size:14px;border:none;border-radius:12px;cursor:pointer;opacity:.4;transition:all .2s;">
      🤖 Тайлан гаргах
    </button>
    @endif
  </div>

  {{-- Loading --}}
  <div id="loading" style="display:none;" class="card">
    <div style="text-align:center;padding:48px;">
      <div style="font-size:48px;margin-bottom:12px;">🤖</div>
      <div style="font-size:17px;font-weight:700;color:var(--text);">AI тайлан боловсруулж байна...</div>
      <div style="font-size:13px;color:var(--text-3);margin-top:6px;">Хэдэн секунд хүлээнэ үү</div>
    </div>
  </div>

  {{-- Result --}}
  <div id="result-wrap" style="display:none;flex-direction:column;gap:16px;">

    {{-- Stats --}}
    <div id="stats-row" style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;"></div>

    {{-- Subject stats --}}
    <div id="subject-wrap" class="card" style="padding:20px;display:none;">
      <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📚 Хичээл тус бүрийн дундаж</div>
      <div id="subject-list"></div>
    </div>

    {{-- Weak topics --}}
    <div id="weak-wrap" class="card" style="padding:20px;display:none;">
      <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:4px;">⚠️ Сул сэдвүүд</div>
      <div style="font-size:12px;color:var(--text-3);margin-bottom:14px;">60%-аас доош дундаж оноотой</div>
      <div id="weak-list" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;"></div>
    </div>

    {{-- Students --}}
    <div id="student-wrap" class="card" style="padding:20px;display:none;">
      <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">🏆 Сурагчдын жагсаалт</div>
      <div id="student-list"></div>
    </div>

    {{-- AI Advice --}}
    <div id="ai-wrap" style="background:linear-gradient(135deg,rgba(99,102,241,.08),rgba(124,58,237,.04));
                              border:1.5px solid rgba(99,102,241,.2);border-radius:14px;padding:24px;display:none;">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;">
        <span style="font-size:24px;">🤖</span>
        <div style="font-size:15px;font-weight:800;color:var(--text);">AI Зөвлөгөө</div>
      </div>
      <pre id="ai-text" style="white-space:pre-wrap;font-family:inherit;font-size:14px;color:var(--text);line-height:1.8;"></pre>
    </div>
  </div>

</div>
@endsection

@push('scripts')
<script>
(function(){
  var BASE = (function(){
    var p = window.location.pathname, idx = p.indexOf('/teacher/');
    return idx !== -1 ? window.location.origin + p.substring(0, idx) : window.location.origin;
  })();
  var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  var selectedId = null;

  document.querySelectorAll('.cls-btn').forEach(function(btn){
    btn.addEventListener('click', function(){
      document.querySelectorAll('.cls-btn').forEach(function(b){
        b.style.borderColor='var(--border)'; b.style.background='var(--surface-2)';
      });
      this.style.borderColor='rgba(16,185,129,.5)';
      this.style.background='rgba(16,185,129,.06)';
      selectedId = this.dataset.id;
      var rb = document.getElementById('run-btn');
      rb.disabled = false; rb.style.opacity = '1';
    });
  });

  document.getElementById('run-btn').addEventListener('click', function(){
    if (!selectedId) return;
    this.disabled = true;
    document.getElementById('loading').style.display = 'block';
    document.getElementById('result-wrap').style.display = 'none';

    fetch(BASE + '/teacher/ai/classroom-report', {
      method: 'POST',
      headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
      body: JSON.stringify({classroom_id: selectedId}),
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
      document.getElementById('loading').style.display = 'none';
      document.getElementById('run-btn').disabled = false;
      document.getElementById('run-btn').style.opacity = '1';

      if (!d.success) { alert(d.message || 'Алдаа гарлаа.'); return; }

      // Stats
      var avgColor = d.avg_score>=70?'#10b981':(d.avg_score>=50?'#f59e0b':'#ef4444');
      document.getElementById('stats-row').innerHTML =
        stat('👨‍🎓','Сурагч',d.student_count,'#6366f1')+
        stat('📋','Шалгалт',d.total_exams,'#8b5cf6')+
        stat('📊','Дундаж оноо',d.avg_score+'%',avgColor)+
        stat('⚠️','Сул сэдэв',(d.weak_topics||[]).length,'#f59e0b');

      // Subjects
      if (d.subject_stats && d.subject_stats.length) {
        var sh = d.subject_stats.map(function(s){
          var avg = Math.round(s.avg_score);
          var c = avg>=70?'#10b981':(avg>=50?'#f59e0b':'#ef4444');
          return '<div style="margin-bottom:12px;">'
            +'<div style="display:flex;justify-content:space-between;margin-bottom:4px;">'
            +'<span style="font-size:13px;font-weight:600;color:var(--text);">'+s.name_mn+'</span>'
            +'<span style="font-size:14px;font-weight:800;color:'+c+';">'+avg+'%</span></div>'
            +'<div class="prog-bar"><div class="prog-fill" style="width:'+avg+'%;background:'+c+';"></div></div></div>';
        }).join('');
        document.getElementById('subject-list').innerHTML = sh;
        document.getElementById('subject-wrap').style.display = 'block';
      }

      // Weak topics
      if (d.weak_topics && d.weak_topics.length) {
        document.getElementById('weak-list').innerHTML = d.weak_topics.map(function(w){
          return '<div style="padding:12px 14px;background:rgba(239,68,68,.05);border:1px solid rgba(239,68,68,.12);border-radius:10px;">'
            +'<div style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:2px;">'+w.name+'</div>'
            +'<div style="font-size:11px;color:var(--text-3);margin-bottom:6px;">'+w.subject+' · '+w.student_count+' сурагч</div>'
            +'<div style="display:flex;align-items:center;gap:8px;">'
            +'<div class="prog-bar" style="flex:1;"><div class="prog-fill" style="width:'+w.avg_accuracy+'%;background:#ef4444;"></div></div>'
            +'<span style="font-size:12px;font-weight:800;color:#ef4444;">'+w.avg_accuracy+'%</span></div></div>';
        }).join('');
        document.getElementById('weak-wrap').style.display = 'block';
      }

      // Students
      if (d.students && d.students.length) {
        document.getElementById('student-list').innerHTML = d.students.map(function(s,i){
          var c = s.avg_score>=70?'#10b981':(s.avg_score>=50?'#f59e0b':'#ef4444');
          return '<div style="display:flex;align-items:center;gap:14px;padding:10px 0;border-bottom:1px solid var(--border);">'
            +'<div style="width:24px;text-align:center;font-weight:800;color:var(--text-3);">'+(i===0?'🥇':(i===1?'🥈':(i===2?'🥉':i+1)))+'</div>'
            +'<div style="flex:1;font-size:13px;font-weight:600;color:var(--text);">'+s.name+'</div>'
            +'<div style="font-size:11px;color:var(--text-3);">'+s.exams+' шалгалт</div>'
            +'<div style="font-size:15px;font-weight:800;color:'+c+';">'+(s.avg_score>0?s.avg_score+'%':'—')+'</div></div>';
        }).join('');
        document.getElementById('student-wrap').style.display = 'block';
      }

      // AI Advice
      document.getElementById('ai-text').textContent = d.ai_advice || '';
      document.getElementById('ai-wrap').style.display = 'block';

      document.getElementById('result-wrap').style.display = 'flex';
      document.getElementById('result-wrap').scrollIntoView({behavior:'smooth'});
    })
    .catch(function(){
      document.getElementById('loading').style.display = 'none';
      document.getElementById('run-btn').disabled = false;
      document.getElementById('run-btn').style.opacity = '1';
      alert('Алдаа гарлаа.');
    });
  });

  function stat(icon, label, val, color){
    return '<div class="stat-box"><div style="font-size:24px;margin-bottom:6px;">'+icon+'</div>'
      +'<div style="font-size:22px;font-weight:900;color:'+color+';">'+val+'</div>'
      +'<div style="font-size:11px;color:var(--text-3);margin-top:2px;">'+label+'</div></div>';
  }
})();
</script>
@endpush
