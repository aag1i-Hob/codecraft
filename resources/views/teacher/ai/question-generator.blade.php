@extends('layouts.teacher')
@section('title','AI Асуулт үүсгэх')
@section('page-title','✨ AI Асуулт үүсгэх')

@push('styles')
<style>
.q-card{background:var(--surface-2);border:1.5px solid var(--border);border-radius:14px;padding:20px;margin-bottom:12px;}
.q-card.selected{border-color:rgba(16,185,129,.5);background:rgba(16,185,129,.04);}
.opt-row{display:flex;align-items:center;gap:10px;padding:8px 12px;border-radius:8px;border:1px solid var(--border);margin-bottom:6px;font-size:13px;color:var(--text-2);}
.opt-row.correct{border-color:rgba(16,185,129,.4);background:rgba(16,185,129,.06);color:var(--text);}
.chk{width:20px;height:20px;border-radius:5px;border:2px solid var(--border);cursor:pointer;flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:all .15s;}
.chk.on{background:#10b981;border-color:#10b981;}
.topic-row{display:grid;grid-template-columns:1fr auto auto;gap:10px;align-items:center;padding:10px 14px;background:var(--surface-2);border:1px solid var(--border);border-radius:10px;margin-bottom:8px;}
.num-btn{width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--surface-3);color:var(--text);cursor:pointer;font-size:16px;display:flex;align-items:center;justify-content:center;}
.num-btn:hover{background:rgba(99,102,241,.1);border-color:rgba(99,102,241,.3);}
</style>
@endpush

@section('content')
<div style="max-width:920px;display:flex;flex-direction:column;gap:20px;">

  {{-- Тохиргоо --}}
  <div class="card" style="padding:24px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">⚙️ Тохиргоо</div>

    {{-- Хичээл + Хэцүүний түвшин --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px;">
      <div>
        <label style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px;">Хичээл *</label>
        <select id="sel-subject" class="ey-input" style="width:100%;">
          <option value="">Хичээл сонгох...</option>
          @foreach($subjects as $s)
          <option value="{{ $s->name_mn }}" data-id="{{ $s->id }}">{{ $s->name_mn }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px;">Хэцүүний түвшин</label>
        <select id="sel-difficulty" class="ey-input" style="width:100%;">
          <option value="easy">🟢 Хялбар</option>
          <option value="medium" selected>🟡 Дунд</option>
          <option value="hard">🔴 Хэцүү</option>
        </select>
      </div>
    </div>

    {{-- Сэдвүүд --}}
    <div style="margin-bottom:16px;">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
        <label style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;">
          Сэдвүүд * <span style="color:rgba(99,102,241,.7);font-weight:600;">(нэг буюу олон)</span>
        </label>
        <button id="add-topic-btn" type="button" class="ey-btn ey-btn-ghost" style="font-size:12px;padding:5px 12px;" disabled>
          + Сэдэв нэмэх
        </button>
      </div>

      <div id="no-subject-msg" style="padding:16px;text-align:center;color:var(--text-3);font-size:13px;background:var(--surface-2);border-radius:10px;border:1px dashed var(--border);">
        Эхлээд хичээл сонгоно уу
      </div>
      <div id="topics-list" style="display:none;"></div>
    </div>

    <div style="display:flex;align-items:center;gap:12px;">
      <button id="gen-btn" disabled class="ey-btn ey-btn-primary" style="padding:12px 28px;font-size:15px;opacity:.4;">
        ✨ AI-аар үүсгэх
      </button>
      <span id="total-info" style="font-size:12px;color:var(--text-3);"></span>
    </div>
  </div>

  {{-- Loading --}}
  <div id="loading" style="display:none;" class="card">
    <div style="text-align:center;padding:48px;">
      <div style="font-size:48px;margin-bottom:12px;">🤖</div>
      <div style="font-size:17px;font-weight:700;color:var(--text);">AI асуулт боловсруулж байна...</div>
      <div style="font-size:13px;color:var(--text-3);margin-top:6px;">Сэдэв бүрийг дараалан үүсгэнэ — хэсэг хүлээнэ үү</div>
    </div>
  </div>

  {{-- Questions --}}
  <div id="questions-wrap" style="display:none;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:10px;">
      <div>
        <div style="font-size:15px;font-weight:800;color:var(--text);">🤖 Үүсгэсэн асуултууд</div>
        <div style="font-size:12px;color:var(--text-3);margin-top:2px;">Хадгалах асуултуудыг сонгоод нэмэх</div>
      </div>
      <div style="display:flex;gap:10px;align-items:center;">
        <button id="select-all-btn" type="button" class="ey-btn ey-btn-ghost" style="font-size:12px;">Бүгдийг сонгох</button>
        <button id="save-btn" type="button" class="ey-btn ey-btn-primary" style="font-size:13px;display:none;">
          💾 Асуултын санд нэмэх (<span id="sel-count">0</span>)
        </button>
      </div>
    </div>
    <div id="questions-list"></div>
  </div>

  {{-- Save result --}}
  <div id="save-result" style="display:none;" class="card">
    <div style="text-align:center;padding:32px;">
      <div style="font-size:48px;margin-bottom:12px;">✅</div>
      <div id="save-msg" style="font-size:16px;font-weight:700;color:var(--text);margin-bottom:16px;"></div>
      <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
        <a href="{{ route('teacher.questions.index') }}" class="ey-btn ey-btn-primary">Асуултын сан харах →</a>
        <button onclick="location.reload()" type="button" class="ey-btn ey-btn-ghost">🔄 Дахин үүсгэх</button>
      </div>
    </div>
  </div>

</div>
@endsection

@push('scripts')
<script>
(function(){
  var BASE = (function(){
    var p = window.location.pathname, i = p.indexOf('/teacher/');
    return i !== -1 ? window.location.origin + p.substring(0, i) : window.location.origin;
  })();
  var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  var subjectsData = @json($subjects->keyBy('id'));
  var allTopics = [];
  var topicRows = []; // [{name, count}]
  var generatedQuestions = [];
  var selected = new Set();
  var subjectName = '';
  var difficulty = 'medium';

  var selSubject    = document.getElementById('sel-subject');
  var selDifficulty = document.getElementById('sel-difficulty');
  var addTopicBtn   = document.getElementById('add-topic-btn');
  var topicsList    = document.getElementById('topics-list');
  var noSubjectMsg  = document.getElementById('no-subject-msg');
  var genBtn        = document.getElementById('gen-btn');
  var totalInfo     = document.getElementById('total-info');

  // Хичээл сонгох
  selSubject.addEventListener('change', function(){
    var id = this.options[this.selectedIndex].dataset.id;
    subjectName = this.value;
    topicRows = [];
    topicsList.innerHTML = '';

    if (!id || !subjectsData[id]) {
      noSubjectMsg.style.display = 'block';
      topicsList.style.display = 'none';
      addTopicBtn.disabled = true;
      updateGenBtn();
      return;
    }

    allTopics = (subjectsData[id].topics || []);
    noSubjectMsg.style.display = 'none';
    topicsList.style.display = 'block';
    addTopicBtn.disabled = false;

    // Эхний сэдвийг автоматаар нэмэх
    addTopicRow();
  });

  // Сэдэв мөр нэмэх
  addTopicBtn.addEventListener('click', addTopicRow);

  function addTopicRow(){
    var idx = topicRows.length;
    topicRows.push({name: allTopics[0]?.name_mn || '', count: 5});

    var div = document.createElement('div');
    div.className = 'topic-row';
    div.id = 'topic-row-' + idx;

    // Сэдэв select
    var sel = '<select class="ey-input topic-name-sel" data-idx="'+idx+'" style="width:100%;">';
    allTopics.forEach(function(t){
      sel += '<option value="'+(t.name_mn||t.name)+'">'+(t.name_mn||t.name)+'</option>';
    });
    sel += '</select>';

    // Тоо input
    var counter = '<div style="display:flex;align-items:center;gap:6px;">'
      + '<button type="button" class="num-btn topic-dec" data-idx="'+idx+'">−</button>'
      + '<span id="cnt-'+idx+'" style="font-size:14px;font-weight:800;color:var(--text);min-width:24px;text-align:center;">5</span>'
      + '<button type="button" class="num-btn topic-inc" data-idx="'+idx+'">+</button>'
      + '</div>';

    // Устгах
    var del = idx === 0 ? '' : '<button type="button" class="num-btn topic-del" data-idx="'+idx+'" style="color:rgba(239,68,68,.6);border-color:rgba(239,68,68,.2);">✕</button>';

    div.innerHTML = sel + counter + (del || '<div></div>');
    topicsList.appendChild(div);

    // Events
    div.querySelector('.topic-name-sel').addEventListener('change', function(){
      topicRows[this.dataset.idx].name = this.value;
      updateGenBtn();
    });
    div.querySelector('.topic-dec').addEventListener('click', function(){
      var i = parseInt(this.dataset.idx);
      if (topicRows[i].count > 1) { topicRows[i].count--; document.getElementById('cnt-'+i).textContent = topicRows[i].count; }
      updateGenBtn();
    });
    div.querySelector('.topic-inc').addEventListener('click', function(){
      var i = parseInt(this.dataset.idx);
      if (topicRows[i].count < 10) { topicRows[i].count++; document.getElementById('cnt-'+i).textContent = topicRows[i].count; }
      updateGenBtn();
    });
    if (div.querySelector('.topic-del')) {
      div.querySelector('.topic-del').addEventListener('click', function(){
        var i = parseInt(this.dataset.idx);
        topicRows.splice(i, 1);
        rebuildTopicRows();
      });
    }

    updateGenBtn();
  }

  function rebuildTopicRows(){
    topicsList.innerHTML = '';
    var saved = topicRows.slice();
    topicRows = [];
    saved.forEach(function(){ addTopicRow(); });
    saved.forEach(function(r, i){
      var sel = document.querySelector('#topic-row-'+i+' .topic-name-sel');
      if (sel) { sel.value = r.name; topicRows[i].name = r.name; }
      topicRows[i].count = r.count;
      var cnt = document.getElementById('cnt-'+i);
      if (cnt) cnt.textContent = r.count;
    });
    updateGenBtn();
  }

  function updateGenBtn(){
    var total = topicRows.reduce(function(s,r){ return s+r.count; }, 0);
    var valid = topicRows.length > 0 && subjectName;
    genBtn.disabled = !valid;
    genBtn.style.opacity = valid ? '1' : '.4';
    if (topicRows.length > 0) {
      totalInfo.textContent = topicRows.length + ' сэдэв · Нийт ' + total + ' асуулт';
    } else {
      totalInfo.textContent = '';
    }
    difficulty = selDifficulty.value;
  }

  selDifficulty.addEventListener('change', function(){ difficulty = this.value; });

  // Generate
  genBtn.addEventListener('click', function(){
    if (!subjectName || topicRows.length === 0) return;
    difficulty = selDifficulty.value;

    genBtn.disabled = true;
    document.getElementById('loading').style.display = 'block';
    document.getElementById('questions-wrap').style.display = 'none';
    document.getElementById('save-result').style.display = 'none';

    fetch(BASE + '/teacher/ai/generate-questions', {
      method: 'POST',
      headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
      body: JSON.stringify({
        subject:    subjectName,
        difficulty: difficulty,
        topics:     topicRows.map(function(r){ return {name: r.name, count: r.count}; }),
      }),
    })
    .then(function(r){ return r.json(); })
    .then(function(data){
      document.getElementById('loading').style.display = 'none';
      genBtn.disabled = false; genBtn.style.opacity = '1';
      if (!data.success || !data.questions || !data.questions.length) {
        alert(data.message || 'Үүсгэж чадсангүй. Дахин оролдоно уу.');
        return;
      }
      generatedQuestions = data.questions;
      selected = new Set(generatedQuestions.map(function(_,i){ return i; }));
      renderQuestions();
      document.getElementById('questions-wrap').style.display = 'block';
      document.getElementById('questions-wrap').scrollIntoView({behavior:'smooth'});
    })
    .catch(function(e){
      document.getElementById('loading').style.display = 'none';
      genBtn.disabled = false; genBtn.style.opacity = '1';
      alert('Сүлжээний алдаа гарлаа.');
    });
  });

  // Render
  var dColor = {easy:'#10b981',medium:'#f59e0b',hard:'#ef4444'};
  var dLabel = {easy:'Хялбар',medium:'Дунд',hard:'Хэцүү'};

  function renderQuestions(){
    var list = document.getElementById('questions-list');
    list.innerHTML = '';

    // Сэдвээр бүлэглэх
    var groups = {};
    generatedQuestions.forEach(function(q, i){
      var t = q.topic || 'Бусад';
      if (!groups[t]) groups[t] = [];
      groups[t].push({q:q, i:i});
    });

    Object.keys(groups).forEach(function(topic){
      // Сэдвийн гарчиг
      var header = document.createElement('div');
      header.style.cssText = 'font-size:12px;font-weight:800;color:#818cf8;text-transform:uppercase;letter-spacing:.05em;margin:16px 0 8px;padding-left:4px;';
      header.textContent = '📌 ' + topic;
      list.appendChild(header);

      groups[topic].forEach(function(item){
        var q = item.q, i = item.i;
        var opts = Array.isArray(q.options) ? q.options : [];
        var correctLetter = (q.answer||'A').toUpperCase().trim()[0];

        var card = document.createElement('div');
        card.className = 'q-card' + (selected.has(i) ? ' selected' : '');
        card.id = 'qc-' + i;

        var optsHtml = opts.map(function(opt, oi){
          var ltr = String.fromCharCode(65+oi);
          var isC = ltr === correctLetter;
          var body = opt.replace(/^[A-Da-d][.)]\s*/,'');
          return '<div class="opt-row'+(isC?' correct':'')+'"><span style="width:22px;height:22px;flex-shrink:0;border-radius:6px;background:'+(isC?'#10b981':'var(--border-light)')+';display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;color:'+(isC?'#fff':'var(--text-3)')+';">'+ltr+'</span><span>'+body+'</span>'+(isC?'<span style="margin-left:auto;font-size:10px;color:#10b981;font-weight:700;">✓ Зөв</span>':'')+'</div>';
        }).join('');

        card.innerHTML = '<div style="display:flex;align-items:flex-start;gap:12px;">'
          +'<div class="chk'+(selected.has(i)?' on':'')+'" onclick="toggleQ('+i+')">'+(selected.has(i)?'<svg width="12" height="12" fill="none" stroke="#fff" stroke-width="3" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>':'')+'</div>'
          +'<div style="flex:1;">'
          +'<div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">'
          +'<span style="font-size:11px;font-weight:700;padding:2px 10px;border-radius:99px;background:rgba(99,102,241,.1);color:'+(dColor[difficulty]||'#6366f1')+';">'+(dLabel[difficulty]||difficulty)+'</span>'
          +'</div>'
          +'<div style="font-size:14px;font-weight:700;color:var(--text);line-height:1.6;margin-bottom:12px;">'+(generatedQuestions.indexOf(q)+1)+'. '+q.question+'</div>'
          + optsHtml
          +(q.explanation?'<div style="margin-top:10px;padding:10px 14px;background:rgba(99,102,241,.06);border-left:3px solid #6366f1;border-radius:0 8px 8px 0;font-size:12px;color:var(--text-3);line-height:1.6;">📖 '+q.explanation+'</div>':'')
          +'</div></div>';
        list.appendChild(card);
      });
    });

    updateSaveBtn();
  }

  window.toggleQ = function(i){
    selected.has(i) ? selected.delete(i) : selected.add(i);
    var card = document.getElementById('qc-'+i);
    var chk  = card.querySelector('.chk');
    card.classList.toggle('selected', selected.has(i));
    chk.classList.toggle('on', selected.has(i));
    chk.innerHTML = selected.has(i) ? '<svg width="12" height="12" fill="none" stroke="#fff" stroke-width="3" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>' : '';
    updateSaveBtn();
  };

  document.getElementById('select-all-btn').addEventListener('click', function(){
    var all = selected.size === generatedQuestions.length;
    selected = all ? new Set() : new Set(generatedQuestions.map(function(_,i){ return i; }));
    this.textContent = all ? 'Бүгдийг сонгох' : 'Бүгдийг болиулах';
    renderQuestions();
  });

  function updateSaveBtn(){
    var btn = document.getElementById('save-btn');
    document.getElementById('sel-count').textContent = selected.size;
    btn.style.display = selected.size > 0 ? 'inline-flex' : 'none';
  }

  // Save
  document.getElementById('save-btn').addEventListener('click', function(){
    var toSave = Array.from(selected).map(function(i){ return generatedQuestions[i]; });
    if (!toSave.length) return;
    this.disabled = true; this.textContent = '⏳ Хадгалж байна...';
    fetch(BASE + '/teacher/ai/save-questions', {
      method: 'POST',
      headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
      body: JSON.stringify({questions:toSave, subject_name:subjectName, difficulty:difficulty}),
    })
    .then(function(r){ return r.json(); })
    .then(function(data){
      document.getElementById('questions-wrap').style.display = 'none';
      document.getElementById('save-result').style.display = 'block';
      document.getElementById('save-msg').textContent = data.message || data.saved+' асуулт нэмэгдлээ!';
    })
    .catch(function(){ alert('Хадгалахад алдаа гарлаа.'); document.getElementById('save-btn').disabled=false; });
  });
})();
</script>
@endpush
