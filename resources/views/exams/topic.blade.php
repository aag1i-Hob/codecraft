@extends('layouts.app')
@section('title', ($topic->name_mn ?? $topic->name) . ' — Асуултууд')
@section('page-title', '📘 ' . ($topic->name_mn ?? $topic->name))

@section('content')
@php
  $color   = $topic->subject->color ?? '#6366f1';
  $total   = $questions->count();
  $diffMap = ['easy'=>['label'=>'Хялбар','color'=>'#10b981','bg'=>'rgba(16,185,129,.1)'],
               'medium'=>['label'=>'Дундаж','color'=>'#f59e0b','bg'=>'rgba(245,158,11,.1)'],
               'hard'=>['label'=>'Хэцүү','color'=>'#ef4444','bg'=>'rgba(239,68,68,.1)']];
@endphp

@push('styles')
<style>
/* ── Хариулт товчлуур ── */
.ans-opt {
  display:flex; align-items:center; gap:10px; padding:9px 12px; border-radius:9px;
  border:1.5px solid var(--border); background:var(--surface-2);
  cursor:pointer; transition:all .15s; user-select:none;
}
.ans-opt:hover:not(.locked) { border-color:{{ $color }}55; background:{{ $color }}0a; }
.ans-opt.selected  { border-color:{{ $color }}; background:{{ $color }}12; }
.ans-opt.correct   { border-color:#10b981!important; background:rgba(16,185,129,.08)!important; }
.ans-opt.wrong     { border-color:rgba(239,68,68,.4)!important; background:rgba(239,68,68,.06)!important; }
.ans-opt.reveal-correct { border-color:#10b981!important; background:rgba(16,185,129,.08)!important; }
.ans-opt.locked   { cursor:default; pointer-events:none; }

.ans-key {
  width:26px; height:26px; border-radius:7px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
  font-size:12px; font-weight:900;
  background:var(--surface); color:var(--text-3);
  border:1px solid var(--border); transition:all .15s;
}
.ans-opt.selected  .ans-key { background:{{ $color }}; color:#fff; border-color:{{ $color }}; }
.ans-opt.correct   .ans-key { background:#10b981; color:#fff; border-color:#10b981; }
.ans-opt.wrong     .ans-key { background:#ef4444; color:#fff; border-color:#ef4444; }
.ans-opt.reveal-correct .ans-key { background:#10b981; color:#fff; border-color:#10b981; }

.ans-text { font-size:13px; color:var(--text-2); line-height:1.45; }
.ans-opt.correct   .ans-text { color:#10b981; font-weight:700; }
.ans-opt.wrong     .ans-text { color:#ef4444; }
.ans-opt.reveal-correct .ans-text { color:#10b981; font-weight:700; }

.feedback-box {
  display:none; margin-top:10px; padding:10px 14px; border-radius:9px;
  font-size:13px; line-height:1.5;
}
.feedback-box.correct-fb { background:rgba(16,185,129,.1); border:1px solid rgba(16,185,129,.25); color:#10b981; }
.feedback-box.wrong-fb   { background:rgba(239,68,68,.08); border:1px solid rgba(239,68,68,.2);  color:#ef4444; }

.explanation-box {
  display:none; margin-top:8px; padding:10px 12px; border-radius:9px;
  background:rgba(99,102,241,.06); border:1px solid rgba(99,102,241,.15);
  font-size:12px; color:var(--text-3); line-height:1.55;
}
</style>
@endpush

{{-- Толгой: буцах + мэдээлэл --}}
<div style="display:flex;align-items:center;gap:12px;margin-bottom:22px;flex-wrap:wrap;">
  <a href="{{ route('exams.subject', $topic->subject) }}"
     style="display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:10px;
            border:1.5px solid var(--border);background:var(--surface-2);
            font-size:13px;font-weight:700;color:var(--text-2);text-decoration:none;">
    ← {{ $topic->subject->name_mn }}
  </a>
  <div style="flex:1;">
    <div style="font-size:18px;font-weight:900;color:var(--text);">{{ $topic->name_mn ?? $topic->name }}</div>
    <div style="font-size:12px;color:var(--text-3);margin-top:2px;">
      {{ $total }} асуулт
      @if($grouped->has('easy'))   · <span style="color:#10b981;">🟢 {{ $grouped['easy']->count() }}</span>   @endif
      @if($grouped->has('medium')) · <span style="color:#f59e0b;">🟡 {{ $grouped['medium']->count() }}</span> @endif
      @if($grouped->has('hard'))   · <span style="color:#ef4444;">🔴 {{ $grouped['hard']->count() }}</span>   @endif
    </div>
  </div>
  {{-- Шууд тест товч --}}
  @if($canTake && $total > 0)
  <form method="POST" action="{{ route('exams.start.custom') }}">
    @csrf
    <input type="hidden" name="subject_id" value="{{ $topic->subject_id }}">
    <input type="hidden" name="topic_id"   value="{{ $topic->id }}">
    <input type="hidden" name="count"      value="{{ min(20, $total) }}">
    <input type="hidden" name="difficulty" value="">
    <button type="submit"
            style="padding:10px 22px;border-radius:11px;font-size:14px;font-weight:900;
                   background:linear-gradient(135deg,{{ $color }},{{ $color }}cc);
                   color:#fff;border:none;cursor:pointer;
                   box-shadow:0 3px 12px {{ $color }}44;">
      ▶ Тест өгөх ({{ min(20, $total) }} асуулт)
    </button>
  </form>
  @endif
</div>

{{-- Гол агуулга: 2 багана --}}
<div style="display:grid;grid-template-columns:1fr 280px;gap:18px;align-items:start;">

  {{-- ── Зүүн: бүх асуулт --}}
  <div>

    {{-- Шүүлтүүр товч --}}
    <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;">
      <button onclick="filterDiff('all')" id="f-all"
              style="padding:7px 16px;border-radius:99px;font-size:12px;font-weight:700;cursor:pointer;
                     border:1.5px solid {{ $color }};background:{{ $color }};color:#fff;"
              class="fbtn">
        Бүгд ({{ $total }})
      </button>
      @foreach(['easy'=>'🟢 Хялбар','medium'=>'🟡 Дундаж','hard'=>'🔴 Хэцүү'] as $d=>$lbl)
      @if($grouped->has($d))
      <button onclick="filterDiff('{{ $d }}')" id="f-{{ $d }}"
              style="padding:7px 16px;border-radius:99px;font-size:12px;font-weight:700;cursor:pointer;
                     border:1.5px solid var(--border);background:var(--surface-2);color:var(--text-2);"
              class="fbtn">
        {{ $lbl }} ({{ $grouped[$d]->count() }})
      </button>
      @endif
      @endforeach
    </div>

    {{-- Асуултын жагсаалт --}}
    @if($questions->isEmpty())
    <div style="text-align:center;padding:60px 20px;color:var(--text-3);">
      <div style="font-size:40px;margin-bottom:12px;">📭</div>
      <div style="font-size:15px;font-weight:700;">Энэ сэдэвт асуулт алга байна</div>
    </div>
    @else
    <div id="questions-list" style="display:flex;flex-direction:column;gap:10px;">
      @foreach($questions as $idx => $q)
      @php
        $dm   = $diffMap[$q->difficulty] ?? ['label'=>'—','color'=>'var(--text-3)','bg'=>'var(--surface-2)'];
        $qNum = $idx + 1;
      @endphp
      <div class="q-card" data-diff="{{ $q->difficulty }}"
           style="background:var(--card);border:1.5px solid var(--border);border-radius:14px;overflow:hidden;
                  transition:border-color .15s;">

        {{-- Толгой (дарж задлах) --}}
        <div onclick="toggleQ({{ $idx }})"
             style="padding:14px 16px;cursor:pointer;display:flex;align-items:flex-start;gap:12px;user-select:none;"
             onmouseover="this.parentElement.style.borderColor='{{ $color }}55';"
             onmouseout="this.parentElement.style.borderColor='var(--border)';">

          <div style="width:28px;height:28px;border-radius:8px;background:{{ $color }}18;
                      display:flex;align-items:center;justify-content:center;
                      font-size:12px;font-weight:900;color:{{ $color }};flex-shrink:0;margin-top:1px;">
            {{ $qNum }}
          </div>

          <div style="flex:1;min-width:0;">
            <div style="font-size:14px;color:var(--text);line-height:1.55;font-weight:500;">
              {{ $q->body }}
            </div>
            @if($q->image_url)
            <div style="margin-top:8px;">
              <img src="{{ $q->image_url }}" alt="" style="max-height:120px;border-radius:8px;border:1px solid var(--border);">
            </div>
            @endif
          </div>

          <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
            <span style="font-size:11px;font-weight:700;padding:3px 9px;border-radius:99px;
                         background:{{ $dm['bg'] }};color:{{ $dm['color'] }};white-space:nowrap;">
              {{ $dm['label'] }}
            </span>
            <span id="arr-{{ $idx }}" style="color:var(--text-3);font-size:13px;transition:transform .2s;">▼</span>
          </div>
        </div>

        {{-- Хариултууд: зөв хариулт нуугдсан, хэрэглэгч сонгосны дараа л харагдана --}}
        <div id="ans-{{ $idx }}"
             style="display:none;padding:0 16px 16px 56px;border-top:1px solid var(--border-light);"
             data-answered="false">
          <div style="padding-top:12px;display:flex;flex-direction:column;gap:6px;">
            @foreach($q->answers->sortBy('label') as $ans)
            <div class="ans-opt"
                 data-qidx="{{ $idx }}"
                 data-aid="{{ $ans->id }}"
                 data-correct="{{ $ans->is_correct ? '1' : '0' }}"
                 onclick="selectAnswer(this, {{ $idx }})">
              <span class="ans-key">{{ $ans->label }}</span>
              <span class="ans-text">{{ $ans->body }}</span>
            </div>
            @endforeach

            {{-- Feedback --}}
            <div id="fb-{{ $idx }}" class="feedback-box"></div>

            @if($q->explanation)
            <div id="expl-{{ $idx }}" class="explanation-box">
              💡 <strong style="color:var(--accent);">Тайлбар:</strong> {{ $q->explanation }}
            </div>
            @endif

            {{-- Дахин оролдох --}}
            <div id="retry-{{ $idx }}" style="display:none;margin-top:6px;">
              <button onclick="retryQ({{ $idx }})"
                      style="font-size:12px;font-weight:700;padding:6px 14px;border-radius:8px;
                             border:1.5px solid var(--border);background:var(--surface-2);
                             color:var(--text-2);cursor:pointer;">
                🔄 Дахин оролдох
              </button>
            </div>
          </div>
        </div>

      </div>
      @endforeach
    </div>

    {{-- Бүгдийг нээх/хаах --}}
    <div style="display:flex;gap:10px;margin-top:14px;">
      <button onclick="expandAll()"
              style="padding:8px 18px;border-radius:9px;font-size:12px;font-weight:700;cursor:pointer;
                     border:1.5px solid var(--border);background:var(--surface-2);color:var(--text-2);">
        ⬇ Бүгдийг задлах
      </button>
      <button onclick="collapseAll()"
              style="padding:8px 18px;border-radius:9px;font-size:12px;font-weight:700;cursor:pointer;
                     border:1.5px solid var(--border);background:var(--surface-2);color:var(--text-2);">
        ⬆ Бүгдийг хаах
      </button>
    </div>
    @endif
  </div>

  {{-- ── Баруун тал --}}
  <div style="position:sticky;top:78px;display:flex;flex-direction:column;gap:14px;">

    {{-- Тест тохируулагч --}}
    <div style="background:var(--card);border:1.5px solid var(--border);border-radius:16px;overflow:hidden;">
      <div style="height:4px;background:linear-gradient(90deg,{{ $color }},{{ $color }}88);"></div>
      <div style="padding:18px;">
        <div style="font-size:13px;font-weight:900;color:var(--text);margin-bottom:14px;">
          ⚙️ Энэ сэдвээр тест өгөх
        </div>
        @if($canTake && $total > 0)
        <form method="POST" action="{{ route('exams.start.custom') }}" id="tform">
          @csrf
          <input type="hidden" name="subject_id" value="{{ $topic->subject_id }}">
          <input type="hidden" name="topic_id"   value="{{ $topic->id }}">
          <div style="display:flex;flex-direction:column;gap:5px;margin-bottom:14px;">
            @foreach([
              ''=>['label'=>'🎲 Холимог','c'=>'var(--accent)'],
              'easy'=>['label'=>'🟢 Хялбар','c'=>'#10b981'],
              'medium'=>['label'=>'🟡 Дундаж','c'=>'#f59e0b'],
              'hard'=>['label'=>'🔴 Хэцүү','c'=>'#ef4444'],
            ] as $v=>$m)
            <label style="display:flex;align-items:center;gap:7px;padding:7px 10px;border-radius:8px;
                          border:1.5px solid var(--border);background:var(--surface-2);cursor:pointer;
                          transition:all .15s;" class="tdlbl">
              <input type="radio" name="difficulty" value="{{ $v }}" {{ $v===''?'checked':'' }}
                     style="accent-color:{{ $m['c'] }};width:13px;height:13px;" class="tdradio"
                     data-color="{{ $m['c'] }}">
              <span style="font-size:12px;font-weight:700;color:var(--text-2);">{{ $m['label'] }}</span>
            </label>
            @endforeach
          </div>
          <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:5px;margin-bottom:12px;">
            @foreach([10,15,20,30] as $n)
            @php $ok = $total >= $n; @endphp
            <label style="cursor:{{ $ok?'pointer':'not-allowed' }};">
              <input type="radio" name="count" value="{{ $n }}" {{ $n==min(20,$total)?'checked':'' }}
                     {{ !$ok?'disabled':'' }} style="display:none;" class="tcradio">
              <span class="tcchip" style="display:flex;align-items:center;justify-content:center;
                     height:34px;border-radius:7px;font-size:12px;font-weight:800;
                     border:1.5px solid {{ $n==min(20,$total) ? $color : 'var(--border)' }};
                     background:{{ $n==min(20,$total) ? $color : 'var(--surface-2)' }};
                     color:{{ $n==min(20,$total) ? '#fff' : ($ok ? 'var(--text-2)' : 'var(--text-muted)') }};
                     opacity:{{ $ok?'1':'0.4' }};transition:all .15s;">
                {{ $n }}
              </span>
            </label>
            @endforeach
          </div>
          <button type="submit"
                  style="width:100%;padding:12px;border-radius:10px;font-size:13px;font-weight:900;
                         background:linear-gradient(135deg,{{ $color }},{{ $color }}cc);
                         color:#fff;border:none;cursor:pointer;box-shadow:0 3px 10px {{ $color }}44;">
            ▶ Тест эхлүүлэх
          </button>
        </form>
        @else
        <div style="text-align:center;padding:20px;color:var(--text-3);font-size:13px;">
          {{ !$canTake ? '⚠️ Өнөдрийн хязгаарт хүрсэн' : '📭 Асуулт алга' }}
        </div>
        @endif
      </div>
    </div>

    {{-- Бусад сэдвүүд --}}
    @if($otherTopics->isNotEmpty())
    <div style="background:var(--card);border:1.5px solid var(--border);border-radius:16px;padding:16px;">
      <div style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;
                  letter-spacing:.06em;margin-bottom:10px;">📌 Бусад сэдвүүд</div>
      <div style="display:flex;flex-direction:column;gap:4px;">
        @foreach($otherTopics as $ot)
        <a href="{{ route('exams.topic', $ot) }}"
           style="display:flex;align-items:center;justify-content:space-between;
                  padding:8px 10px;border-radius:9px;text-decoration:none;
                  color:var(--text-2);font-size:12px;font-weight:600;transition:all .15s;"
           onmouseover="this.style.background='var(--surface-2)';this.style.color='{{ $color }}';"
           onmouseout="this.style.background='transparent';this.style.color='var(--text-2)';">
          <span>{{ $ot->name_mn ?? $ot->name }}</span>
          <span style="font-size:10px;color:var(--text-muted);background:var(--surface-2);
                       padding:2px 7px;border-radius:99px;">{{ $ot->q_count }}</span>
        </a>
        @endforeach
      </div>
    </div>
    @endif

  </div>
</div>

@push('scripts')
<script>
const CLR = '{{ $color }}';

// ── Задлах / хаах ────────────────────────────────────────────────
function toggleQ(i) {
  const el  = document.getElementById('ans-' + i);
  const arr = document.getElementById('arr-' + i);
  const open = el.style.display !== 'none';
  el.style.display = open ? 'none' : 'block';
  arr.style.transform = open ? '' : 'rotate(180deg)';
  arr.style.color = open ? 'var(--text-3)' : CLR;
}
function expandAll() {
  document.querySelectorAll('[id^="ans-"]').forEach((el, i) => {
    el.style.display = 'block';
    const arr = document.getElementById('arr-' + i);
    if (arr) { arr.style.transform = 'rotate(180deg)'; arr.style.color = CLR; }
  });
}
function collapseAll() {
  document.querySelectorAll('[id^="ans-"]').forEach((el, i) => {
    el.style.display = 'none';
    const arr = document.getElementById('arr-' + i);
    if (arr) { arr.style.transform = ''; arr.style.color = 'var(--text-3)'; }
  });
}

// ── Хариулт сонгох ───────────────────────────────────────────────
function selectAnswer(btn, qidx) {
  const container = document.getElementById('ans-' + qidx);
  if (container.dataset.answered === 'true') return;

  container.dataset.answered = 'true';
  const isCorrect = btn.dataset.correct === '1';

  // Бүх сонголтыг lock хийх
  container.querySelectorAll('.ans-opt').forEach(b => b.classList.add('locked'));

  // Сонгосон хариултыг тэмдэглэх
  btn.classList.add(isCorrect ? 'correct' : 'wrong');

  if (!isCorrect) {
    // Зөв хариултыг ногоогоор харуулах
    container.querySelectorAll('.ans-opt[data-correct="1"]').forEach(b => {
      b.classList.add('reveal-correct');
    });
  }

  // Feedback
  const fb = document.getElementById('fb-' + qidx);
  if (fb) {
    fb.className = 'feedback-box ' + (isCorrect ? 'correct-fb' : 'wrong-fb');
    fb.textContent = isCorrect
      ? '✅ Зөв! Сайн боллоо.'
      : '❌ Буруу. Зөв хариулт ногоогоор тэмдэглэгдлээ.';
    fb.style.display = 'block';
  }

  // Тайлбар
  const expl = document.getElementById('expl-' + qidx);
  if (expl) expl.style.display = 'block';

  // Дахин оролдох товч
  const retry = document.getElementById('retry-' + qidx);
  if (retry) retry.style.display = 'block';
}

// ── Дахин оролдох ────────────────────────────────────────────────
function retryQ(qidx) {
  const container = document.getElementById('ans-' + qidx);
  container.dataset.answered = 'false';
  container.querySelectorAll('.ans-opt').forEach(b => {
    b.classList.remove('locked','correct','wrong','reveal-correct');
  });
  const fb = document.getElementById('fb-' + qidx);
  if (fb) { fb.style.display = 'none'; fb.textContent = ''; fb.className = 'feedback-box'; }
  const expl = document.getElementById('expl-' + qidx);
  if (expl) expl.style.display = 'none';
  const retry = document.getElementById('retry-' + qidx);
  if (retry) retry.style.display = 'none';
}

// ── Difficulty шүүлтүүр ──────────────────────────────────────────
function filterDiff(d) {
  document.querySelectorAll('.fbtn').forEach(b => {
    b.style.background = 'var(--surface-2)';
    b.style.color = 'var(--text-2)';
    b.style.borderColor = 'var(--border)';
  });
  const active = document.getElementById('f-' + d);
  if (active) { active.style.background = CLR; active.style.color = '#fff'; active.style.borderColor = CLR; }
  document.querySelectorAll('.q-card').forEach(card => {
    card.style.display = (d === 'all' || card.dataset.diff === d) ? 'block' : 'none';
  });
}

// ── Тест difficulty radio ────────────────────────────────────────
document.querySelectorAll('.tdradio').forEach(r => {
  r.addEventListener('change', () => {
    document.querySelectorAll('.tdlbl').forEach(l => {
      l.style.background = 'var(--surface-2)'; l.style.borderColor = 'var(--border)';
    });
    r.closest('.tdlbl').style.background  = r.dataset.color + '15';
    r.closest('.tdlbl').style.borderColor = r.dataset.color;
  });
});

// ── Count chip ───────────────────────────────────────────────────
document.querySelectorAll('.tcradio').forEach(r => {
  r.addEventListener('change', () => {
    document.querySelectorAll('.tcchip').forEach(c => {
      c.style.background = 'var(--surface-2)'; c.style.color = 'var(--text-2)'; c.style.borderColor = 'var(--border)';
    });
    const chip = r.nextElementSibling;
    chip.style.background = CLR; chip.style.color = '#fff'; chip.style.borderColor = CLR;
  });
});
</script>
@endpush
@endsection
