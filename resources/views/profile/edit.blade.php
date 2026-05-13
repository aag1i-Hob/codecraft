@extends('layouts.app')
@section('title', 'Профайл')
@section('page-title', 'Профайл')

@push('styles')
<style>
/* ══ Tab ══════════════════════════════════════════════ */
.ptab {
  padding:10px 18px; border-radius:10px; font-size:13px; font-weight:700;
  border:1.5px solid var(--border); background:var(--surface-2);
  color:var(--text-2); cursor:pointer; transition:all .15s; white-space:nowrap;
}
.ptab.active {
  background:var(--accent); color:#fff; border-color:var(--accent);
  box-shadow:0 3px 12px rgba(99,102,241,.35);
}
.ptab-pane { display:none; }
.ptab-pane.active { display:block; animation:fadeIn .2s ease; }
@keyframes fadeIn { from{opacity:0;transform:translateY(6px)} to{opacity:1;transform:translateY(0)} }

/* ══ Stat card ═════════════════════════════════════════ */
.stat-card {
  background:var(--card); border:1.5px solid var(--border);
  border-radius:16px; padding:20px;
  display:flex; flex-direction:column; gap:6px;
}
.stat-num  { font-size:26px; font-weight:900; color:var(--text); line-height:1; }
.stat-lbl  { font-size:12px; color:var(--text-3); font-weight:600; }

/* ══ Session row ═══════════════════════════════════════ */
.sess-row {
  display:grid;
  grid-template-columns: 2fr 1.2fr 80px 80px 90px 90px 70px 90px;
  gap:12px; align-items:center;
  padding:12px 16px; border-bottom:1px solid var(--border);
  font-size:13px; transition:background .12s;
}
.sess-row:hover { background:var(--surface-2); }
.sess-row.hdr {
  font-size:11px; font-weight:800; color:var(--text-3);
  text-transform:uppercase; letter-spacing:.05em;
  background:var(--surface-2); border-radius:10px 10px 0 0;
}

/* ══ Grade badge ═══════════════════════════════════════ */
.grade-badge {
  display:inline-flex; align-items:center; justify-content:center;
  width:34px; height:34px; border-radius:9px;
  font-size:14px; font-weight:900;
}

/* ══ Activity grid ═════════════════════════════════════ */
.act-cell {
  width:18px; height:18px; border-radius:4px;
  background:var(--border); transition:all .15s;
}
.act-cell.c1 { background:rgba(99,102,241,.25); }
.act-cell.c2 { background:rgba(99,102,241,.5); }
.act-cell.c3 { background:rgba(99,102,241,.8); }
.act-cell.c4 { background:#6366f1; }

/* ══ Wrong Q card ══════════════════════════════════════ */
.wq-card {
  background:var(--card); border:1.5px solid var(--border);
  border-radius:14px; overflow:hidden; transition:border-color .15s;
}
.ans-opt {
  display:flex; align-items:center; gap:10px;
  padding:9px 12px; border-radius:9px;
  border:1.5px solid var(--border); background:var(--surface-2);
  cursor:pointer; transition:all .15s; user-select:none;
}
.ans-opt:hover:not(.locked) { border-color:rgba(99,102,241,.4); background:rgba(99,102,241,.05); }
.ans-opt.correct   { border-color:#10b981!important; background:rgba(16,185,129,.08)!important; }
.ans-opt.wrong     { border-color:rgba(239,68,68,.4)!important; background:rgba(239,68,68,.06)!important; }
.ans-opt.reveal    { border-color:#10b981!important; background:rgba(16,185,129,.08)!important; }
.ans-opt.locked    { cursor:default; pointer-events:none; }
.ans-key {
  width:26px; height:26px; border-radius:7px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
  font-size:12px; font-weight:900;
  background:var(--surface); color:var(--text-3); border:1px solid var(--border); transition:all .15s;
}
.ans-opt.correct .ans-key { background:#10b981; color:#fff; border-color:#10b981; }
.ans-opt.wrong   .ans-key { background:#ef4444; color:#fff; border-color:#ef4444; }
.ans-opt.reveal  .ans-key { background:#10b981; color:#fff; border-color:#10b981; }
.ans-text { font-size:13px; color:var(--text-2); line-height:1.4; }
.ans-opt.correct .ans-text { color:#10b981; font-weight:700; }
.ans-opt.wrong   .ans-text { color:#ef4444; }
.ans-opt.reveal  .ans-text { color:#10b981; font-weight:700; }
.fb-box { display:none; margin-top:8px; padding:9px 12px; border-radius:8px; font-size:12px; }
.fb-ok  { background:rgba(16,185,129,.1); border:1px solid rgba(16,185,129,.25); color:#10b981; }
.fb-err { background:rgba(239,68,68,.08); border:1px solid rgba(239,68,68,.2);  color:#ef4444; }
.expl-box { display:none; margin-top:6px; padding:8px 12px; border-radius:8px;
  background:rgba(99,102,241,.06); border:1px solid rgba(99,102,241,.15);
  font-size:12px; color:var(--text-3); line-height:1.5; }

/* ══ Progress bar ══════════════════════════════════════ */
.prog-bar { height:8px; border-radius:99px; background:var(--border); overflow:hidden; }
.prog-fill { height:100%; border-radius:99px; transition:width .6s ease; }

/* ══ Responsive ════════════════════════════════════════ */
@media(max-width:900px){
  .sess-row { grid-template-columns:1fr 1fr 60px 70px 70px; }
  .sess-row > *:nth-child(n+6) { display:none; }
}
</style>
@endpush

@section('content')
@php
  $xpTarget = (($user->level ?? 1)) * 500 + 2500;
  $xpPct    = min(100, round(($user->xp_points ?? 0) / $xpTarget * 100));
  $gradeColors = [
    'A' => ['#10b981','rgba(16,185,129,.12)'],
    'B' => ['#3b82f6','rgba(59,130,246,.12)'],
    'C' => ['#f59e0b','rgba(245,158,11,.12)'],
    'D' => ['#f97316','rgba(249,115,22,.12)'],
    'F' => ['#ef4444','rgba(239,68,68,.12)'],
  ];
@endphp

{{-- ══ PROFILE HEADER ══════════════════════════════════ --}}
<div class="ey-profile-header ey-mb-lg">
  <div style="position:relative;z-index:1;">
    <div style="display:flex;align-items:flex-end;gap:16px;margin-bottom:0;">
      <div style="position:relative;">
        <div class="ey-avatar-ring"></div>
        <div class="ey-avatar-lg">{{ substr($user->name, 0, 2) }}</div>
        <div class="ey-online-dot"></div>
      </div>
      <div style="padding-bottom:8px;">
        <div style="font-family:var(--font-heading);font-size:22px;font-weight:800;color:#fff;">{{ $user->name }}</div>
        <div style="font-size:12px;color:rgba(255,255,255,.45);margin-top:2px;">{{ $user->email }}</div>
        <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap;">
          @if($user->isPremium())<span class="ey-badge ey-badge-premium">⭐ Premium</span>@endif
          <span class="ey-badge ey-badge-dark">🏆 Lv.{{ $user->level ?? 1 }}</span>
          <span class="ey-badge ey-badge-dark">💎 {{ number_format($user->xp_points ?? 0) }} XP</span>
          @if($user->school)<span class="ey-badge ey-badge-dark">🏫 {{ $user->school }}</span>@endif
        </div>
      </div>
    </div>
    <div style="padding:16px 0 20px;">
      <div style="display:flex;justify-content:space-between;font-size:12px;color:rgba(255,255,255,.4);margin-bottom:6px;">
        <span>Lv.{{ $user->level ?? 1 }} → Lv.{{ ($user->level ?? 1) + 1 }}</span>
        <span>{{ number_format($user->xp_points ?? 0) }} / {{ number_format($xpTarget) }} XP</span>
      </div>
      <div style="height:6px;background:rgba(255,255,255,.1);border-radius:3px;overflow:hidden;">
        <div style="height:100%;width:{{ $xpPct }}%;background:linear-gradient(90deg,var(--accent),var(--accent2));border-radius:3px;"></div>
      </div>
    </div>
  </div>
</div>

{{-- ══ TABS ═════════════════════════════════════════════ --}}
<div style="display:flex;gap:8px;margin-bottom:22px;flex-wrap:wrap;">
  <button class="ptab active" onclick="showTab('stats')">📊 Статистик</button>
  <button class="ptab" onclick="showTab('history')">📋 Тестийн түүх</button>
  <button class="ptab" onclick="showTab('top')">🏆 Шилдэг тестүүд</button>
  <button class="ptab" onclick="showTab('retry')">🔄 Буруу асуултууд</button>
  <button class="ptab" onclick="showTab('settings')">⚙️ Тохиргоо</button>
</div>

{{-- ══ TAB 1: СТАТИСТИК ════════════════════════════════ --}}
<div class="ptab-pane active" id="tab-stats">

  {{-- Ерөнхий тоо ─────────────────────────────────── --}}
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-bottom:22px;">
    @foreach([
      ['🎯','Нийт тест','total','', $totalExams],
      ['❓','Нийт асуулт','','', $totalQuestions],
      ['✅','Зөв хариулт','green','', $totalCorrect],
      ['❌','Буруу хариулт','red','', $totalWrong],
      ['📈','Дундаж оноо','','%', $avgPercent],
      ['⏱','Нийт хугацаа','','', gmdate('H:i', $totalTime ?? 0)],
    ] as [$icon,$lbl,$color,$suffix,$val])
    <div class="stat-card">
      <div style="font-size:22px;">{{ $icon }}</div>
      <div class="stat-num"
           style="{{ $color==='green'?'color:#10b981;':($color==='red'?'color:#ef4444;':'') }}">
        {{ $val }}{{ $suffix }}
      </div>
      <div class="stat-lbl">{{ $lbl }}</div>
    </div>
    @endforeach
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:22px;">

    {{-- Сүүлийн 14 өдрийн идэвхи ────────────────────── --}}
    <div style="background:var(--card);border:1.5px solid var(--border);border-radius:16px;padding:20px;">
      <div style="font-size:13px;font-weight:900;color:var(--text);margin-bottom:14px;">📅 Сүүлийн 14 хоногийн идэвхи</div>
      <div style="display:flex;gap:6px;align-items:flex-end;flex-wrap:wrap;">
        @foreach($activityDays as $date => $cnt)
        @php
          $cls = $cnt === 0 ? '' : ($cnt === 1 ? 'c1' : ($cnt === 2 ? 'c2' : ($cnt === 3 ? 'c3' : 'c4')));
          $day = \Carbon\Carbon::parse($date)->format('m/d');
        @endphp
        <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
          <span style="font-size:9px;color:var(--text-muted);">{{ $cnt > 0 ? $cnt : '' }}</span>
          <div class="act-cell {{ $cls }}" title="{{ $day }}: {{ $cnt }} тест"></div>
          <span style="font-size:9px;color:var(--text-muted);">{{ substr($day,-2) }}</span>
        </div>
        @endforeach
      </div>
      <div style="display:flex;gap:10px;margin-top:12px;align-items:center;">
        <span style="font-size:11px;color:var(--text-muted);">Цөөн</span>
        @foreach(['','c1','c2','c3','c4'] as $c)
        <div class="act-cell {{ $c }}" style="width:14px;height:14px;"></div>
        @endforeach
        <span style="font-size:11px;color:var(--text-muted);">Олон</span>
      </div>
    </div>

    {{-- Хичээлийн дундаж ─────────────────────────────── --}}
    <div style="background:var(--card);border:1.5px solid var(--border);border-radius:16px;padding:20px;">
      <div style="font-size:13px;font-weight:900;color:var(--text);margin-bottom:14px;">📚 Хичээл тус бүрийн дундаж</div>
      @if($subjectStats->isEmpty())
      <div style="text-align:center;padding:20px;color:var(--text-3);font-size:13px;">Тест өгөөгүй байна</div>
      @else
      <div style="display:flex;flex-direction:column;gap:10px;">
        @foreach($subjectStats as $name => $st)
        <div>
          <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
            <span style="font-size:12px;font-weight:700;color:var(--text);">{{ $st['icon'] }} {{ $name }}</span>
            <span style="font-size:12px;font-weight:800;color:{{ $st['color'] }};">{{ $st['avg'] }}%</span>
          </div>
          <div class="prog-bar">
            <div class="prog-fill" style="width:{{ $st['avg'] }}%;background:{{ $st['color'] }};"></div>
          </div>
          <div style="font-size:10px;color:var(--text-muted);margin-top:2px;">
            {{ $st['count'] }} тест · Хамгийн өндөр: {{ $st['best'] }}%
          </div>
        </div>
        @endforeach
      </div>
      @endif
    </div>
  </div>

  {{-- Хамгийн сайн үзүүлэлт ─────────────────────────── --}}
  @if($bestSession)
  <div style="background:linear-gradient(135deg,rgba(16,185,129,.08),rgba(16,185,129,.03));
              border:1.5px solid rgba(16,185,129,.2);border-radius:16px;padding:20px;
              display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
    <div style="font-size:36px;">🏆</div>
    <div style="flex:1;">
      <div style="font-size:11px;font-weight:700;color:#10b981;text-transform:uppercase;letter-spacing:.05em;margin-bottom:3px;">Хамгийн сайн үр дүн</div>
      <div style="font-size:16px;font-weight:900;color:var(--text);">
        {{ Str::limit($bestSession->exam->title_mn ?? $bestSession->exam->title, 50) }}
      </div>
      <div style="font-size:12px;color:var(--text-3);margin-top:3px;">
        {{ $bestSession->exam->subject?->name_mn ?? '' }}
        · {{ $bestSession->score }}/{{ $bestSession->total_questions }} зөв
        · {{ $bestSession->completed_at?->format('Y.m.d') }}
      </div>
    </div>
    <div style="text-align:center;">
      <div style="font-size:36px;font-weight:900;color:#10b981;">{{ $bestSession->percentage }}%</div>
      <a href="{{ route('exams.results', $bestSession) }}"
         style="font-size:12px;color:#10b981;text-decoration:none;font-weight:700;">Дэлгэрэнгүй →</a>
    </div>
  </div>
  @endif
</div>

{{-- ══ TAB 2: ТЕСТИЙН ТҮҮХ ═════════════════════════════ --}}
<div class="ptab-pane" id="tab-history">

  {{-- Шүүлтүүр ─────────────────────────────────────── --}}
  <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;align-items:center;">
    <input type="text" id="hist-search" placeholder="🔍 Хайх..."
           style="padding:8px 14px;border-radius:10px;border:1.5px solid var(--border);
                  background:var(--surface-2);color:var(--text);font-size:13px;flex:1;max-width:260px;"
           oninput="filterHistory()">
    <select id="hist-grade" onchange="filterHistory()"
            style="padding:8px 14px;border-radius:10px;border:1.5px solid var(--border);
                   background:var(--surface-2);color:var(--text);font-size:13px;">
      <option value="">Бүх дүн</option>
      @foreach(['A','B','C','D','F'] as $g)
      <option value="{{ $g }}">{{ $g }} дүн</option>
      @endforeach
    </select>
    <span style="font-size:12px;color:var(--text-3);margin-left:4px;" id="hist-count"></span>
  </div>

  @if($sessions->isEmpty())
  <div style="text-align:center;padding:60px;color:var(--text-3);">
    <div style="font-size:48px;margin-bottom:12px;">📝</div>
    <div style="font-size:15px;font-weight:700;">Тест өгөөгүй байна</div>
    <a href="{{ route('exams.index') }}" style="display:inline-block;margin-top:14px;padding:10px 22px;
       border-radius:10px;background:var(--accent);color:#fff;text-decoration:none;font-weight:700;font-size:13px;">
      ▶ Тест өгөх
    </a>
  </div>
  @else
  <div style="background:var(--card);border:1.5px solid var(--border);border-radius:16px;overflow:hidden;">
    <div class="sess-row hdr">
      <span>Тест</span>
      <span>Хичээл / Сэдэв</span>
      <span>Дүн</span>
      <span>Оноо</span>
      <span>Зөв / Буруу</span>
      <span>Хүндрэл</span>
      <span>Хугацаа</span>
      <span>Огноо</span>
    </div>
    <div id="hist-rows">
      @foreach($sessions as $s)
      @php
        $gc = $gradeColors[$s->grade] ?? ['#94a3b8','rgba(148,163,184,.1)'];
        $wrong = ($s->total_questions ?? 0) - ($s->score ?? 0);
        $diff  = $s->exam->difficulty ?? 'mixed';
        $diffLabel = ['easy'=>'🟢 Хялбар','medium'=>'🟡 Дундаж','hard'=>'🔴 Хэцүү','mixed'=>'🎲 Холимог'][$diff] ?? $diff;
      @endphp
      <div class="sess-row"
           data-title="{{ strtolower($s->exam->title_mn ?? $s->exam->title) }}"
           data-subj="{{ strtolower($s->exam->subject?->name_mn ?? '') }}"
           data-grade="{{ $s->grade }}">
        <div>
          <a href="{{ route('exams.results', $s) }}"
             style="font-size:13px;font-weight:700;color:var(--text);text-decoration:none;"
             onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--text)'">
            {{ Str::limit($s->exam->title_mn ?? $s->exam->title, 40) }}
          </a>
        </div>
        <div style="font-size:12px;color:var(--text-3);">
          <div>{{ $s->exam->subject?->name_mn ?? '—' }}</div>
        </div>
        <div>
          <div class="grade-badge" style="background:{{ $gc[1] }};color:{{ $gc[0] }};">{{ $s->grade }}</div>
          <div style="font-size:11px;color:{{ $gc[0] }};font-weight:700;margin-top:2px;">{{ $s->percentage }}%</div>
        </div>
        <div>
          <div style="font-size:13px;font-weight:800;color:var(--text);">{{ $s->score }}/{{ $s->total_questions }}</div>
          <div class="prog-bar" style="margin-top:4px;width:70px;">
            <div class="prog-fill" style="width:{{ $s->percentage }}%;background:{{ $gc[0] }};"></div>
          </div>
        </div>
        <div style="font-size:12px;">
          <span style="color:#10b981;font-weight:700;">✅ {{ $s->score }}</span>
          <span style="color:var(--text-muted);margin:0 3px;">/</span>
          <span style="color:#ef4444;font-weight:700;">❌ {{ $wrong }}</span>
        </div>
        <div style="font-size:12px;color:var(--text-3);">{{ $diffLabel }}</div>
        <div style="font-size:12px;color:var(--text-3);">{{ gmdate('i:s', $s->time_taken ?? 0) }}</div>
        <div>
          <div style="font-size:11px;color:var(--text-3);">{{ $s->completed_at?->format('Y.m.d') }}</div>
          <div style="font-size:10px;color:var(--text-muted);">{{ $s->completed_at?->format('H:i') }}</div>
          <a href="{{ route('exams.results', $s) }}"
             style="font-size:11px;color:var(--accent);text-decoration:none;font-weight:700;">Харах →</a>
        </div>
      </div>
      @endforeach
    </div>
  </div>
  @endif
</div>

{{-- ══ TAB 3: ШИЛДЭГ 5 ════════════════════════════════ --}}
<div class="ptab-pane" id="tab-top">
  <div style="font-size:13px;font-weight:900;color:var(--text);margin-bottom:16px;">
    🏆 Хамгийн өндөр оноотой тестүүд
  </div>
  @if($topSessions->isEmpty())
  <div style="text-align:center;padding:60px;color:var(--text-3);">
    <div style="font-size:40px;margin-bottom:12px;">🏆</div>
    <div>Тест өгөөгүй байна</div>
  </div>
  @else
  <div style="display:flex;flex-direction:column;gap:12px;">
    @foreach($topSessions as $rank => $s)
    @php
      $gc  = $gradeColors[$s->grade] ?? ['#94a3b8','rgba(148,163,184,.1)'];
      $medals = ['🥇','🥈','🥉','4️⃣','5️⃣'];
      $wrong = ($s->total_questions ?? 0) - ($s->score ?? 0);
    @endphp
    <div style="background:var(--card);border:1.5px solid var(--border);border-radius:16px;padding:20px;
                display:flex;align-items:center;gap:16px;flex-wrap:wrap;
                {{ $rank===0 ? 'border-color:#f59e0b;background:rgba(245,158,11,.04);' : '' }}">
      <div style="font-size:28px;flex-shrink:0;">{{ $medals[$rank] ?? ($rank+1).'.' }}</div>
      <div style="flex:1;min-width:0;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:3px;">
          {{ Str::limit($s->exam->title_mn ?? $s->exam->title, 55) }}
        </div>
        <div style="font-size:12px;color:var(--text-3);display:flex;gap:14px;flex-wrap:wrap;">
          <span>📚 {{ $s->exam->subject?->name_mn ?? '—' }}</span>
          <span>❓ {{ $s->total_questions }} асуулт</span>
          <span style="color:#10b981;">✅ {{ $s->score }} зөв</span>
          <span style="color:#ef4444;">❌ {{ $wrong }} буруу</span>
          <span>⏱ {{ gmdate('i:s', $s->time_taken ?? 0) }}</span>
          <span>📅 {{ $s->completed_at?->format('Y.m.d') }}</span>
        </div>
        <div class="prog-bar" style="margin-top:8px;">
          <div class="prog-fill" style="width:{{ $s->percentage }}%;background:{{ $gc[0] }};"></div>
        </div>
      </div>
      <div style="text-align:center;flex-shrink:0;">
        <div style="font-size:30px;font-weight:900;color:{{ $gc[0] }};">{{ $s->percentage }}%</div>
        <div class="grade-badge" style="background:{{ $gc[1] }};color:{{ $gc[0] }};margin:4px auto;">{{ $s->grade }}</div>
        <a href="{{ route('exams.results', $s) }}"
           style="font-size:12px;color:var(--accent);text-decoration:none;font-weight:700;display:block;margin-top:4px;">
          Дэлгэрэнгүй →
        </a>
      </div>
    </div>
    @endforeach
  </div>
  @endif
</div>

{{-- ══ TAB 4: БУРУУ АСУУЛТУУД (дахин ажиллах) ════════ --}}
<div class="ptab-pane" id="tab-retry">
  <div style="font-size:13px;font-weight:900;color:var(--text);margin-bottom:6px;">
    🔄 Буруу хийсэн асуултуудыг дахин ажиллах
  </div>
  <div style="font-size:12px;color:var(--text-3);margin-bottom:16px;">
    Хариулт нуугдсан байна — өөрөө бодоод дарж шалгаарай
  </div>
  @if($wrongQuestions->isEmpty())
  <div style="text-align:center;padding:60px;color:var(--text-3);">
    <div style="font-size:40px;margin-bottom:12px;">🎉</div>
    <div style="font-size:15px;font-weight:700;">Буруу хариулт байхгүй байна</div>
    <div style="font-size:13px;margin-top:6px;">Тест өгсний дараа буруу хариултууд энд харагдана</div>
  </div>
  @else
  <div style="display:flex;flex-direction:column;gap:12px;">
    @foreach($wrongQuestions as $ri => $resp)
    @php $q = $resp->question; if(!$q) continue; @endphp
    <div class="wq-card">
      <div style="padding:16px 16px 0;">
        <div style="display:flex;align-items:flex-start;gap:10px;margin-bottom:12px;">
          <div style="width:26px;height:26px;border-radius:7px;background:rgba(239,68,68,.12);
                      display:flex;align-items:center;justify-content:center;
                      font-size:11px;font-weight:900;color:#ef4444;flex-shrink:0;margin-top:2px;">
            {{ $ri+1 }}
          </div>
          <div style="flex:1;">
            <div style="font-size:13px;font-weight:700;color:var(--text);line-height:1.55;">
              {{ $q->body }}
            </div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;display:flex;gap:10px;">
              @if($q->subject)<span>📚 {{ $q->subject->name_mn ?? $q->subject->name }}</span>@endif
              @if($q->topic)<span>📌 {{ $q->topic->name_mn ?? $q->topic->name }}</span>@endif
              <span>{{ ['easy'=>'🟢 Хялбар','medium'=>'🟡 Дундаж','hard'=>'🔴 Хэцүү'][$q->difficulty] ?? $q->difficulty }}</span>
            </div>
          </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:12px;" id="wq-ans-{{ $ri }}">
          @foreach($q->answers->sortBy('label') as $ans)
          <div class="ans-opt"
               data-correct="{{ $ans->is_correct ? '1' : '0' }}"
               onclick="wqSelect(this, {{ $ri }})">
            <span class="ans-key">{{ $ans->label }}</span>
            <span class="ans-text">{{ $ans->body }}</span>
          </div>
          @endforeach
        </div>
        <div class="fb-box" id="wq-fb-{{ $ri }}"></div>
        @if($q->explanation)
        <div class="expl-box" id="wq-expl-{{ $ri }}">
          💡 <strong style="color:var(--accent);">Тайлбар:</strong> {{ $q->explanation }}
        </div>
        @endif
        <div id="wq-retry-{{ $ri }}" style="display:none;padding-bottom:12px;padding-top:6px;">
          <button onclick="wqRetry({{ $ri }})"
                  style="font-size:12px;font-weight:700;padding:5px 12px;border-radius:7px;
                         border:1.5px solid var(--border);background:var(--surface-2);
                         color:var(--text-2);cursor:pointer;">
            🔄 Дахин оролдох
          </button>
        </div>
      </div>
    </div>
    @endforeach
  </div>
  @endif
</div>

{{-- ══ TAB 5: ТОХИРГОО ════════════════════════════════ --}}
<div class="ptab-pane" id="tab-settings">
  <div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;">
    <div style="display:flex;flex-direction:column;gap:16px;">

      {{-- Мэдээлэл засах --}}
      <div style="background:var(--card);border:1.5px solid var(--border);border-radius:16px;overflow:hidden;">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:14px;font-weight:900;color:var(--text);">✏️ Мэдээлэл засах</div>
        <div style="padding:20px;">
          @if(session('status') === 'profile-updated')
          <div class="ey-alert ey-alert-success ey-mb-md">✅ Мэдээлэл хадгалагдлаа!</div>
          @endif
          <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf @method('PATCH')
            <div class="ey-grid-2">
              <div class="ey-form-group">
                <label class="ey-label">Нэр</label>
                <input type="text" name="name" class="ey-input" value="{{ old('name', $user->name) }}" required>
              </div>
              <div class="ey-form-group">
                <label class="ey-label">Имэйл</label>
                <input type="email" name="email" class="ey-input" value="{{ old('email', $user->email) }}" required>
              </div>
              <div class="ey-form-group">
                <label class="ey-label">Сургууль</label>
                <input type="text" name="school" class="ey-input" value="{{ old('school', $user->school) }}" placeholder="Сургуулийн нэр">
              </div>
              <div class="ey-form-group">
                <label class="ey-label">Анги</label>
                <select name="grade" class="ey-select">
                  <option value="">Сонгох</option>
                  @foreach(range(9,12) as $g)
                  <option value="{{ $g }}" {{ ($user->grade ?? '') == $g ? 'selected' : '' }}>{{ $g }}-р анги</option>
                  @endforeach
                </select>
              </div>
              <div class="ey-form-group">
                <label class="ey-label">Хот/Аймаг</label>
                <input type="text" name="city" class="ey-input" value="{{ old('city', $user->city) }}" placeholder="Улаанбаатар">
              </div>
              <div class="ey-form-group">
                <label class="ey-label">ЭЕШ огноо</label>
                <input type="date" name="exam_date" class="ey-input" value="{{ old('exam_date', $user->exam_date) }}">
              </div>
            </div>
            <button type="submit" class="ey-btn ey-btn-primary">💾 Хадгалах</button>
          </form>
        </div>
      </div>

      {{-- Нууц үг --}}
      <div style="background:var(--card);border:1.5px solid var(--border);border-radius:16px;overflow:hidden;">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:14px;font-weight:900;color:var(--text);">🔒 Нууц үг солих</div>
        <div style="padding:20px;">
          @if(session('status') === 'password-updated')
          <div class="ey-alert ey-alert-success ey-mb-md">✅ Нууц үг шинэчлэгдлээ!</div>
          @endif
          <form method="POST" action="{{ route('password.update') }}">
            @csrf @method('PUT')
            <div class="ey-form-group">
              <label class="ey-label">Одоогийн нууц үг</label>
              <input type="password" name="current_password" class="ey-input" required>
            </div>
            <div class="ey-form-group">
              <label class="ey-label">Шинэ нууц үг</label>
              <input type="password" name="password" class="ey-input" required>
            </div>
            <div class="ey-form-group">
              <label class="ey-label">Нууц үг давтах</label>
              <input type="password" name="password_confirmation" class="ey-input" required>
            </div>
            <button type="submit" class="ey-btn ey-btn-dark">🔒 Солих</button>
          </form>
        </div>
      </div>

    </div>

    {{-- Баруун тал --}}
    <div style="position:sticky;top:80px;display:flex;flex-direction:column;gap:14px;">
      <div class="ey-settings-group">
        <div class="ey-setting-item">
          <div class="ey-setting-icon" style="background:#fee2e2;">🔔</div>
          <div class="ey-setting-label">Мэдэгдэл</div>
          <button class="ey-toggle" id="toggle-notification"></button>
        </div>
        <div class="ey-setting-item">
          <div class="ey-setting-icon" style="background:#f3f4f6;">🌙</div>
          <div class="ey-setting-label">Харанхуй горим</div>
          <button class="ey-toggle" id="toggle-dark"></button>
        </div>
        <div class="ey-setting-item">
          <div class="ey-setting-icon" style="background:#dbeafe;">🔊</div>
          <div class="ey-setting-label">Дуу</div>
          <button class="ey-toggle" id="toggle-sound"></button>
        </div>
      </div>
      <div class="ey-settings-group">
        <div class="ey-setting-item">
          <div class="ey-setting-icon" style="background:#fef9c3;">⭐</div>
          <div class="ey-setting-label">Premium захиалга</div>
          <div class="ey-setting-val" style="color:{{ $user->isPremium() ? 'var(--green)' : 'var(--red)' }};">
            {{ $user->isPremium() ? 'Идэвхтэй' : 'Үгүй' }}
          </div>
        </div>
        <a href="{{ route('exams.history') }}" class="ey-setting-item" style="text-decoration:none;">
          <div class="ey-setting-icon" style="background:#ede9fe;">📋</div>
          <div class="ey-setting-label">Шалгалтын түүх</div>
          <span style="color:var(--text-muted);font-size:12px;">→</span>
        </a>
      </div>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="ey-btn ey-btn-danger ey-btn-full">🚪 Гарах</button>
      </form>
    </div>
  </div>
</div>

@push('scripts')
<script>
// ══ Tab switching ════════════════════════════════════════
function showTab(id) {
  document.querySelectorAll('.ptab-pane').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.ptab').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + id).classList.add('active');
  event.currentTarget.classList.add('active');
  if (id === 'history') updateHistCount();
}

// ══ History filter ═══════════════════════════════════════
function filterHistory() {
  var q  = (document.getElementById('hist-search')?.value || '').toLowerCase();
  var gr = (document.getElementById('hist-grade')?.value || '');
  var rows = document.querySelectorAll('#hist-rows .sess-row');
  var vis  = 0;
  rows.forEach(function(r) {
    var title = r.dataset.title || '';
    var subj  = r.dataset.subj  || '';
    var grade = r.dataset.grade || '';
    var show  = (!q || title.includes(q) || subj.includes(q)) && (!gr || grade === gr);
    r.style.display = show ? '' : 'none';
    if (show) vis++;
  });
  var el = document.getElementById('hist-count');
  if (el) el.textContent = vis + ' тест харагдаж байна';
}
function updateHistCount() {
  var rows = document.querySelectorAll('#hist-rows .sess-row');
  var el = document.getElementById('hist-count');
  if (el) el.textContent = rows.length + ' тест';
}

// ══ Wrong questions interaction ══════════════════════════
var wqAnswered = {};

window.wqSelect = function(btn, idx) {
  if (wqAnswered[idx]) return;
  wqAnswered[idx] = true;

  var wrap = document.getElementById('wq-ans-' + idx);
  wrap.querySelectorAll('.ans-opt').forEach(b => b.classList.add('locked'));

  var isCorrect = btn.dataset.correct === '1';
  btn.classList.add(isCorrect ? 'correct' : 'wrong');
  if (!isCorrect) {
    wrap.querySelectorAll('.ans-opt[data-correct="1"]').forEach(b => b.classList.add('reveal'));
  }

  var fb = document.getElementById('wq-fb-' + idx);
  if (fb) {
    fb.className = 'fb-box ' + (isCorrect ? 'fb-ok' : 'fb-err');
    fb.textContent = isCorrect ? '✅ Зөв! Сайн боллоо.' : '❌ Буруу. Зөв хариулт ногоогоор тэмдэглэгдлээ.';
    fb.style.display = 'block';
  }
  var expl = document.getElementById('wq-expl-' + idx);
  if (expl) expl.style.display = 'block';
  var retry = document.getElementById('wq-retry-' + idx);
  if (retry) retry.style.display = 'block';
};

window.wqRetry = function(idx) {
  wqAnswered[idx] = false;
  var wrap = document.getElementById('wq-ans-' + idx);
  wrap.querySelectorAll('.ans-opt').forEach(b =>
    b.classList.remove('locked','correct','wrong','reveal'));
  var fb = document.getElementById('wq-fb-' + idx);
  if (fb) { fb.style.display='none'; fb.textContent=''; fb.className='fb-box'; }
  var expl = document.getElementById('wq-expl-' + idx);
  if (expl) expl.style.display = 'none';
  var retry = document.getElementById('wq-retry-' + idx);
  if (retry) retry.style.display = 'none';
};

// ══ Settings toggles ════════════════════════════════════
(function(){
  var darkMode     = localStorage.getItem('ey-dark-mode') === '1';
  var soundEnabled = localStorage.getItem('ey-sound') !== '0';
  var notifEnabled = localStorage.getItem('ey-notification') === '1';

  var btnDark  = document.getElementById('toggle-dark');
  var btnSound = document.getElementById('toggle-sound');
  var btnNotif = document.getElementById('toggle-notification');

  function applyDark(on) {
    document.body.classList.toggle('dark-mode', on);
    if (btnDark) btnDark.classList.toggle('off', !on);
    localStorage.setItem('ey-dark-mode', on ? '1' : '0');
  }
  applyDark(darkMode);
  if (btnDark) btnDark.addEventListener('click', function(){
    darkMode = !darkMode; applyDark(darkMode);
    showToast(darkMode ? '🌙 Харанхуй горим асаагдлаа' : '☀️ Гэрэл горим асаагдлаа');
  });

  function applySound(on) {
    if (btnSound) btnSound.classList.toggle('off', !on);
    localStorage.setItem('ey-sound', on ? '1' : '0');
    soundEnabled = on;
  }
  applySound(soundEnabled);
  if (btnSound) btnSound.addEventListener('click', function(){
    soundEnabled = !soundEnabled; applySound(soundEnabled);
    showToast(soundEnabled ? '🔊 Дуу асаагдлаа' : '🔇 Дуу унтраагдлаа');
  });

  function applyNotif(on) {
    if (btnNotif) btnNotif.classList.toggle('off', !on);
    localStorage.setItem('ey-notification', on ? '1' : '0');
    notifEnabled = on;
  }
  if (typeof Notification !== 'undefined' && Notification.permission === 'granted') {
    applyNotif(notifEnabled);
  } else { applyNotif(false); }
  if (btnNotif) btnNotif.addEventListener('click', function(){
    if (typeof Notification === 'undefined') { showToast('❌ Таны browser дэмждэггүй'); return; }
    if (!notifEnabled || Notification.permission !== 'granted') {
      Notification.requestPermission().then(function(p){
        if (p === 'granted') { applyNotif(true); showToast('🔔 Мэдэгдэл асаагдлаа'); }
        else { applyNotif(false); showToast('❌ Зөвшөөрөгдсөнгүй'); }
      });
    } else { applyNotif(false); showToast('🔕 Мэдэгдэл унтраагдлаа'); }
  });

  function showToast(msg) {
    var e = document.getElementById('ey-ptoast'); if (e) e.remove();
    var t = document.createElement('div'); t.id = 'ey-ptoast';
    t.textContent = msg;
    t.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);'
      + 'background:rgba(20,20,30,.95);color:#fff;padding:12px 24px;border-radius:99px;'
      + 'font-size:14px;font-weight:600;z-index:9999;box-shadow:0 4px 24px rgba(0,0,0,.3);'
      + 'transition:opacity .3s;border:1px solid rgba(255,255,255,.1);';
    document.body.appendChild(t);
    setTimeout(function(){ t.style.opacity='0'; setTimeout(function(){ t.remove(); }, 300); }, 2200);
  }
})();

// URL-аас tab параметр уншиж шууд нээх
(function(){
  var h = window.location.hash;
  if (h === '#history') document.querySelector('.ptab:nth-child(2)').click();
  else if (h === '#retry') document.querySelector('.ptab:nth-child(4)').click();
})();
</script>
@endpush
@endsection
