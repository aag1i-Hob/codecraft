@extends('layouts.app')
@section('title', 'Шалгалт')
@section('page-title', ($session->exam->subject->name_mn ?? 'Шалгалт') . ' · ' . ($session->exam->eyesh_year ?? '') . ($session->variant ? ' · '.$session->variant.' хувилбар' : ''))

@push('styles')
<style>
/* ── Answer buttons ───────────────────────────────────────── */
.ans-btn {
  width:100%; text-align:left; display:flex; align-items:flex-start; gap:12px;
  padding:14px 16px; background:var(--surface-2); border:2px solid var(--border);
  border-radius:12px; cursor:pointer; transition:all 0.15s; font-family:inherit;
  outline:none;
}
.ans-btn:hover:not(.locked) { border-color:rgba(99,102,241,0.5); background:rgba(99,102,241,0.06); }
.ans-btn.selected { background:rgba(99,102,241,0.1); border-color:#6366f1; }
.ans-btn.locked   { cursor:default; pointer-events:none; }
.ans-key {
  width:32px; height:32px; flex-shrink:0; border-radius:8px;
  background:var(--surface-3); display:flex; align-items:center; justify-content:center;
  font-size:13px; font-weight:800; color:var(--text-3); transition:all 0.15s;
}
.ans-btn.selected .ans-key { background:#6366f1; color:#fff; }

/* ── Nav dot ──────────────────────────────────────────────── */
.q-dot {
  width:32px; height:32px; border-radius:8px; display:flex; align-items:center;
  justify-content:center; font-size:11px; font-weight:800; cursor:pointer;
  transition:all 0.12s; border:1.5px solid var(--border); background:var(--surface-2);
  color:var(--text-3); flex-shrink:0;
}
.q-dot.answered  { background:rgba(99,102,241,0.18); border-color:rgba(99,102,241,0.4); color:#a5b4fc; }
.q-dot.current   { background:#f59e0b; border-color:#f59e0b; color:#000; }
.q-dot:hover:not(.current) { border-color:rgba(99,102,241,0.4); }

/* ── Timer warning ────────────────────────────────────────── */
.timer-warn  { color:#f87171 !important; animation: pulse-red 1s ease infinite; }
@keyframes pulse-red { 0%,100%{opacity:1} 50%{opacity:.6} }

/* ── Save indicator ──────────────────────────────────────── */
#save-status { transition: opacity 0.3s; }

/* ── Question slide ──────────────────────────────────────── */
.q-panel { display:none; }
.q-panel.active { display:block; }

@keyframes spin { from{transform:rotate(0)} to{transform:rotate(360deg)} }
</style>
@endpush

@section('content')
<div style="max-width:820px;margin:0 auto;display:flex;flex-direction:column;gap:16px;">

  {{-- ── Top bar: progress + timer + save ─────────────────── --}}
  <div class="ey-card" style="padding:16px 20px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">

      {{-- Left: title + progress --}}
      <div style="display:flex;align-items:center;gap:12px;">
        <div>
          <div style="font-size:13px;font-weight:800;color:var(--text);">
            {{ $session->exam->subject->name_mn ?? '' }}
            @if($session->exam->eyesh_year) · {{ $session->exam->eyesh_year }} он @endif
            @if($session->variant)
            <span style="color:{{ $session->exam->subject?->color ?? 'var(--accent)' }};margin-left:4px;">{{ $session->variant }} хувилбар</span>
            @endif
          </div>
          <div style="font-size:12px;color:var(--text-3);margin-top:2px;">
            Нийт <strong style="color:var(--text);">{{ count($orderedQuestions) }}</strong> асуулт
            · <span id="answered-count">0</span> хариулсан
          </div>
        </div>
      </div>

      {{-- Right: timer + save status --}}
      <div style="display:flex;align-items:center;gap:12px;">
        <span id="save-status" style="font-size:11px;color:var(--text-muted);opacity:0;">✓ Хадгалагдсан</span>
        <div id="timer-box" style="display:flex;align-items:center;gap:7px;background:var(--surface-2);border:1px solid var(--border);padding:8px 16px;border-radius:10px;">
          <span>⏱</span>
          <span id="timer-display" style="font-family:'JetBrains Mono',monospace;font-weight:800;font-size:18px;color:var(--text);">{{ gmdate('H:i:s', $remaining) }}</span>
        </div>
      </div>
    </div>

    {{-- Progress bar --}}
    <div style="margin-top:12px;height:4px;background:rgba(99,102,241,0.08);border-radius:99px;overflow:hidden;">
      <div id="progress-bar" style="height:100%;background:linear-gradient(90deg,#6366f1,#a855f7);border-radius:99px;width:0%;transition:width 0.4s;"></div>
    </div>
  </div>

  {{-- ── Main: question panel ──────────────────────────────── --}}
  <div style="display:grid;grid-template-columns:1fr 220px;gap:16px;align-items:start;">

    {{-- Question area --}}
    <div>
      @foreach($orderedQuestions as $idx => $question)
      @php
        $savedAns = $savedAnswers[(string)$question->id] ?? null;
        $isFirst  = $idx === 0;
        $isLast   = $idx === count($orderedQuestions) - 1;
      @endphp
      <div id="q-panel-{{ $idx }}" class="q-panel {{ $isFirst ? 'active' : '' }}" data-qidx="{{ $idx }}">
        <div class="ey-card" style="padding:28px;">

          {{-- Question header --}}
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
            <span style="font-size:11px;color:var(--text-muted);">#{{ $question->id }}</span>
          </div>

          {{-- Question body --}}
          <div style="font-size:16px;font-weight:600;color:var(--text);line-height:1.65;margin-bottom:20px;">
            {!! nl2br(e($question->body)) !!}
          </div>

          {{-- Media: image --}}
          @if($question->image_url)
          <img src="{{ $question->image_url }}" alt="" style="max-width:100%;border-radius:12px;border:1px solid var(--border);margin-bottom:18px;">
          @endif

          {{-- Media: audio --}}
          @if($question->audio_url)
          <div style="margin-bottom:18px;padding:14px;background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.15);border-radius:12px;">
            <div style="font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:8px;">🎧 Аудио сонсоно уу</div>
            <audio controls src="{{ $question->audio_url }}" style="width:100%;border-radius:8px;"></audio>
          </div>
          @endif

          {{-- Media: video --}}
          @if($question->video_path)
          <div style="margin-bottom:18px;">
            @if($question->youtube_embed)
            <iframe src="{{ $question->youtube_embed }}" style="width:100%;height:220px;border-radius:12px;border:none;" allowfullscreen></iframe>
            @elseif($question->video_url)
            <video controls src="{{ $question->video_url }}" style="width:100%;border-radius:12px;max-height:240px;"></video>
            @endif
          </div>
          @endif

          {{-- Answer buttons --}}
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

          {{-- Prev / Next --}}
          <div style="display:flex;align-items:center;justify-content:space-between;margin-top:22px;gap:12px;">
            @if(!$isFirst)
            <button type="button" onclick="goTo({{ $idx - 1 }})"
                    style="display:flex;align-items:center;gap:7px;padding:10px 20px;border-radius:10px;border:1.5px solid var(--border);background:var(--surface-2);color:var(--text-2);font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;transition:all .15s;"
                    onmouseover="this.style.borderColor='rgba(99,102,241,.5)'" onmouseout="this.style.borderColor='var(--border)'">
              ← Өмнөх
            </button>
            @else
            <div></div>
            @endif

            @if(!$isLast)
            <button type="button" onclick="goTo({{ $idx + 1 }})"
                    style="display:flex;align-items:center;gap:7px;padding:10px 20px;border-radius:10px;border:none;background:var(--accent);color:#fff;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;transition:all .15s;box-shadow:0 2px 10px rgba(99,102,241,.3);"
                    onmouseover="this.style.transform='translateX(2px)'" onmouseout="this.style.transform=''">
              Дараах →
            </button>
            @else
            {{-- Last question: Дуусгах --}}
            <button type="button" id="finish-btn"
                    onclick="confirmSubmit()"
                    style="display:flex;align-items:center;gap:7px;padding:10px 24px;border-radius:10px;border:none;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-size:14px;font-weight:800;cursor:pointer;font-family:inherit;box-shadow:0 4px 14px rgba(16,185,129,.35);">
              ✓ Шалгалт дуусгах
            </button>
            @endif
          </div>

        </div>{{-- card --}}
      </div>{{-- q-panel --}}
      @endforeach
    </div>

    {{-- ── Sidebar: question navigator ─────────────────────── --}}
    <div style="position:sticky;top:78px;">
      <div class="ey-card" style="padding:14px;">
        <div style="font-size:11px;font-weight:800;color:var(--text-3);text-transform:uppercase;letter-spacing:.06em;margin-bottom:10px;">Асуулт Navigator</div>
        <div style="display:flex;flex-wrap:wrap;gap:5px;margin-bottom:14px;">
          @foreach($orderedQuestions as $idx => $question)
          @php $savedAns = $savedAnswers[(string)$question->id] ?? null; @endphp
          <div class="q-dot {{ $idx === 0 ? 'current' : '' }} {{ $savedAns ? 'answered' : '' }}"
               id="dot-{{ $idx }}"
               onclick="goTo({{ $idx }})"
               title="{{ $idx + 1 }}-р асуулт{{ $savedAns ? ' ✓' : '' }}">
            {{ $idx + 1 }}
          </div>
          @endforeach
        </div>
        <div style="display:flex;gap:10px;margin-bottom:14px;font-size:11px;color:var(--text-3);">
          <span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:rgba(99,102,241,.18);border:1.5px solid rgba(99,102,241,.4);vertical-align:middle;margin-right:4px;"></span>Хариулсан</span>
          <span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#f59e0b;vertical-align:middle;margin-right:4px;"></span>Одоогийн</span>
        </div>
        <button type="button" onclick="confirmSubmit()"
                style="width:100%;padding:12px;border-radius:10px;border:none;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-size:13px;font-weight:800;cursor:pointer;font-family:inherit;box-shadow:0 2px 10px rgba(16,185,129,.3);">
          ✓ Дуусгах
        </button>
        <div style="margin-top:8px;font-size:11px;color:var(--text-muted);text-align:center;">
          Хариулсан: <span id="answered-count-2">0</span>/{{ count($orderedQuestions) }}
        </div>
      </div>
    </div>

  </div>{{-- main grid --}}
</div>{{-- container --}}

{{-- ── Confirm submit modal ──────────────────────────────────── --}}
<div id="confirm-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:9999;align-items:center;justify-content:center;">
  <div style="background:var(--surface);border:1px solid var(--border);border-radius:20px;padding:32px;max-width:400px;width:90%;text-align:center;">
    <div style="font-size:40px;margin-bottom:12px;">🏁</div>
    <div style="font-size:18px;font-weight:900;color:var(--text);margin-bottom:8px;">Шалгалт дуусгах уу?</div>
    <div style="font-size:13px;color:var(--text-3);margin-bottom:6px;">Хариулсан: <strong id="modal-answered">0</strong> / {{ count($orderedQuestions) }}</div>
    <div style="font-size:13px;color:var(--text-3);margin-bottom:24px;">Хариулаагүй: <strong id="modal-unanswered" style="color:#f87171;">0</strong> асуулт байна</div>
    <div style="display:flex;gap:10px;justify-content:center;">
      <button onclick="closeModal()" style="padding:11px 24px;border-radius:10px;border:1.5px solid var(--border);background:var(--surface-2);color:var(--text-2);font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;">Буцах</button>
      <form id="submit-form" method="POST" action="{{ route('mock.submit', $session) }}" style="display:inline;">
        @csrf
        <button type="submit" style="padding:11px 28px;border-radius:10px;border:none;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-size:14px;font-weight:800;cursor:pointer;font-family:inherit;">✓ Дуусгах</button>
      </form>
    </div>
  </div>
</div>

@endsection

@push('scripts')
<script>
(function() {
  var SESSION_ID   = {{ $session->id }};
  var TOTAL        = {{ count($orderedQuestions) }};
  var REMAINING    = {{ $remaining }};
  var BASE         = (function(){
    var p = window.location.pathname;
    var i = p.indexOf('/mock/session/');
    return i !== -1 ? window.location.origin + p.substring(0, i) : window.location.origin;
  })();
  var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  // ── State: { qidx: answerId } ─────────────────────────────
  var answers = {};
  var currentIdx = 0;

  // Preload existing saved answers from PHP
  @foreach($orderedQuestions as $idx => $question)
  @php $savedAns = $savedAnswers[(string)$question->id] ?? null; @endphp
  @if($savedAns)
  answers[{{ $idx }}] = '{{ $savedAns }}';
  @endif
  @endforeach

  // ── Timer ─────────────────────────────────────────────────
  var timeLeft = REMAINING;
  var timerEl  = document.getElementById('timer-display');
  var timerBox = document.getElementById('timer-box');

  var timerIv = setInterval(function() {
    timeLeft--;
    if (timeLeft < 0) { clearInterval(timerIv); submitNow(); return; }
    var h = Math.floor(timeLeft / 3600);
    var m = Math.floor((timeLeft % 3600) / 60);
    var s = timeLeft % 60;
    var str = (h > 0 ? pad(h) + ':' : '') + pad(m) + ':' + pad(s);
    timerEl.textContent = str;
    if (timeLeft <= 300) { timerEl.classList.add('timer-warn'); timerBox.style.borderColor = 'rgba(239,68,68,.4)'; }
    if (timeLeft <= 60)  { timerEl.style.fontSize = '22px'; }
  }, 1000);

  function pad(n) { return String(n).padStart(2, '0'); }

  // ── Answer click ─────────────────────────────────────────
  document.querySelectorAll('.ans-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var qidx = parseInt(this.dataset.qidx);
      var aid  = this.dataset.aid;

      // Toggle same answer = deselect
      if (answers[qidx] === aid) {
        answers[qidx] = null;
        this.classList.remove('selected');
        this.querySelector('.ans-key').style.background = '';
        this.querySelector('.ans-key').style.color      = '';
      } else {
        answers[qidx] = aid;
        // Clear siblings
        document.querySelectorAll('.ans-btn[data-qidx="' + qidx + '"]').forEach(function(b) {
          b.classList.remove('selected');
        });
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
    // Scroll to top of question
    document.getElementById('q-panel-' + idx).scrollIntoView({ behavior: 'smooth', block: 'start' });
  };

  // ── Dot update ────────────────────────────────────────────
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

  // ── Draft save (debounced) ────────────────────────────────
  var draftTimer = null;
  function scheduleDraftSave() {
    clearTimeout(draftTimer);
    draftTimer = setTimeout(saveDraft, 1500);
  }

  function buildPayload() {
    // Map qidx → actual question_id & answer_id
    var payload = {};
    @foreach($orderedQuestions as $idx => $question)
    if (answers[{{ $idx }}]) {
      payload['{{ $question->id }}'] = answers[{{ $idx }}];
    }
    @endforeach
    return payload;
  }

  function saveDraft() {
    var payload = buildPayload();
    if (Object.keys(payload).length === 0) return;
    var status = document.getElementById('save-status');
    fetch(BASE + '/mock/session/' + SESSION_ID + '/draft', {
      method: 'POST',
      headers: {
        'Content-Type':     'application/json',
        'X-CSRF-TOKEN':     CSRF,
        'Accept':           'application/json',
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
    })
    .catch(function() {});
  }

  // Auto-save every 30 sec
  setInterval(saveDraft, 30000);

  // Save before page unload
  window.addEventListener('beforeunload', function(e) {
    var cnt = Object.values(answers).filter(Boolean).length;
    if (cnt > 0 && document.getElementById('submit-form') === null) {
      saveDraft();
    }
  });

  // ── Confirm modal ─────────────────────────────────────────
  window.confirmSubmit = function() {
    saveDraft(); // хадгалаад дараа modal нээх
    var cnt       = Object.values(answers).filter(Boolean).length;
    var unanswered= TOTAL - cnt;
    document.getElementById('modal-answered').textContent   = cnt;
    document.getElementById('modal-unanswered').textContent = unanswered;
    var modal = document.getElementById('confirm-modal');
    modal.style.display = 'flex';
  };

  window.closeModal = function() {
    document.getElementById('confirm-modal').style.display = 'none';
  };

  // Submit form: save draft first, then submit
  document.getElementById('submit-form').addEventListener('submit', function(e) {
    e.preventDefault();
    var form = this;
    saveDraft();
    // Short delay to let draft save complete, then submit
    setTimeout(function() { form.submit(); }, 600);
  });

  // Time-up submit
  function submitNow() {
    saveDraft();
    setTimeout(function() {
      document.getElementById('submit-form').submit();
    }, 800);
  }

  // ── Init ─────────────────────────────────────────────────
  updateDots();
  updateCounters();

})();
</script>
@endpush
