@extends('layouts.app')
@section('title','AI Асуулт үүсгэх')
@section('page-title','✨ AI Асуулт үүсгэх')

@push('styles')
<style>
/* Question card — no overflow:hidden so buttons are fully clickable */
.qgen-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 22px 24px;
    box-shadow: 0 1px 4px rgba(0,0,0,.05);
}

/* Choice rows — interactive radio-like items */
.choice-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    border-radius: 10px;
    border: 1.5px solid var(--border);
    background: var(--surface, #f9fafb);
    font-size: 13px;
    color: var(--text);
    cursor: pointer;
    transition: border-color .15s, background .15s;
    user-select: none;
    position: relative;
}
.choice-item:hover {
    border-color: rgba(99,102,241,.45);
    background: rgba(99,102,241,.04);
}
.choice-item.selected {
    border-color: #6366f1;
    background: rgba(99,102,241,.08);
}
.choice-item.correct-answer {
    border-color: #10b981 !important;
    background: rgba(16,185,129,.08) !important;
}
.choice-item.wrong-answer {
    border-color: #ef4444 !important;
    background: rgba(239,68,68,.06) !important;
}
.choice-radio {
    width: 18px; height: 18px;
    border-radius: 50%;
    border: 2px solid var(--border);
    flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    transition: border-color .15s, background .15s;
}
.choice-item.selected .choice-radio,
.choice-item.correct-answer .choice-radio {
    border-color: #6366f1;
    background: #6366f1;
}
.choice-item.correct-answer .choice-radio { border-color: #10b981; background: #10b981; }
.choice-item.wrong-answer .choice-radio { border-color: #ef4444; background: #ef4444; }
.choice-dot {
    width: 8px; height: 8px; border-radius: 50%;
    background: #fff; opacity: 0; transition: opacity .12s;
}
.choice-item.selected .choice-dot,
.choice-item.correct-answer .choice-dot,
.choice-item.wrong-answer .choice-dot { opacity: 1; }

.choice-label {
    width: 26px; height: 26px; flex-shrink: 0;
    border-radius: 7px; background: rgba(99,102,241,.1);
    display: flex; align-items: center; justify-content: center;
    font-size: 12px; font-weight: 800; color: #818cf8;
}

.answer-reveal { margin-top: 12px; padding: 14px 16px; background: rgba(16,185,129,.06); border: 1px solid rgba(16,185,129,.2); border-radius: 10px; font-size: 13px; display: none; }
.qgen-actions { display: flex; gap: 8px; margin-top: 14px; flex-wrap: wrap; }
</style>
@endpush

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;max-width:860px;">

  {{-- Settings card --}}
  <div class="qgen-card">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:16px;">⚙️ Тохиргоо</div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:16px;">
      <div>
        <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Хичээл</label>
        <select id="subject-select" class="ey-select" style="width:100%;">
          <option value="">Хичээл сонгох...</option>
          @foreach($subjects as $subject)
          <option value="{{ $subject->name }}" data-id="{{ $subject->id }}">{{ $subject->name_mn }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Сэдэв</label>
        <select id="topic-select" class="ey-select" style="width:100%;">
          <option value="">Эхлээд хичээл сонгоно уу</option>
        </select>
      </div>
      <div>
        <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Хэцүүний түвшин</label>
        <select id="difficulty-select" class="ey-select" style="width:100%;">
          <option value="easy">🟢 Хялбар</option>
          <option value="medium" selected>🟡 Дунд</option>
          <option value="hard">🔴 Хэцүү</option>
        </select>
      </div>
    </div>
    <div style="margin-bottom:16px;">
      <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">
        Асуултын тоо: <span id="count-display" style="color:#6366f1;font-weight:900;">5</span>
      </label>
      <input type="range" id="count-select" min="1" max="10" value="5"
             style="width:100%;accent-color:#6366f1;cursor:pointer;">
    </div>
    <button id="generate-btn" class="ey-btn ey-btn-primary ey-btn-full" style="padding:13px;font-size:15px;">
      ✨ AI-аар асуулт үүсгэх
    </button>
  </div>

  {{-- Loading --}}
  <div id="gen-loading" style="display:none;" class="qgen-card">
    <div style="text-align:center;padding:48px;">
      <div style="font-size:48px;margin-bottom:12px;">🤖</div>
      <div style="font-size:17px;font-weight:700;color:var(--text);">AI асуулт боловсруулж байна...</div>
      <div style="font-size:13px;color:var(--text-3);margin-top:6px;">5–15 секунд хүлээнэ үү</div>
    </div>
  </div>

  <div id="questions-container" style="display:flex;flex-direction:column;gap:16px;"></div>
</div>
@endsection

@push('scripts')
<script>
(function(){
  var BASE = (function(){
    var p = window.location.pathname, idx = p.indexOf('/ai/');
    return idx !== -1 ? window.location.origin + p.substring(0, idx) : window.location.origin;
  })();
  var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  var subjectsData = @json($subjects->keyBy('id'));

  /* ── Range display ── */
  document.getElementById('count-select').addEventListener('input', function(){
    document.getElementById('count-display').textContent = this.value;
  });

  /* ── Subject → topic ── */
  document.getElementById('subject-select').addEventListener('change', function(){
    var id = this.options[this.selectedIndex].dataset.id;
    var ts = document.getElementById('topic-select');
    ts.innerHTML = '<option value="">Сэдэв сонгох...</option>';
    if (id && subjectsData[id]) {
      (subjectsData[id].topics || []).forEach(function(t){
        var o = document.createElement('option');
        o.value = t.name_mn || t.name;
        o.textContent = t.name_mn || t.name;
        ts.appendChild(o);
      });
    }
  });

  /* ── Generate ── */
  document.getElementById('generate-btn').addEventListener('click', function(){
    var subject    = document.getElementById('subject-select').value;
    var topic      = document.getElementById('topic-select').value;
    var difficulty = document.getElementById('difficulty-select').value;
    var count      = parseInt(document.getElementById('count-select').value);

    if (!subject) { alert('Хичээл сонгоно уу!'); return; }
    if (!topic)   { alert('Сэдэв сонгоно уу!');   return; }

    document.getElementById('generate-btn').disabled = true;
    document.getElementById('gen-loading').style.display = 'block';
    document.getElementById('questions-container').innerHTML = '';

    fetch(BASE + '/ai/question-generator/generate', {
      method: 'POST',
      headers: {
        'Content-Type':     'application/json',
        'X-CSRF-TOKEN':     CSRF,
        'Accept':           'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({subject:subject, topic:topic, difficulty:difficulty, count:count}),
    })
    .then(function(r){ return r.json(); })
    .then(function(data){
      document.getElementById('gen-loading').style.display = 'none';
      document.getElementById('generate-btn').disabled = false;
      if (!data.success || !data.questions || !data.questions.length) {
        alert('Асуулт үүсгэж чадсангүй. Дахин оролдоно уу.');
        return;
      }
      renderQuestions(data.questions, difficulty);
    })
    .catch(function(){
      document.getElementById('gen-loading').style.display = 'none';
      document.getElementById('generate-btn').disabled = false;
      alert('Сүлжээний алдаа гарлаа.');
    });
  });

  var dLabel = {easy:'🟢 Хялбар', medium:'🟡 Дунд', hard:'🔴 Хэцүү'};
  var dColor  = {easy:'rgba(16,185,129,.15)', medium:'rgba(245,158,11,.15)', hard:'rgba(239,68,68,.15)'};
  var dText   = {easy:'#10b981', medium:'#f59e0b', hard:'#ef4444'};

  function renderQuestions(questions, difficulty){
    var cont = document.getElementById('questions-container');
    questions.forEach(function(q, i){
      var opts = [];
      if (Array.isArray(q.options))           opts = q.options;
      else if (q.options && typeof q.options === 'object')
        opts = Object.entries(q.options).map(function(e){ return e[0]+') '+e[1]; });
      else if (Array.isArray(q.choices))      opts = q.choices;

      var correctLetter = (q.answer || q.correct || '').toUpperCase().replace(/[^A-D]/g,'');

      /* Card */
      var card = document.createElement('div');
      card.className = 'qgen-card';

      /* Header */
      var header = document.createElement('div');
      header.style.cssText = 'display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:16px;';
      header.innerHTML = '<div style="font-size:15px;font-weight:700;color:var(--text);line-height:1.6;flex:1;">'+(i+1)+'. '+q.question+'</div>'
        +'<span style="padding:4px 12px;border-radius:99px;font-size:11px;font-weight:700;flex-shrink:0;background:'+dColor[difficulty]+';color:'+dText[difficulty]+';">'+dLabel[difficulty]+'</span>';
      card.appendChild(header);

      /* Choices */
      var choicesWrap = document.createElement('div');
      choicesWrap.style.cssText = 'display:flex;flex-direction:column;gap:8px;margin-bottom:16px;';

      var selectedItem = null;
      var revealed = false;

      opts.forEach(function(opt){
        var label = opt.match(/^([A-Da-d])[.)]/)?.[1]?.toUpperCase() || '';
        var text  = opt.replace(/^[A-Da-d][.)]\s*/,'');

        var item = document.createElement('div');
        item.className = 'choice-item';
        item.dataset.letter = label;
        item.innerHTML =
          '<div class="choice-radio"><div class="choice-dot"></div></div>'
          +'<span class="choice-label">'+label+'</span>'
          +'<span style="flex:1;">'+text+'</span>';

        item.addEventListener('click', function(){
          if (revealed) return; // locked after reveal
          /* Deselect previous */
          choicesWrap.querySelectorAll('.choice-item').forEach(function(el){ el.classList.remove('selected'); });
          this.classList.add('selected');
          selectedItem = this;
          checkBtn.disabled = false;
        });

        choicesWrap.appendChild(item);
      });

      card.appendChild(choicesWrap);

      /* Actions row */
      var actions = document.createElement('div');
      actions.className = 'qgen-actions';

      /* Check button */
      var checkBtn = document.createElement('button');
      checkBtn.className = 'ey-btn ey-btn-primary';
      checkBtn.style.fontSize = '13px';
      checkBtn.textContent = '✅ Шалгах';
      checkBtn.disabled = true;
      checkBtn.addEventListener('click', function(){
        if (!selectedItem || revealed) return;
        revealed = true;
        checkBtn.disabled = true;
        var chosen = selectedItem.dataset.letter;
        choicesWrap.querySelectorAll('.choice-item').forEach(function(el){
          var l = el.dataset.letter;
          el.classList.remove('selected');
          if (l === correctLetter) {
            el.classList.add('correct-answer');
          } else if (l === chosen) {
            el.classList.add('wrong-answer');
          }
        });
        revealPanel.style.display = 'block';
      });
      actions.appendChild(checkBtn);

      /* Reveal without answering */
      var revealBtn = document.createElement('button');
      revealBtn.className = 'ey-btn ey-btn-ghost';
      revealBtn.style.fontSize = '12px';
      revealBtn.textContent = '💡 Зөв хариулт харах';
      revealBtn.addEventListener('click', function(){
        revealed = true;
        checkBtn.disabled = true;
        choicesWrap.querySelectorAll('.choice-item').forEach(function(el){
          el.classList.remove('selected');
          if (el.dataset.letter === correctLetter) el.classList.add('correct-answer');
        });
        revealPanel.style.display = 'block';
        this.style.display = 'none';
      });
      actions.appendChild(revealBtn);

      /* Reset button */
      var resetBtn = document.createElement('button');
      resetBtn.className = 'ey-btn ey-btn-ghost';
      resetBtn.style.cssText = 'font-size:12px;margin-left:auto;';
      resetBtn.textContent = '🔄 Дахин';
      resetBtn.addEventListener('click', function(){
        revealed = false; selectedItem = null;
        choicesWrap.querySelectorAll('.choice-item').forEach(function(el){
          el.classList.remove('selected','correct-answer','wrong-answer');
        });
        revealPanel.style.display = 'none';
        checkBtn.disabled = true;
        revealBtn.style.display = '';
      });
      actions.appendChild(resetBtn);

      card.appendChild(actions);

      /* Reveal panel */
      var revealPanel = document.createElement('div');
      revealPanel.className = 'answer-reveal';
      revealPanel.innerHTML = '<div style="font-weight:700;color:#10b981;margin-bottom:6px;">✅ Зөв хариулт: '+correctLetter+'</div>'
        +'<div style="color:var(--text-3);line-height:1.6;">'+(q.explanation||'')+'</div>';
      card.appendChild(revealPanel);

      cont.appendChild(card);
    });
  }
})();
</script>
@endpush
