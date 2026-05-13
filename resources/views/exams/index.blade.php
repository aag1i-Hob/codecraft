@extends('layouts.app')
@section('title', 'Тестүүд')
@section('page-title', '📝 Тестүүд')

@push('styles')
<style>
/* ═══════════════════════════════════════════════════════
   3-ШАТАТ UI: хичээл → сэдэв → асуулт
═══════════════════════════════════════════════════════ */

/* ── Шат заагч (breadcrumb) ─────────────────────────── */
.ey-steps {
  display:flex; align-items:center; gap:8px;
  font-size:12px; font-weight:700; color:var(--text-3);
  margin-bottom:20px; flex-wrap:wrap;
}
.ey-steps .step { cursor:pointer; transition:color .15s; }
.ey-steps .step:hover { color:var(--accent); }
.ey-steps .step.active { color:var(--text); }
.ey-steps .sep { opacity:.4; }

/* ── Хичээлийн card ─────────────────────────────────── */
.subj-card {
  text-decoration:none; display:block;
  border-radius:20px; overflow:hidden;
  border:1.5px solid var(--border-card, #e5e7eb);
  background:var(--card);
  transition:all .2s; cursor:pointer; position:relative;
}
.subj-card:hover {
  transform:translateY(-4px);
  box-shadow:0 12px 32px rgba(0,0,0,.1);
}

/* ── Сэдвийн card ───────────────────────────────────── */
.topic-card {
  background:var(--card); border:1.5px solid var(--border);
  border-radius:16px; overflow:hidden;
  transition:all .2s; cursor:pointer; display:flex; flex-direction:column;
}
.topic-card:hover:not(.no-q) {
  transform:translateY(-2px);
  box-shadow:0 4px 20px rgba(0,0,0,.08);
}
.topic-card.active { box-shadow:0 0 0 3px var(--tc-color,#6366f1)33; }
.topic-card.no-q { opacity:.5; cursor:default; pointer-events:none; }

/* ── Асуулт карт (дадлага горим) ───────────────────── */
.q-card {
  background:var(--card); border:1.5px solid var(--border);
  border-radius:14px; overflow:hidden; transition:border-color .15s;
}
.ans-opt {
  display:flex; align-items:center; gap:10px;
  padding:9px 12px; border-radius:9px;
  border:1.5px solid var(--border); background:var(--surface-2);
  cursor:pointer; transition:all .15s; user-select:none;
}
.ans-opt:hover:not(.locked) { border-color:var(--qc,#6366f1)55; background:var(--qc,#6366f1)0a; }
.ans-opt.correct  { border-color:#10b981!important; background:rgba(16,185,129,.08)!important; }
.ans-opt.wrong    { border-color:rgba(239,68,68,.4)!important; background:rgba(239,68,68,.06)!important; }
.ans-opt.reveal-correct { border-color:#10b981!important; background:rgba(16,185,129,.08)!important; }
.ans-opt.locked   { cursor:default; pointer-events:none; }
.ans-key {
  width:26px; height:26px; border-radius:7px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
  font-size:12px; font-weight:900;
  background:var(--surface); color:var(--text-3);
  border:1px solid var(--border); transition:all .15s;
}
.ans-opt.correct  .ans-key { background:#10b981; color:#fff; border-color:#10b981; }
.ans-opt.wrong    .ans-key { background:#ef4444; color:#fff; border-color:#ef4444; }
.ans-opt.reveal-correct .ans-key { background:#10b981; color:#fff; border-color:#10b981; }
.ans-text { font-size:13px; color:var(--text-2); line-height:1.45; }
.ans-opt.correct  .ans-text { color:#10b981; font-weight:700; }
.ans-opt.wrong    .ans-text { color:#ef4444; }
.ans-opt.reveal-correct .ans-text { color:#10b981; font-weight:700; }
.feedback-box {
  display:none; margin-top:10px; padding:10px 14px; border-radius:9px; font-size:13px; line-height:1.5;
}
.feedback-box.fb-ok  { background:rgba(16,185,129,.1); border:1px solid rgba(16,185,129,.25); color:#10b981; }
.feedback-box.fb-err { background:rgba(239,68,68,.08); border:1px solid rgba(239,68,68,.2); color:#ef4444; }
.expl-box {
  display:none; margin-top:8px; padding:10px 12px; border-radius:9px;
  background:rgba(99,102,241,.06); border:1px solid rgba(99,102,241,.15);
  font-size:12px; color:var(--text-3); line-height:1.55;
}

/* ── Анимация ─────────────────────────────────────────── */
.slide-in { animation: slideIn .25s ease; }
@keyframes slideIn { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

/* ── Тест тохируулагч (config panel) ─────────────────── */
.config-panel { position:sticky; top:78px; }
.dlbl {
  cursor:pointer; display:flex; align-items:center; gap:8px;
  padding:8px 10px; border-radius:9px;
  border:1.5px solid var(--border); background:var(--surface-2);
  transition:all .15s;
}
.cchip {
  display:flex; align-items:center; justify-content:center;
  height:34px; border-radius:8px; font-size:13px; font-weight:800;
  border:1.5px solid var(--border); background:var(--surface-2);
  color:var(--text-2); transition:all .15s;
}
</style>
@endpush

@section('content')

{{-- ── Ангийн шалгалтууд ──────────────────────────────── --}}
@if(isset($classroomExams) && $classroomExams->isNotEmpty())
<div style="margin-bottom:28px;">
  <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;">
    <div style="width:4px;height:20px;background:linear-gradient(to bottom,#10b981,#059669);border-radius:99px;"></div>
    <h2 style="font-size:16px;font-weight:900;color:var(--text);margin:0;">🏫 Ангийн тест</h2>
    <span style="font-size:12px;color:var(--text-3);background:rgba(16,185,129,.1);padding:2px 10px;border-radius:99px;border:1px solid rgba(16,185,129,.2);">Багшаас ирсэн</span>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px;margin-bottom:20px;">
    @foreach($classroomExams as $exam)
    @php $myResp = $exam->sessions()->where('user_id', auth()->id())->latest()->first(); @endphp
    <div style="background:linear-gradient(135deg,rgba(16,185,129,.06),rgba(5,150,105,.02));
                border:1.5px solid rgba(16,185,129,.2);border-radius:16px;padding:20px;
                display:flex;flex-direction:column;gap:12px;">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
        <div>
          <div style="font-size:11px;font-weight:700;color:#10b981;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">🏫 {{ $exam->classroom->name ?? '' }}</div>
          <div style="font-size:15px;font-weight:800;color:var(--text);line-height:1.4;">{{ $exam->title_mn }}</div>
        </div>
        @if($myResp)
        <div style="flex-shrink:0;text-align:center;background:rgba(16,185,129,.1);border-radius:10px;padding:8px 12px;">
          <div style="font-size:18px;font-weight:900;color:#10b981;">{{ round($myResp->percentage ?? 0) }}%</div>
          <div style="font-size:10px;color:rgba(16,185,129,.7);">Оноо</div>
        </div>
        @endif
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        @if($exam->subject)<span style="font-size:11px;color:var(--text-3);background:var(--surface-2);padding:3px 8px;border-radius:99px;border:1px solid var(--border);">{{ $exam->subject->name_mn }}</span>@endif
        <span style="font-size:11px;color:var(--text-3);background:var(--surface-2);padding:3px 8px;border-radius:99px;border:1px solid var(--border);">⏱ {{ $exam->duration_minutes }} мин</span>
        <span style="font-size:11px;color:var(--text-3);background:var(--surface-2);padding:3px 8px;border-radius:99px;border:1px solid var(--border);">❓ {{ $exam->total_questions }} асуулт</span>
      </div>
      @if($myResp && $myResp->status === 'completed')
      <div style="display:flex;gap:8px;">
        <a href="{{ route('exams.results', $myResp) }}" style="flex:1;text-align:center;padding:10px;border-radius:10px;font-size:13px;font-weight:700;background:rgba(16,185,129,.1);color:#10b981;border:1px solid rgba(16,185,129,.25);text-decoration:none;">📊 Дүн харах</a>
        <form method="POST" action="{{ route('exams.start', $exam) }}" style="flex:1;">@csrf
          <button type="submit" style="width:100%;padding:10px;border-radius:10px;font-size:13px;font-weight:700;background:rgba(16,185,129,.08);color:#10b981;border:1px solid rgba(16,185,129,.2);cursor:pointer;">🔄 Дахин өгөх</button>
        </form>
      </div>
      @else
      <form method="POST" action="{{ route('exams.start', $exam) }}">@csrf
        <button type="submit" style="width:100%;padding:12px;border-radius:10px;font-size:14px;font-weight:800;background:linear-gradient(135deg,#10b981,#059669);color:#fff;border:none;cursor:pointer;">▶ Тест өгөх</button>
      </form>
      @endif
    </div>
    @endforeach
  </div>
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
    <div style="flex:1;height:1px;background:var(--border);"></div>
    <span style="font-size:12px;color:var(--text-3);white-space:nowrap;">Дасгалын тест</span>
    <div style="flex:1;height:1px;background:var(--border);"></div>
  </div>
</div>
@endif

{{-- ── Лимит анхааруулга ──────────────────────────────── --}}
@if(!$canTake && !auth()->user()->isPremium())
<div class="ey-alert ey-alert-warning ey-mb-lg">
  ⚠️ Өнөөдрийн {{ config('eyesh.daily_exam_limit', 3) }} тестийн хязгаарт хүрсэн байна.
  <a href="{{ route('premium.index') }}" style="color:var(--orange);font-weight:700;margin-left:4px;">Premium авснаар хязгааргүй болно →</a>
</div>
@endif

{{-- ══════════════════════════════════════════════════════
     BREADCRUMB — шатыг харуулна
══════════════════════════════════════════════════════ --}}
<div class="ey-steps" id="breadcrumb">
  <span class="step active" id="bc-home" onclick="goStep(0)">📚 Хичээл сонгох</span>
  <span class="sep" id="bc-sep1" style="display:none;">›</span>
  <span class="step" id="bc-subj" style="display:none;" onclick="goStep(1)"></span>
  <span class="sep" id="bc-sep2" style="display:none;">›</span>
  <span class="step active" id="bc-topic" style="display:none;"></span>
</div>

{{-- ══════════════════════════════════════════════════════
     ШАТ 1: ХИЧЭЭЛҮҮДИЙН GRID
══════════════════════════════════════════════════════ --}}
<div id="step-subjects" class="slide-in">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
    <h2 style="font-size:18px;font-weight:900;color:var(--text);margin:0;">Хичээл сонгох</h2>
    <a href="{{ route('exams.history') }}" style="font-size:12px;color:var(--text-3);text-decoration:none;display:flex;align-items:center;gap:5px;padding:6px 14px;border-radius:99px;border:1px solid var(--border);background:var(--surface-2);">
      📋 Өмнөх тестүүд
    </a>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;">
    @foreach($subjects as $subj)
    @php $sc = $subj->color ?? '#6366f1'; $qc = $subj->q_count ?? 0; @endphp
    <div class="subj-card"
         onclick="selectSubject({{ $subj->id }}, '{{ addslashes($subj->name_mn ?? $subj->name) }}', '{{ $sc }}')"
         style="border-color:{{ $sc }}33;"
         onmouseover="this.style.borderColor='{{ $sc }}66';this.style.boxShadow='0 12px 32px {{ $sc }}28';"
         onmouseout="this.style.borderColor='{{ $sc }}33';this.style.boxShadow='none';">
      <div style="height:6px;background:linear-gradient(90deg,{{ $sc }},{{ $sc }}88);"></div>
      <div style="padding:22px;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:14px;">
          <div style="width:52px;height:52px;border-radius:14px;background:{{ $sc }}18;
                      display:flex;align-items:center;justify-content:center;font-size:26px;
                      border:1.5px solid {{ $sc }}33;">
            {{ $subj->icon ?? '📖' }}
          </div>
          @if($qc > 0)
          <span style="font-size:11px;font-weight:700;color:{{ $sc }};background:{{ $sc }}15;
                       padding:4px 10px;border-radius:99px;border:1px solid {{ $sc }}30;">
            {{ $qc }} асуулт
          </span>
          @else
          <span style="font-size:11px;color:var(--text-muted);background:var(--surface-2);
                       padding:4px 10px;border-radius:99px;border:1px solid var(--border);">
            Тун удахгүй
          </span>
          @endif
        </div>
        <div style="font-size:16px;font-weight:900;color:var(--text);margin-bottom:4px;line-height:1.3;">
          {{ $subj->name_mn ?? $subj->name }}
        </div>
        @if($subj->description)
        <div style="font-size:12px;color:var(--text-3);line-height:1.5;margin-bottom:14px;">
          {{ Str::limit($subj->description, 55) }}
        </div>
        @else
        <div style="height:14px;margin-bottom:14px;"></div>
        @endif
        <div style="display:flex;align-items:center;justify-content:space-between;">
          <span style="font-size:12px;font-weight:700;color:{{ $sc }};">Сэдэв сонгох →</span>
          @if($qc > 0)
          <div style="display:flex;gap:4px;">
            @foreach(['🟢','🟡','🔴'] as $dot)<span style="font-size:9px;opacity:.5;">{{ $dot }}</span>@endforeach
          </div>
          @endif
        </div>
      </div>
    </div>
    @endforeach
  </div>
</div>

{{-- ══════════════════════════════════════════════════════
     ШАТ 2: СЭДВҮҮДИЙН GRID
══════════════════════════════════════════════════════ --}}
<div id="step-topics" style="display:none;">

  {{-- Толгой + буцах --}}
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap;">
    <button onclick="goStep(0)"
            style="display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:10px;
                   border:1.5px solid var(--border);background:var(--surface-2);
                   font-size:13px;font-weight:700;color:var(--text-2);cursor:pointer;font-family:inherit;">
      ← Буцах
    </button>
    <div id="st-subj-info" style="display:flex;align-items:center;gap:12px;flex:1;">
      <div id="st-subj-icon"
           style="width:44px;height:44px;border-radius:13px;display:flex;align-items:center;
                  justify-content:center;font-size:22px;border:1.5px solid transparent;flex-shrink:0;">
      </div>
      <div>
        <div id="st-subj-name" style="font-size:18px;font-weight:900;color:var(--text);"></div>
        <div id="st-subj-sub" style="font-size:12px;color:var(--text-3);"></div>
      </div>
    </div>
    <a href="{{ route('exams.history') }}"
       style="font-size:12px;color:var(--text-3);text-decoration:none;padding:6px 14px;
              border-radius:99px;border:1px solid var(--border);background:var(--surface-2);">
      📋 Өмнөх тестүүд
    </a>
  </div>

  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
    <div style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.07em;">
      📌 Сэдвээс сонгох
    </div>
    {{-- "Бүх сэдэв" товч --}}
    @if($canTake)
    <button id="all-topics-btn" onclick="selectAllTopics()"
            style="display:none;padding:8px 16px;border-radius:10px;font-size:12px;font-weight:800;
                   border:none;cursor:pointer;color:#fff;background:#6366f1;">
      📚 Бүх сэдэв — Тест өгөх
    </button>
    @endif
  </div>

  <div id="topic-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;">
    {{-- JS-ээр дүүргэнэ --}}
  </div>

</div>

{{-- ══════════════════════════════════════════════════════
     ШАТ 3: АСУУЛТУУДЫН ЖАГСААЛТ + тест тохируулагч
══════════════════════════════════════════════════════ --}}
<div id="step-questions" style="display:none;">

  {{-- Толгой --}}
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap;">
    <button onclick="goStep(1)"
            style="display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:10px;
                   border:1.5px solid var(--border);background:var(--surface-2);
                   font-size:13px;font-weight:700;color:var(--text-2);cursor:pointer;font-family:inherit;">
      ← Буцах
    </button>
    <div id="sq-topic-info" style="flex:1;">
      <div id="sq-topic-name" style="font-size:18px;font-weight:900;color:var(--text);"></div>
      <div id="sq-topic-sub"  style="font-size:12px;color:var(--text-3);"></div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 280px;gap:18px;align-items:start;">

    {{-- Асуултуудын жагсаалт --}}
    <div>
      {{-- Difficulty шүүлтүүр --}}
      <div id="sq-filters" style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;"></div>

      <div id="sq-list" style="display:flex;flex-direction:column;gap:10px;"></div>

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
    </div>

    {{-- Тест тохируулагч --}}
    <div class="config-panel">
      <div style="background:var(--card);border:1.5px solid var(--border);border-radius:16px;overflow:hidden;">
        <div id="cp-bar" style="height:4px;"></div>
        <div style="padding:18px;">
          <div style="font-size:13px;font-weight:900;color:var(--text);margin-bottom:14px;">⚙️ Тест тохируулах</div>
          @if($canTake)
          <form id="cp-form" method="POST" action="{{ route('exams.start.custom') }}">
            @csrf
            <input type="hidden" id="cp-subject-id" name="subject_id" value="">
            <input type="hidden" id="cp-topic-id"   name="topic_id"   value="">

            {{-- Хүндийн түвшин --}}
            <div style="display:flex;flex-direction:column;gap:4px;margin-bottom:14px;">
              @foreach([
                ''=>['label'=>'🎲 Холимог','c'=>'var(--accent)'],
                'easy'=>['label'=>'🟢 Хялбар','c'=>'#10b981'],
                'medium'=>['label'=>'🟡 Дундаж','c'=>'#f59e0b'],
                'hard'=>['label'=>'🔴 Хэцүү','c'=>'#ef4444'],
              ] as $v=>$m)
              <label class="dlbl" data-color="{{ $m['c'] }}">
                <input type="radio" name="difficulty" value="{{ $v }}"
                       {{ $v==='' ? 'checked' : '' }} class="dradio"
                       style="accent-color:{{ $m['c'] }};width:13px;height:13px;"
                       data-color="{{ $m['c'] }}">
                <span style="font-size:12px;font-weight:700;color:var(--text-2);">{{ $m['label'] }}</span>
              </label>
              @endforeach
            </div>

            {{-- Асуулт тоо --}}
            <div style="margin-bottom:14px;">
              <div style="font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:7px;">
                Асуулт тоо <span id="cp-max-lbl" style="font-size:10px;font-weight:400;color:var(--text-muted);"></span>
              </div>
              <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:5px;margin-bottom:8px;">
                @foreach([5,10,15,20] as $n)
                <label>
                  <input type="radio" name="count" value="{{ $n }}"
                         {{ $n==10 ? 'checked' : '' }} style="display:none;" class="cradio">
                  <span class="cchip" style="{{ $n==10 ? 'background:var(--accent);color:#fff;border-color:var(--accent);' : '' }}">{{ $n }}</span>
                </label>
                @endforeach
              </div>
              <div style="display:flex;align-items:center;gap:6px;">
                <span style="font-size:11px;color:var(--text-3);white-space:nowrap;">Өөр тоо:</span>
                <input type="number" id="cp-custom" min="1" placeholder="–"
                       style="flex:1;padding:6px 8px;border-radius:7px;border:1.5px solid var(--border);
                              background:var(--surface-2);color:var(--text);font-size:13px;font-weight:700;"
                       oninput="setCPCount(this.value)">
              </div>
            </div>

            <button type="submit" id="cp-submit"
                    style="width:100%;padding:12px;border-radius:10px;font-size:13px;font-weight:900;
                           background:var(--accent);color:#fff;border:none;cursor:pointer;">
              ▶ Тест эхлүүлэх
              <span id="cp-lbl" style="font-size:11px;opacity:.8;margin-left:4px;">(10 асуулт)</span>
            </button>
          </form>
          @else
          <div style="text-align:center;padding:20px;color:var(--text-3);font-size:13px;">
            ⚠️ Өнөөдрийн хязгаарт хүрсэн
          </div>
          @endif

          {{-- Асуулт харах линк --}}
          <div style="margin-top:12px;text-align:center;">
            <a id="cp-view-link" href="#"
               style="font-size:12px;color:var(--text-3);text-decoration:none;
                      padding:6px 14px;border-radius:99px;border:1px solid var(--border);
                      background:var(--surface-2);display:inline-block;">
              🔗 Дэлгэрэнгүй харах
            </a>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

{{-- ══ DATA: Subjects + Topics + Questions (PHP → JS) ══ --}}
<script id="exam-data" type="application/json">
{!! json_encode($subjects->map(function($s) {
  return [
    'id'    => $s->id,
    'name'  => $s->name_mn ?? $s->name,
    'icon'  => $s->icon ?? '📖',
    'color' => $s->color ?? '#6366f1',
    'q_count' => $s->q_count ?? 0,
    'topics' => $s->topics->map(function($t) {
      return [
        'id'      => $t->id,
        'name'    => $t->name_mn ?? $t->name,
        'q_count' => $t->q_count ?? 0,
        'easy'    => $t->questions->where('difficulty','easy')->count(),
        'medium'  => $t->questions->where('difficulty','medium')->count(),
        'hard'    => $t->questions->where('difficulty','hard')->count(),
        'questions' => $t->questions->map(function($q) {
          return [
            'id'          => $q->id,
            'body'        => $q->body,
            'difficulty'  => $q->difficulty,
            'image_url'   => $q->image_url ?? null,
            'explanation' => $q->explanation ?? null,
            'answers'     => $q->answers->sortBy('label')->values()->map(fn($a) => [
              'id'         => $a->id,
              'label'      => $a->label,
              'body'       => $a->body,
              'is_correct' => (bool)$a->is_correct,
            ])->values(),
          ];
        })->values(),
      ];
    })->values(),
  ];
})) !!}
</script>

@push('scripts')
<script>
// ══════════════════════════════════════════════════════════
//  STATE
// ══════════════════════════════════════════════════════════
const DATA      = JSON.parse(document.getElementById('exam-data').textContent);
let curSubjId   = null;
let curTopicId  = null;
let curColor    = '#6366f1';
let curStep     = 0;        // 0=subjects 1=topics 2=questions
let curQs       = [];       // questions of selected topic
let activeFilter= 'all';

// ══════════════════════════════════════════════════════════
//  ШАТЛАЛ
// ══════════════════════════════════════════════════════════
function goStep(n) {
  curStep = n;
  document.getElementById('step-subjects').style.display = n === 0 ? 'block' : 'none';
  document.getElementById('step-topics').style.display   = n === 1 ? 'block' : 'none';
  document.getElementById('step-questions').style.display= n === 2 ? 'block' : 'none';

  // Breadcrumb
  const home  = document.getElementById('bc-home');
  const sep1  = document.getElementById('bc-sep1');
  const bSubj = document.getElementById('bc-subj');
  const sep2  = document.getElementById('bc-sep2');
  const bTopic= document.getElementById('bc-topic');

  home.className  = 'step' + (n===0 ? ' active':'');
  sep1.style.display  = n >= 1 ? '' : 'none';
  bSubj.style.display = n >= 1 ? '' : 'none';
  bSubj.className = 'step' + (n===1 ? ' active':'');
  sep2.style.display  = n >= 2 ? '' : 'none';
  bTopic.style.display= n >= 2 ? '' : 'none';
  bTopic.className= 'step active';

  window.scrollTo({ top:0, behavior:'smooth' });

  // Slide animation
  const panels = ['step-subjects','step-topics','step-questions'];
  const vis = document.getElementById(panels[n]);
  vis.classList.remove('slide-in');
  void vis.offsetWidth;
  vis.classList.add('slide-in');
}

// ══════════════════════════════════════════════════════════
//  ШАТАЛТ 1 → 2: Хичээл сонгох
// ══════════════════════════════════════════════════════════
function selectSubject(id, name, color) {
  curSubjId = id;
  curColor  = color;
  const subj = DATA.find(s => s.id === id);
  if (!subj) return;

  // Толгой мэдээлэл
  document.getElementById('bc-subj').textContent = name;
  const icon = document.getElementById('st-subj-icon');
  icon.textContent = subj.icon;
  icon.style.background  = color + '18';
  icon.style.borderColor = color + '33';
  document.getElementById('st-subj-name').textContent = name;
  document.getElementById('st-subj-sub').textContent  =
    subj.q_count + ' асуулт · ' + subj.topics.length + ' сэдэв';

  // "Бүх сэдэв" товч
  const allBtn = document.getElementById('all-topics-btn');
  if (allBtn) {
    allBtn.style.display    = 'inline-flex';
    allBtn.style.background = color;
    allBtn.style.alignItems = 'center';
    allBtn.style.gap        = '6px';
  }

  // Topic grid үүсгэх
  renderTopicGrid(subj);
  goStep(1);
}

function renderTopicGrid(subj) {
  const grid = document.getElementById('topic-grid');
  grid.innerHTML = '';
  if (!subj.topics.length) {
    grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-3);">Одоогоор сэдэв бүртгэгдээгүй байна.</div>';
    return;
  }
  subj.topics.forEach(t => {
    const noQ = t.q_count === 0;
    const bars = [];
    if (t.easy)   bars.push(`<div style="flex:${t.easy};background:#10b981;"></div>`);
    if (t.medium) bars.push(`<div style="flex:${t.medium};background:#f59e0b;"></div>`);
    if (t.hard)   bars.push(`<div style="flex:${t.hard};background:#ef4444;"></div>`);

    const dots = [];
    if (t.easy)   dots.push(`<span style="font-size:10px;color:#10b981;">🟢 ${t.easy}</span>`);
    if (t.medium) dots.push(`<span style="font-size:10px;color:#f59e0b;">🟡 ${t.medium}</span>`);
    if (t.hard)   dots.push(`<span style="font-size:10px;color:#ef4444;">🔴 ${t.hard}</span>`);

    const card = document.createElement('div');
    card.className = 'topic-card' + (noQ ? ' no-q' : '');
    card.style.setProperty('--tc-color', curColor);
    card.onclick = noQ ? null : () => selectTopic(t);
    card.innerHTML = `
      <div style="height:4px;background:linear-gradient(90deg,${curColor}88,${curColor}33);"></div>
      <div style="padding:16px;flex:1;display:flex;flex-direction:column;gap:10px;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
          <div style="font-size:14px;font-weight:800;color:var(--text);line-height:1.35;">${t.name}</div>
          <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;
                       background:${curColor}15;color:${curColor};border:1px solid ${curColor}30;
                       flex-shrink:0;white-space:nowrap;">${t.q_count} асуулт</span>
        </div>
        ${t.q_count > 0 ? `
        <div>
          <div style="display:flex;gap:3px;height:5px;border-radius:99px;overflow:hidden;">${bars.join('')}</div>
          <div style="display:flex;gap:10px;margin-top:5px;">${dots.join('')}</div>
        </div>
        <div style="font-size:11px;color:var(--text-muted);margin-top:auto;">👆 Дарж асуултуудыг харах</div>
        ` : '<div style="font-size:12px;color:var(--text-muted);">📭 Асуулт алга</div>'}
      </div>`;
    grid.appendChild(card);
  });
}

// ══════════════════════════════════════════════════════════
//  ШАТАЛТ 2 → 3: Сэдэв сонгох
// ══════════════════════════════════════════════════════════
function selectTopic(t) {
  curTopicId = t.id;
  curQs      = t.questions;

  document.getElementById('bc-topic').textContent = t.name;
  document.getElementById('sq-topic-name').textContent = t.name;
  document.getElementById('sq-topic-sub').textContent  =
    t.q_count + ' асуулт'
    + (t.easy   ? ' · 🟢 ' + t.easy   : '')
    + (t.medium ? ' · 🟡 ' + t.medium : '')
    + (t.hard   ? ' · 🔴 ' + t.hard   : '');

  // Config panel
  document.getElementById('cp-subject-id').value = curSubjId;
  document.getElementById('cp-topic-id').value   = curTopicId;
  document.getElementById('cp-max-lbl').textContent = '(нийт ' + t.q_count + ')';
  document.getElementById('cp-bar').style.background =
    'linear-gradient(90deg,' + curColor + ',' + curColor + '88)';
  const btn = document.getElementById('cp-submit');
  if (btn) btn.style.background = 'linear-gradient(135deg,' + curColor + ',' + curColor + 'cc)';

  // View link
  document.getElementById('cp-view-link').href = '{{ url("/exams/topic") }}/' + curTopicId;

  refreshCPChips(t.q_count);
  updateCPLabel();

  // Асуулт рендер
  activeFilter = 'all';
  renderFilters(t);
  renderQuestions(curQs);
  goStep(2);
}

// "Бүх сэдэв" — topic_id хоосон, subject-level тест
function selectAllTopics() {
  const subj = DATA.find(s => s.id === curSubjId);
  if (!subj) return;
  curTopicId = null;

  document.getElementById('bc-topic').textContent = 'Бүх сэдэв';
  document.getElementById('sq-topic-name').textContent = 'Бүх сэдэв';
  document.getElementById('sq-topic-sub').textContent  =
    subj.q_count + ' асуулт — ' + subj.topics.length + ' сэдэв';

  document.getElementById('cp-subject-id').value = curSubjId;
  document.getElementById('cp-topic-id').value   = '';
  document.getElementById('cp-max-lbl').textContent = '(нийт ' + subj.q_count + ')';
  document.getElementById('cp-bar').style.background =
    'linear-gradient(90deg,' + curColor + ',' + curColor + '88)';
  const btn = document.getElementById('cp-submit');
  if (btn) btn.style.background = 'linear-gradient(135deg,' + curColor + ',' + curColor + 'cc)';
  document.getElementById('cp-view-link').style.display = 'none';

  // Бүх сэдвийн асуултуудыг нэгтгэж харуулна
  const allQs = subj.topics.flatMap(t => t.questions);
  curQs = allQs;
  activeFilter = 'all';

  // Хиймэл topic object
  const fakeTopic = {
    q_count: subj.q_count,
    easy:    subj.topics.reduce((s,t) => s+t.easy,   0),
    medium:  subj.topics.reduce((s,t) => s+t.medium, 0),
    hard:    subj.topics.reduce((s,t) => s+t.hard,   0),
  };
  refreshCPChips(subj.q_count);
  updateCPLabel();
  renderFilters(fakeTopic);
  renderQuestions(allQs);
  goStep(2);
}

// ══════════════════════════════════════════════════════════
//  АСУУЛТ РЕНДЕР
// ══════════════════════════════════════════════════════════
const diffMap = {
  easy:   { label:'Хялбар', color:'#10b981', bg:'rgba(16,185,129,.1)' },
  medium: { label:'Дундаж', color:'#f59e0b', bg:'rgba(245,158,11,.1)' },
  hard:   { label:'Хэцүү',  color:'#ef4444', bg:'rgba(239,68,68,.1)'  },
};

function renderFilters(t) {
  const box = document.getElementById('sq-filters');
  box.innerHTML = '';

  const makeBtn = (id, label, onclick) => {
    const b = document.createElement('button');
    b.id = 'flt-' + id;
    b.textContent = label;
    b.onclick = onclick;
    b.style.cssText = `padding:7px 16px;border-radius:99px;font-size:12px;font-weight:700;
      cursor:pointer;border:1.5px solid var(--border);background:var(--surface-2);color:var(--text-2);`;
    return b;
  };

  box.appendChild(makeBtn('all', 'Бүгд (' + t.q_count + ')', () => filterDiff('all')));
  if (t.easy)   box.appendChild(makeBtn('easy',   '🟢 Хялбар (' + t.easy   + ')', () => filterDiff('easy')));
  if (t.medium) box.appendChild(makeBtn('medium', '🟡 Дундаж (' + t.medium + ')', () => filterDiff('medium')));
  if (t.hard)   box.appendChild(makeBtn('hard',   '🔴 Хэцүү ('  + t.hard   + ')', () => filterDiff('hard')));

  setFilterActive('all');
}

function setFilterActive(d) {
  document.querySelectorAll('[id^="flt-"]').forEach(b => {
    b.style.background  = 'var(--surface-2)';
    b.style.color       = 'var(--text-2)';
    b.style.borderColor = 'var(--border)';
  });
  const a = document.getElementById('flt-' + d);
  if (a) { a.style.background = curColor; a.style.color = '#fff'; a.style.borderColor = curColor; }
}

function filterDiff(d) {
  activeFilter = d;
  setFilterActive(d);
  document.querySelectorAll('.q-card[data-diff]').forEach(c => {
    c.style.display = (d === 'all' || c.dataset.diff === d) ? 'block' : 'none';
  });
}

function renderQuestions(qs) {
  const list = document.getElementById('sq-list');
  list.innerHTML = '';
  if (!qs.length) {
    list.innerHTML = '<div style="text-align:center;padding:60px 20px;color:var(--text-3);"><div style="font-size:40px;margin-bottom:12px;">📭</div><div>Асуулт алга байна</div></div>';
    return;
  }
  qs.forEach((q, idx) => {
    const dm = diffMap[q.difficulty] || { label:'—', color:'var(--text-3)', bg:'var(--surface-2)' };
    const card = document.createElement('div');
    card.className = 'q-card';
    card.dataset.diff = q.difficulty;

    const ansHtml = q.answers.map(a => `
      <div class="ans-opt"
           data-aid="${a.id}"
           data-correct="${a.is_correct ? '1' : '0'}"
           onclick="selectAns(this, 'qi-${idx}')">
        <span class="ans-key">${a.label}</span>
        <span class="ans-text">${escHtml(a.body)}</span>
      </div>`).join('');

    const imgHtml = q.image_url
      ? `<div style="margin-top:8px;"><img src="${q.image_url}" alt="" style="max-height:120px;border-radius:8px;border:1px solid var(--border);"></div>`
      : '';

    const explHtml = q.explanation
      ? `<div class="expl-box" id="expl-${idx}">💡 <strong style="color:var(--accent);">Тайлбар:</strong> ${escHtml(q.explanation)}</div>`
      : '';

    card.innerHTML = `
      <div onclick="toggleQI(${idx})"
           style="padding:14px 16px;cursor:pointer;display:flex;align-items:flex-start;gap:12px;user-select:none;"
           onmouseover="this.parentElement.style.borderColor='${curColor}55';"
           onmouseout="this.parentElement.style.borderColor='var(--border)';">
        <div style="width:28px;height:28px;border-radius:8px;background:${curColor}18;
                    display:flex;align-items:center;justify-content:center;
                    font-size:12px;font-weight:900;color:${curColor};flex-shrink:0;margin-top:1px;">
          ${idx + 1}
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-size:14px;color:var(--text);line-height:1.55;font-weight:500;">${escHtml(q.body)}</div>
          ${imgHtml}
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
          <span style="font-size:11px;font-weight:700;padding:3px 9px;border-radius:99px;
                       background:${dm.bg};color:${dm.color};white-space:nowrap;">${dm.label}</span>
          <span id="arri-${idx}" style="color:var(--text-3);font-size:13px;transition:transform .2s;">▼</span>
        </div>
      </div>
      <div id="ansi-${idx}" style="display:none;padding:0 16px 16px 56px;border-top:1px solid var(--border-light);"
           data-answered="false">
        <div style="padding-top:12px;display:flex;flex-direction:column;gap:6px;" id="qi-${idx}">
          ${ansHtml}
        </div>
        <div class="feedback-box" id="fb-${idx}"></div>
        ${explHtml}
        <div id="retry-${idx}" style="display:none;margin-top:6px;">
          <button onclick="retryQI(${idx})"
                  style="font-size:12px;font-weight:700;padding:6px 14px;border-radius:8px;
                         border:1.5px solid var(--border);background:var(--surface-2);
                         color:var(--text-2);cursor:pointer;">
            🔄 Дахин оролдох
          </button>
        </div>
      </div>`;
    list.appendChild(card);
  });
  filterDiff(activeFilter);
}

// ══════════════════════════════════════════════════════════
//  АСУУЛТ TOGGLE
// ══════════════════════════════════════════════════════════
function toggleQI(i) {
  const el  = document.getElementById('ansi-' + i);
  const arr = document.getElementById('arri-' + i);
  const open = el.style.display !== 'none';
  el.style.display    = open ? 'none' : 'block';
  arr.style.transform = open ? '' : 'rotate(180deg)';
  arr.style.color     = open ? 'var(--text-3)' : curColor;
}
function expandAll() {
  curQs.forEach((_, i) => {
    const el  = document.getElementById('ansi-' + i);
    const arr = document.getElementById('arri-' + i);
    if (el)  el.style.display    = 'block';
    if (arr) { arr.style.transform = 'rotate(180deg)'; arr.style.color = curColor; }
  });
}
function collapseAll() {
  curQs.forEach((_, i) => {
    const el  = document.getElementById('ansi-' + i);
    const arr = document.getElementById('arri-' + i);
    if (el)  el.style.display    = 'none';
    if (arr) { arr.style.transform = ''; arr.style.color = 'var(--text-3)'; }
  });
}

// ══════════════════════════════════════════════════════════
//  ХАРИУЛТ СОНГОХ (дадлага горим)
// ══════════════════════════════════════════════════════════
function selectAns(btn, containerId) {
  const container = document.getElementById(containerId);
  const wrapper   = btn.closest('[data-answered]');
  if (!wrapper || wrapper.dataset.answered === 'true') return;
  wrapper.dataset.answered = 'true';

  const isCorrect = btn.dataset.correct === '1';
  const idx = containerId.replace('qi-', '');

  container.querySelectorAll('.ans-opt').forEach(b => b.classList.add('locked'));
  btn.classList.add(isCorrect ? 'correct' : 'wrong');
  if (!isCorrect) {
    container.querySelectorAll('.ans-opt[data-correct="1"]').forEach(b => b.classList.add('reveal-correct'));
  }

  const fb = document.getElementById('fb-' + idx);
  if (fb) {
    fb.className = 'feedback-box ' + (isCorrect ? 'fb-ok' : 'fb-err');
    fb.textContent = isCorrect ? '✅ Зөв! Сайн боллоо.' : '❌ Буруу. Зөв хариулт ногоогоор тэмдэглэгдлээ.';
    fb.style.display = 'block';
  }
  const expl = document.getElementById('expl-' + idx);
  if (expl) expl.style.display = 'block';
  const retry = document.getElementById('retry-' + idx);
  if (retry) retry.style.display = 'block';
}

function retryQI(idx) {
  const wrapper = document.getElementById('ansi-' + idx);
  if (wrapper) wrapper.dataset.answered = 'false';
  const container = document.getElementById('qi-' + idx);
  if (container) container.querySelectorAll('.ans-opt').forEach(b =>
    b.classList.remove('locked','correct','wrong','reveal-correct'));
  const fb = document.getElementById('fb-' + idx);
  if (fb) { fb.style.display = 'none'; fb.textContent = ''; fb.className = 'feedback-box'; }
  const expl = document.getElementById('expl-' + idx);
  if (expl) expl.style.display = 'none';
  const retry = document.getElementById('retry-' + idx);
  if (retry) retry.style.display = 'none';
}

// ══════════════════════════════════════════════════════════
//  CONFIG PANEL
// ══════════════════════════════════════════════════════════
function refreshCPChips(max) {
  document.querySelectorAll('.cradio').forEach(r => {
    const n = parseInt(r.value), ok = n <= max;
    r.disabled = !ok;
    const chip = r.nextElementSibling;
    if (chip) chip.style.opacity = ok ? '1' : '0.35';
    if (!ok && r.checked) {
      r.checked = false;
      const def = document.querySelector('.cradio:not([disabled])');
      if (def) { def.checked = true; highlightChip(def); }
    }
  });
  const ch = document.querySelector('.cradio:checked');
  if (ch) highlightChip(ch);
}

function highlightChip(r) {
  document.querySelectorAll('.cchip').forEach(c => {
    c.style.background = 'var(--surface-2)'; c.style.color = 'var(--text-2)'; c.style.borderColor = 'var(--border)';
  });
  const chip = r.nextElementSibling;
  if (chip) { chip.style.background = curColor; chip.style.color = '#fff'; chip.style.borderColor = curColor; }
}

function setCPCount(v) {
  document.querySelectorAll('.cradio').forEach(r => { r.checked = false; r.disabled = true; });
  document.querySelectorAll('.cchip').forEach(c => {
    c.style.background = 'var(--surface-2)'; c.style.color = 'var(--text-2)'; c.style.borderColor = 'var(--border)';
  });
  let h = document.getElementById('hcc');
  if (!h) {
    h = document.createElement('input'); h.type = 'hidden'; h.name = 'count'; h.id = 'hcc';
    document.getElementById('cp-form').appendChild(h);
  }
  h.value = v;
  updateCPLabel();
}

function updateCPLabel() {
  const cr = document.querySelector('.cradio:checked');
  const hc = document.getElementById('hcc');
  const n  = hc?.value || cr?.value || 10;
  const l  = document.getElementById('cp-lbl');
  if (l) l.textContent = '(' + n + ' асуулт)';
}

document.querySelectorAll('.dradio').forEach(r => {
  r.addEventListener('change', () => {
    document.querySelectorAll('.dlbl').forEach(l => {
      l.style.background = 'var(--surface-2)'; l.style.borderColor = 'var(--border)';
    });
    const lbl = r.closest('.dlbl');
    lbl.style.background  = r.dataset.color + '15';
    lbl.style.borderColor = r.dataset.color;
  });
});

document.querySelectorAll('.cradio').forEach(r => {
  r.addEventListener('change', () => {
    highlightChip(r);
    const cc = document.getElementById('cp-custom'); if (cc) cc.value = '';
    const hc = document.getElementById('hcc'); if (hc) hc.remove();
    document.querySelectorAll('.cradio').forEach(x => { if (parseInt(x.value) <= (curQs.length || 999)) x.disabled = false; });
    updateCPLabel();
  });
});

// ══════════════════════════════════════════════════════════
//  UTIL
// ══════════════════════════════════════════════════════════
function escHtml(s) {
  return String(s)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}
</script>
@endpush
@endsection
