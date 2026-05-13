@extends('layouts.app')
@section('title', 'Тест')
@section('page-title', ($session->exam->subject->name_mn ?? 'Тест') . ' · Тест')

@push('styles')
<style>
.ans-btn {
  width:100%; text-align:left; display:flex; align-items:flex-start; gap:12px;
  padding:14px 16px; background:var(--surface-2); border:2px solid var(--border);
  border-radius:12px; cursor:pointer; transition:all 0.15s; font-family:inherit; outline:none;
}
.ans-btn:hover:not(.locked) { border-color:rgba(99,102,241,0.5); background:rgba(99,102,241,0.06); }
.ans-btn.selected { background:rgba(99,102,241,0.1); border-color:#6366f1; }
.ans-btn.correct  { background:rgba(16,185,129,0.12)!important; border-color:#10b981!important; }
.ans-btn.wrong    { background:rgba(239,68,68,0.08)!important; border-color:rgba(239,68,68,0.4)!important; }
.ans-btn.locked   { cursor:default; pointer-events:none; }
.ans-key {
  width:32px; height:32px; flex-shrink:0; border-radius:8px;
  background:var(--surface-3); display:flex; align-items:center; justify-content:center;
  font-size:13px; font-weight:800; color:var(--text-3); transition:all 0.15s;
}
.ans-btn.selected .ans-key { background:#6366f1; color:#fff; }
.ans-btn.correct  .ans-key { background:#10b981; color:#fff; }
.ans-btn.wrong    .ans-key { background:#ef4444; color:#fff; }
.q-dot {
  width:32px; height:32px; border-radius:8px; display:flex; align-items:center;
  justify-content:center; font-size:11px; font-weight:800; cursor:pointer;
  transition:all 0.12s; border:1.5px solid var(--border); background:var(--surface-2);
  color:var(--text-3); flex-shrink:0;
}
.q-dot.answered  { background:rgba(16,185,129,0.18); border-color:rgba(16,185,129,0.4); color:#6ee7b7; }
.q-dot.correct   { background:rgba(16,185,129,0.3);  border-color:#10b981; color:#6ee7b7; }
.q-dot.wrong     { background:rgba(239,68,68,0.18);  border-color:rgba(239,68,68,0.4); color:#fca5a5; }
.q-dot.current   { background:#f59e0b; border-color:#f59e0b; color:#000; }
.timer-warn { color:#f87171 !important; animation: pulse-red 1s ease infinite; }
@keyframes pulse-red { 0%,100%{opacity:1} 50%{opacity:.6} }
#save-status { transition: opacity 0.3s; }
.q-panel { display:none; }
.q-panel.active { display:block; }
@keyframes spin { from{transform:rotate(0)} to{transform:rotate(360deg)} }
</style>
@endpush

@section('content')
<div style="max-width:820px;margin:0 auto;display:flex;flex-direction:column;gap:16px;">

  {{-- ── Top bar ────────────────────────────────────────────── --}}
  <div class="ey-card" style="padding:16px 20px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
      <div>
        <div style="font-size:13px;font-weight:800;color:var(--text);">
          📝 {{ $session->exam->subject->name_mn ?? 'Тест' }}
        </div>
        <div style="font-size:12px;color:var(--text-3);margin-top:2px;">
          Нийт <strong style="color:var(--text);">{{ count($orderedQuestions) }}</strong> асуулт
          · <span id="answered-count">0</span> хариулсан
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:12px;">
        <span id="save-status" style="font-size:11px;color:var(--text-muted);opacity:0;">✓ Хадгалагдсан</span>
        @if($remaining !== null)
        {{-- Mock шалгалтын таймер --}}
        @php $mins = (int)($remaining / 60); $secs = $remaining % 60; @endphp
        <div id="timer-box"
             style="display:flex;align-items:center;gap:10px;
                    background:linear-gradient(135deg,rgba(239,68,68,.08),rgba(220,38,38,.04));
                    border:1.5px solid rgba(239,68,68,.25);padding:10px 18px;border-radius:12px;
                    box-shadow:0 2px 12px rgba(239,68,68,.1);">
          <div style="display:flex;flex-direction:column;align-items:center;gap:1px;">
            <span style="font-size:16px;line-height:1;">⏱</span>
            <span style="font-size:9px;color:rgba(239,68,68,.6);font-weight:700;letter-spacing:.04em;">ЦАГ</span>
          </div>
          <div style="display:flex;align-items:baseline;gap:2px;">
            <span id="timer-h" style="font-family:'JetBrains Mono',monospace;font-size:22px;font-weight:900;color:#ef4444;line-height:1;">{{ str_pad((int)($remaining/3600),2,'0',STR_PAD_LEFT) }}</span>
            <span style="font-size:16px;font-weight:900;color:rgba(239,68,68,.5);margin:0 1px;">:</span>
            <span id="timer-m" style="font-family:'JetBrains Mono',monospace;font-size:22px;font-weight:900;color:#ef4444;line-height:1;">{{ str_pad($mins % 60,2,'0',STR_PAD_LEFT) }}</span>
            <span style="font-size:16px;font-weight:900;color:rgba(239,68,68,.5);margin:0 1px;">:</span>
            <span id="timer-s" style="font-family:'JetBrains Mono',monospace;font-size:22px;font-weight:900;color:#ef4444;line-height:1;">{{ str_pad($secs,2,'0',STR_PAD_LEFT) }}</span>
          </div>
          {{-- Mini progress bar --}}
          @php $totalSecs = $session->exam?->duration_minutes * 60 ?: $remaining; @endphp
          <div style="width:4px;height:36px;background:rgba(239,68,68,.12);border-radius:99px;overflow:hidden;">
            <div id="timer-fill" style="width:100%;background:#ef4444;border-radius:99px;transition:height .5s;
                 height:{{ $totalSecs > 0 ? round($remaining/$totalSecs*100) : 100 }}%;"></div>
          </div>
        </div>
        @endif
      </div>
    </div>
    <div style="margin-top:12px;height:4px;background:rgba(16,185,129,0.08);border-radius:99px;overflow:hidden;">
      <div id="progress-bar" style="height:100%;background:linear-gradient(90deg,#10b981,#059669);border-radius:99px;width:0%;transition:width 0.4s;"></div>
    </div>
  </div>

  {{-- ── Question area + navigator ──────────────────────────── --}}
  <div style="display:grid;grid-template-columns:1fr 220px;gap:16px;align-items:start;">

    <div>
      @foreach($orderedQuestions as $idx => $question)
      @php
        $savedAns = $savedAnswers[(string)$question->id] ?? null;
        $isFirst  = $idx === 0;
        $isLast   = $idx === count($orderedQuestions) - 1;
        $subjectColor = $session->exam->subject?->color ?? '#6366f1';
      @endphp
      <div id="q-panel-{{ $idx }}" class="q-panel {{ $isFirst ? 'active' : '' }}" data-qidx="{{ $idx }}">
        <div class="ey-card" style="padding:28px;border-top:3px solid {{ $subjectColor }};">

          {{-- Header --}}
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:8px;">
            <div style="display:flex;align-items:center;gap:8px;">
              <span style="font-size:13px;font-weight:800;color:var(--text-3);">{{ $idx + 1 }} / {{ count($orderedQuestions) }}</span>
              <span class="ey-badge ey-badge-{{ $question->difficulty }}">
                {{ match($question->difficulty) { 'easy'=>'Хялбар','medium'=>'Дунд','hard'=>'Хэцүү', default=>'Дунд' } }}
              </span>
              @if($question->topic)
              <span style="font-size:11px;color:var(--text-3);background:var(--surface-2);padding:3px 8px;border-radius:99px;border:1px solid var(--border);">{{ $question->topic->name_mn }}</span>
              @endif
            </div>
          </div>

          {{-- Body --}}
          <div style="font-size:16px;font-weight:600;color:var(--text);line-height:1.65;margin-bottom:20px;">
            {!! nl2br(e($question->body)) !!}
          </div>

          {{-- Media --}}
          @if($question->image_url)
          <img src="{{ $question->image_url }}" alt="" style="max-width:100%;border-radius:12px;border:1px solid var(--border);margin-bottom:18px;">
          @endif
          @if($question->audio_url)
          <div style="margin-bottom:18px;padding:14px;background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.15);border-radius:12px;">
            <div style="font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:8px;">🎧 Аудио сонсоно уу</div>
            <audio controls src="{{ $question->audio_url }}" style="width:100%;border-radius:8px;"></audio>
          </div>
          @endif
          @if($question->video_path)
          <div style="margin-bottom:18px;">
            @if($question->youtube_embed)
            <iframe src="{{ $question->youtube_embed }}" style="width:100%;height:220px;border-radius:12px;border:none;" allowfullscreen></iframe>
            @elseif($question->video_url)
            <video controls src="{{ $question->video_url }}" style="width:100%;border-radius:12px;max-height:240px;"></video>
            @endif
          </div>
          @endif

          {{-- Answers --}}
          <div style="display:flex;flex-direction:column;gap:9px;" id="answers-{{ $idx }}">
            @foreach($question->answers->sortBy('label') as $ans)
            <button class="ans-btn {{ $savedAns == $ans->id ? 'selected' : '' }}"
                    data-qidx="{{ $idx }}"
                    data-qid="{{ $question->id }}"
                    data-aid="{{ $ans->id }}"
                    type="button">
              <span class="ans-key">{{ $ans->label }}</span>
              <span style="font-size:14px;color:var(--text-2);line-height:1.55;">{{ $ans->body }}</span>
            </button>
            @endforeach
          </div>

          {{-- Feedback area (shown after answering in practice) --}}
          <div id="feedback-{{ $idx }}" style="display:none;margin-top:14px;padding:12px 16px;border-radius:10px;">
          </div>

          {{-- Prev / Next --}}
          <div style="display:flex;align-items:center;justify-content:space-between;margin-top:22px;gap:12px;">
            @if(!$isFirst)
            <button type="button" onclick="goTo({{ $idx - 1 }})"
                    style="padding:10px 20px;border-radius:10px;border:1.5px solid var(--border);background:var(--surface-2);color:var(--text-2);font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;">
              ← Өмнөх
            </button>
            @else
            <div></div>
            @endif

            @if(!$isLast)
            <button type="button" onclick="goTo({{ $idx + 1 }})"
                    style="padding:10px 20px;border-radius:10px;border:none;background:{{ $subjectColor }};color:#fff;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;box-shadow:0 2px 10px {{ $subjectColor }}44;">
              Дараах →
            </button>
            @else
            <button type="button" onclick="confirmSubmit()"
                    style="padding:10px 24px;border-radius:10px;border:none;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-size:14px;font-weight:800;cursor:pointer;font-family:inherit;box-shadow:0 4px 14px rgba(16,185,129,.35);">
              ✓ Тест дуусгах
            </button>
            @endif
          </div>

        </div>
      </div>
      @endforeach
    </div>

    {{-- ── Navigator sidebar ─────────────────────────────────── --}}
    <div style="position:sticky;top:78px;">
      <div class="ey-card" style="padding:14px;">
        <div style="font-size:11px;font-weight:800;color:var(--text-3);text-transform:uppercase;letter-spacing:.06em;margin-bottom:10px;">Navigator</div>
        <div style="display:flex;flex-wrap:wrap;gap:5px;margin-bottom:14px;">
          @foreach($orderedQuestions as $idx => $q)
          @php $savedAns = $savedAnswers[(string)$q->id] ?? null; @endphp
          <div class="q-dot {{ $idx === 0 ? 'current' : '' }} {{ $savedAns ? 'answered' : '' }}"
               id="dot-{{ $idx }}"
               onclick="goTo({{ $idx }})"
               title="{{ $idx + 1 }}-р асуулт">
            {{ $idx + 1 }}
          </div>
          @endforeach
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;font-size:11px;color:var(--text-3);">
          <span><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:rgba(16,185,129,.3);vertical-align:middle;margin-right:3px;"></span>Хариулсан</span>
          <span><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:#f59e0b;vertical-align:middle;margin-right:3px;"></span>Одоогийн</span>
        </div>
        <button type="button" onclick="confirmSubmit()"
                style="width:100%;padding:11px;border-radius:10px;border:none;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-size:13px;font-weight:800;cursor:pointer;font-family:inherit;">
          ✓ Дуусгах
        </button>
        <div style="margin-top:8px;font-size:11px;color:var(--text-muted);text-align:center;">
          <span id="answered-count-2">0</span>/{{ count($orderedQuestions) }} хариулсан
        </div>
      </div>
    </div>

  </div>
</div>

{{-- Confirm modal --}}
<div id="confirm-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:9999;align-items:center;justify-content:center;">
  <div style="background:var(--surface);border:1px solid var(--border);border-radius:20px;padding:32px;max-width:400px;width:90%;text-align:center;">
    <div style="font-size:40px;margin-bottom:12px;">📝</div>
    <div style="font-size:18px;font-weight:900;color:var(--text);margin-bottom:8px;">Тест дуусгах уу?</div>
    <div style="font-size:13px;color:var(--text-3);margin-bottom:6px;">Хариулсан: <strong id="modal-answered">0</strong> / {{ count($orderedQuestions) }}</div>
    <div style="font-size:13px;color:var(--text-3);margin-bottom:24px;">Хариулаагүй: <strong id="modal-unanswered" style="color:#f87171;">0</strong></div>
    <div style="display:flex;gap:10px;justify-content:center;">
      <button onclick="closeModal()" style="padding:11px 24px;border-radius:10px;border:1.5px solid var(--border);background:var(--surface-2);color:var(--text-2);font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;">Буцах</button>
      <form id="submit-form" method="POST" action="{{ route('exams.submit', $session) }}" style="display:inline;">
        @csrf
        <div id="answer-inputs"></div>
        <button type="submit" style="padding:11px 28px;border-radius:10px;border:none;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-size:14px;font-weight:800;cursor:pointer;font-family:inherit;">✓ Дуусгах</button>
      </form>
    </div>
  </div>
</div>

@endsection

@push('scripts')
<script>
(function() {
  var SESSION_ID = {{ $session->id }};
  var TOTAL      = {{ count($orderedQuestions) }};
  var REMAINING  = {{ $remaining ?? 'null' }}; // null = цаггүй (practice)
  var BASE = (function(){
    var p = window.location.pathname;
    var i = p.indexOf('/exams/session/');
    return i !== -1 ? window.location.origin + p.substring(0, i) : window.location.origin;
  })();
  var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  var answers    = {};
  var currentIdx = 0;
  var draftTimer = null;

  // Preload saved answers
  @foreach($orderedQuestions as $idx => $question)
  @php $savedAns = $savedAnswers[(string)$question->id] ?? null; @endphp
  @if($savedAns)
  answers[{{ $idx }}] = '{{ $savedAns }}';
  @endif
  @endforeach

  // ── Timer ─────────────────────────────────────────────────
  var timeLeft   = REMAINING;
  var timerTotal = REMAINING;

  if (REMAINING !== null) {
    // Mock шалгалтын таймер
    var timerIv = setInterval(function() {
      timeLeft--;
      if (timeLeft < 0) { clearInterval(timerIv); submitNow(); return; }

      var h = Math.floor(timeLeft / 3600);
      var m = Math.floor((timeLeft % 3600) / 60);
      var s = timeLeft % 60;

      var th = document.getElementById('timer-h');
      var tm = document.getElementById('timer-m');
      var ts = document.getElementById('timer-s');
      var tf = document.getElementById('timer-fill');
      var tb = document.getElementById('timer-box');

      if (th) th.textContent = pad(h);
      if (tm) tm.textContent = pad(m);
      if (ts) ts.textContent = pad(s);
      if (tf && timerTotal > 0) tf.style.height = Math.max(0, Math.round(timeLeft / timerTotal * 100)) + '%';

      // 5 минут үлдэхэд анхааруулга
      if (timeLeft <= 300 && tb) {
        tb.style.background = 'linear-gradient(135deg,rgba(239,68,68,.18),rgba(220,38,38,.1))';
        tb.style.borderColor = 'rgba(239,68,68,.6)';
        tb.style.animation  = 'pulse-red 1.2s ease infinite';
        if (th) th.style.color = '#dc2626';
        if (tm) tm.style.color = '#dc2626';
        if (ts) ts.style.color = '#dc2626';
      }
      // 1 минут үлдэхэд хурдан анхааруулга
      if (timeLeft <= 60 && tb) {
        tb.style.animation = 'pulse-red 0.5s ease infinite';
      }
    }, 1000);
  }

  function pad(n) { return String(n).padStart(2, '0'); }

  // ── Answer click ─────────────────────────────────────────
  document.querySelectorAll('.ans-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var qidx = parseInt(this.dataset.qidx);
      var aid  = this.dataset.aid;
      if (answers[qidx] === aid) {
        answers[qidx] = null;
        document.querySelectorAll('.ans-btn[data-qidx="' + qidx + '"]').forEach(function(b) { b.classList.remove('selected'); });
      } else {
        answers[qidx] = aid;
        document.querySelectorAll('.ans-btn[data-qidx="' + qidx + '"]').forEach(function(b) { b.classList.remove('selected'); });
        this.classList.add('selected');
      }
      updateDots();
      updateCounters();
      scheduleDraftSave();
    });
  });

  // ── Navigation ────────────────────────────────────────────
  window.goTo = function(idx) {
    if (idx < 0 || idx >= TOTAL) return;
    document.getElementById('q-panel-' + currentIdx).classList.remove('active');
    document.getElementById('dot-' + currentIdx).classList.remove('current');
    currentIdx = idx;
    document.getElementById('q-panel-' + idx).classList.add('active');
    document.getElementById('dot-' + idx).classList.add('current');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  function updateDots() {
    for (var i = 0; i < TOTAL; i++) {
      var dot = document.getElementById('dot-' + i);
      if (!dot) continue;
      if (answers[i]) dot.classList.add('answered');
      else dot.classList.remove('answered');
    }
  }

  function updateCounters() {
    var cnt = Object.values(answers).filter(Boolean).length;
    var el1 = document.getElementById('answered-count');
    var el2 = document.getElementById('answered-count-2');
    var pb  = document.getElementById('progress-bar');
    if (el1) el1.textContent = cnt;
    if (el2) el2.textContent = cnt;
    if (pb)  pb.style.width  = (TOTAL > 0 ? Math.round(cnt / TOTAL * 100) : 0) + '%';
  }

  // ── Draft save ────────────────────────────────────────────
  function scheduleDraftSave() {
    clearTimeout(draftTimer);
    draftTimer = setTimeout(saveDraft, 1500);
  }

  function buildPayload() {
    var payload = {};
    @foreach($orderedQuestions as $idx => $question)
    if (answers[{{ $idx }}]) { payload['{{ $question->id }}'] = answers[{{ $idx }}]; }
    @endforeach
    return payload;
  }

  function saveDraft() {
    var payload = buildPayload();
    if (Object.keys(payload).length === 0) return;
    var status = document.getElementById('save-status');
    fetch(BASE + '/exams/session/' + SESSION_ID + '/draft', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': CSRF,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({ answers: payload }),
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
      if (d.ok && status) {
        status.textContent = '✓ ' + d.saved + ' хариулт хадгалагдсан';
        status.style.opacity = '1';
        setTimeout(function() { status.style.opacity = '0'; }, 2500);
      }
    }).catch(function(){});
  }

  setInterval(saveDraft, 30000);

  // ── Modal ─────────────────────────────────────────────────
  window.confirmSubmit = function() {
    saveDraft();
    var cnt = Object.values(answers).filter(Boolean).length;
    document.getElementById('modal-answered').textContent   = cnt;
    document.getElementById('modal-unanswered').textContent = TOTAL - cnt;
    document.getElementById('confirm-modal').style.display  = 'flex';
  };

  window.closeModal = function() {
    document.getElementById('confirm-modal').style.display = 'none';
  };

  function injectAnswersToForm() {
    var container = document.getElementById('answer-inputs');
    if (!container) return;
    container.innerHTML = '';
    @foreach($orderedQuestions as $idx => $question)
    if (answers[{{ $idx }}]) {
      var inp = document.createElement('input');
      inp.type = 'hidden';
      inp.name = 'answers[{{ $question->id }}]';
      inp.value = answers[{{ $idx }}];
      container.appendChild(inp);
    }
    @endforeach
  }

  document.getElementById('submit-form').addEventListener('submit', function(e) {
    e.preventDefault();
    var form = this;
    injectAnswersToForm();
    saveDraft();
    setTimeout(function() { form.submit(); }, 400);
  });

  function submitNow() {
    injectAnswersToForm();
    saveDraft();
    setTimeout(function() { document.getElementById('submit-form').submit(); }, 400);
  }

  // ── Also add saveDraft endpoint for exams ────────────────
  updateDots();
  updateCounters();

})();
</script>
@endpush
