@extends('layouts.app')
@section('title','Шалгалт')
@section('page-title','🎯 Шалгалт')

@section('content')

{{-- ── Info banner ────────────────────────────────────────────── --}}
<div class="ey-card-dark ey-mb-lg" style="padding:24px;">
  <div style="display:flex;align-items:flex-start;gap:20px;flex-wrap:wrap;">
    <div style="flex:1;min-width:240px;">
      <div style="display:inline-flex;align-items:center;gap:6px;background:rgba(79,70,229,.2);border:1px solid rgba(79,70,229,.3);color:#a5b4fc;padding:3px 11px;border-radius:999px;font-size:10px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;margin-bottom:12px;">ЭЕШ формат</div>
      <h2 style="font-family:var(--font-heading);font-size:22px;font-weight:700;color:#fff;margin-bottom:8px;">Жинхэнэ ЭЕШ-тэй<br><span style="color:#a5b4fc;">адил симуляц</span></h2>
      <p style="font-size:13px;color:rgba(255,255,255,.5);line-height:1.65;">Хугацаатай, оноотой, дүнтэй — ЭЕШ-д бэлдэх хамгийн үр дүнтэй арга.</p>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:10px;flex:1;min-width:240px;">
      @foreach($blueprint as $name => $info)
      <div style="background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:14px;padding:14px;text-align:center;">
        <div style="font-family:var(--font-heading);font-size:22px;font-weight:700;color:#818cf8;margin-bottom:4px;">{{ $info['questions'] }}</div>
        <div style="font-size:12px;font-weight:600;color:rgba(255,255,255,.75);margin-bottom:3px;">{{ $name }}</div>
        <div style="font-size:10px;color:rgba(255,255,255,.35);">⏱ {{ $info['minutes'] }} мин</div>
      </div>
      @endforeach
    </div>
  </div>
</div>

{{-- ════════════════════════════════════════════════════════════
     3 АЛХАМТ WIZARD
     ════════════════════════════════════════════════════════════ --}}
<div style="display:grid;grid-template-columns:220px 1fr;gap:20px;align-items:start;">

  {{-- ── Хичээл sidebar ───────────────────────────────────────── --}}
  <div style="position:sticky;top:78px;">
    <div class="ey-card">
      <div class="ey-card-header"><span class="ey-card-title">📚 Хичээл сонгох</span></div>
      <div style="display:flex;flex-direction:column;padding:6px;">
        @foreach($subjects as $subj)
        @php $isActive = request('subject') == $subj->id; @endphp
        <a href="{{ route('mock.index', ['subject' => $subj->id]) }}"
           style="padding:9px 12px;font-size:13px;font-weight:{{ $isActive ? '700' : '500' }};
                  color:{{ $isActive ? ($subj->color ?? 'var(--accent)') : 'var(--text-2)' }};
                  text-decoration:none;border-radius:var(--radius-sm);
                  background:{{ $isActive ? ($subj->color ?? 'var(--accent)').'18' : 'transparent' }};
                  margin-bottom:2px;display:flex;align-items:center;justify-content:space-between;
                  border-left:{{ $isActive ? '3px solid '.($subj->color ?? 'var(--accent)') : '3px solid transparent' }};
                  padding-left:{{ $isActive ? '9px' : '12px' }};">
          <span style="display:flex;align-items:center;gap:7px;">
            <span style="font-size:15px;">{{ $subj->icon ?? '📖' }}</span>
            <span>{{ $subj->name_mn }}</span>
          </span>
          @if($subj->eyesh_count > 0)
          <span style="font-size:10px;background:var(--surface-2);padding:1px 6px;border-radius:99px;color:var(--text-muted);">{{ $subj->eyesh_count }}</span>
          @endif
        </a>
        @endforeach
      </div>
    </div>
    <div style="margin-top:10px;">
      <a href="{{ route('mock.index') }}" class="ey-btn ey-btn-outline" style="width:100%;text-align:center;font-size:12px;">📋 Шалгалтын түүх</a>
    </div>
  </div>

  {{-- ── Баруун: алхамууд ─────────────────────────────────────── --}}
  <div>

    @if(!$selectedSubject)
    {{-- Хичээл сонгоогүй --}}
    <div class="ey-card" style="border:2px dashed var(--border);text-align:center;padding:48px 32px;">
      <div style="font-size:52px;margin-bottom:16px;">🎯</div>
      <div style="font-size:20px;font-weight:900;color:var(--text);margin-bottom:8px;">Шалгалтаа эхлүүлэх</div>
      <div style="font-size:14px;color:var(--text-3);max-width:360px;margin:0 auto 24px;line-height:1.7;">
        Зүүн талаас <strong>хичээл</strong> сонгоод, <strong>жил</strong> болон <strong>хувилбар</strong>-аа тохируулаад шалгалтаа өгнө үү.
      </div>
      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
        @foreach($subjects->where('eyesh_count','>', 0)->take(4) as $subj)
        <a href="{{ route('mock.index', ['subject' => $subj->id]) }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border-radius:99px;
                  background:{{ ($subj->color ?? '#6366f1') }}18;border:1.5px solid {{ ($subj->color ?? '#6366f1') }}44;
                  color:{{ $subj->color ?? 'var(--accent)' }};font-size:13px;font-weight:700;text-decoration:none;">
          {{ $subj->icon ?? '📖' }} {{ $subj->name_mn }}
        </a>
        @endforeach
      </div>
    </div>

    @elseif($availableYears->isEmpty())
    {{-- Тухайн хичээлд асуулт байхгүй --}}
    <div class="ey-card" style="text-align:center;padding:40px 32px;">
      <div style="font-size:40px;margin-bottom:12px;">📭</div>
      <div style="font-size:16px;font-weight:700;color:var(--text);margin-bottom:6px;">{{ $selectedSubject->name_mn }}-д ЭЕШ архивын асуулт байхгүй</div>
      <div style="font-size:13px;color:var(--text-3);">Админ асуулт нэмэх хүртэл хүлээнэ үү.</div>
    </div>

    @elseif(!request('year'))
    {{-- ── АЛХАМ 2: Жил сонгох ───────────────────────────────── --}}
    <div style="margin-bottom:16px;">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
        <span style="width:24px;height:24px;border-radius:99px;background:var(--accent);color:#fff;font-size:12px;font-weight:800;display:flex;align-items:center;justify-content:center;">1</span>
        <span style="font-size:15px;font-weight:800;color:var(--text);">{{ $selectedSubject->icon }} {{ $selectedSubject->name_mn }}</span>
        <span style="font-size:12px;color:var(--text-3);">→ жил сонгоно уу</span>
      </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:12px;">
      @foreach($availableYears as $yr)
      @php
        $cnt = \App\Models\Question::where('source','eyesh_archive')
                 ->where('subject_id',$selectedSubject->id)
                 ->where('year',$yr)->where('is_active',true)->count();
        $color = $selectedSubject->color ?? '#6366f1';
      @endphp
      <a href="{{ route('mock.index', ['subject' => $selectedSubject->id, 'year' => $yr]) }}"
         style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;
                padding:20px 12px;border-radius:16px;text-decoration:none;
                background:{{ $color }}12;border:2px solid {{ $color }}30;
                transition:all .18s;cursor:pointer;"
         onmouseover="this.style.borderColor='{{ $color }}';this.style.background='{{ $color }}22';this.style.transform='translateY(-2px)'"
         onmouseout="this.style.borderColor='{{ $color }}30';this.style.background='{{ $color }}12';this.style.transform=''">
        <span style="font-size:22px;font-weight:900;color:{{ $color }};">{{ $yr }}</span>
        <span style="font-size:10px;color:var(--text-3);">{{ $cnt }} асуулт</span>
      </a>
      @endforeach
    </div>

    @else
    {{-- ── АЛХАМ 3: Хувилбар сонгох + Эхлүүлэх ──────────────── --}}
    @php $color = $selectedSubject->color ?? '#6366f1'; @endphp
    <div style="margin-bottom:16px;">
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <a href="{{ route('mock.index', ['subject' => $selectedSubject->id]) }}"
           style="font-size:13px;color:var(--text-3);text-decoration:none;background:var(--surface-2);padding:5px 10px;border-radius:8px;border:1px solid var(--border);">
          ← {{ $selectedSubject->icon }} {{ $selectedSubject->name_mn }}
        </a>
        <span style="color:var(--border);">›</span>
        <span style="font-size:15px;font-weight:800;color:{{ $color }};">📅 {{ $selectedYear }} он</span>
      </div>
    </div>

    <div class="ey-card">
      <div class="ey-card-header">
        <span class="ey-card-title">Хувилбар сонгоно уу</span>
        <span class="ey-badge ey-badge-accent">{{ count($variants) }} хувилбар</span>
      </div>
      <div class="ey-card-body">
        <p style="font-size:13px;color:var(--text-3);margin-bottom:20px;line-height:1.6;">
          ЭЕШ-ийн {{ $selectedYear }} оны {{ $selectedSubject->name_mn }} шалгалтын хувилбараа сонгоно уу.
          Хувилбар бүр адил асуултын сан ашиглана.
        </p>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:12px;margin-bottom:20px;">
          @foreach($variants as $v)
          <form method="POST" action="{{ route('mock.start') }}">
            @csrf
            <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">
            <input type="hidden" name="year" value="{{ $selectedYear }}">
            <input type="hidden" name="variant" value="{{ $v }}">
            <button type="submit"
                    style="width:100%;padding:24px 16px;border-radius:16px;border:2px solid {{ $color }}33;
                           background:{{ $color }}10;cursor:pointer;font-family:inherit;text-align:center;
                           transition:all .18s;"
                    onmouseover="this.style.borderColor='{{ $color }}';this.style.background='{{ $color }}20';this.style.transform='translateY(-2px)'"
                    onmouseout="this.style.borderColor='{{ $color }}33';this.style.background='{{ $color }}10';this.style.transform=''">
              <div style="font-size:32px;font-weight:900;color:{{ $color }};font-family:var(--font-heading);">{{ $v }}</div>
              <div style="font-size:12px;color:var(--text-3);margin-top:6px;">Хувилбар {{ $v }}</div>
            </button>
          </form>
          @endforeach
        </div>
        {{-- Хувилбаргүй (бүгд) эхлүүлэх --}}
        <div style="border-top:1px solid var(--border);padding-top:16px;text-align:center;">
          <form method="POST" action="{{ route('mock.start') }}" style="display:inline;">
            @csrf
            <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">
            <input type="hidden" name="year" value="{{ $selectedYear }}">
            <button type="submit" class="ey-btn ey-btn-outline" style="font-size:13px;">
              🎲 Хувилбаргүй (бүх асуулт холимог)
            </button>
          </form>
        </div>
      </div>
    </div>

    @endif {{-- end year/variant --}}
  </div>{{-- end right col --}}
</div>{{-- end grid --}}

{{-- ── Шалгалтын түүх ─────────────────────────────────────────── --}}
@if($history->isNotEmpty())
<div class="ey-card ey-mt-lg">
  <div class="ey-card-header">
    <span class="ey-card-title">📋 Өмнөх шалгалтууд</span>
    <span class="ey-badge ey-badge-accent">{{ $history->count() }}</span>
  </div>
  <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;">
      <thead>
        <tr>
          @foreach(['Хичээл','Жил','Хувилбар','Оноо','Дүн','Огноо',''] as $h)
          <th style="padding:10px 14px;font-size:10.5px;font-weight:700;color:var(--text-3);text-transform:uppercase;text-align:left;background:var(--surface-2);border-bottom:1px solid var(--border);letter-spacing:.04em;">{{ $h }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @foreach($history as $s)
        @php $gc=['A'=>'var(--green)','B'=>'var(--cyan)','C'=>'var(--gold)','D'=>'var(--orange)','F'=>'var(--red)']; $c=$gc[$s->grade]??'var(--text-3)'; @endphp
        <tr style="border-bottom:1px solid var(--border-light);">
          <td style="padding:12px 14px;font-size:13px;font-weight:600;color:var(--brand);">{{ $s->exam->subject?->name_mn ?? '—' }}</td>
          <td style="padding:12px 14px;font-size:13px;color:var(--text-2);">{{ $s->exam->eyesh_year ?? '—' }}</td>
          <td style="padding:12px 14px;">
            @if($s->variant)
            <span style="font-size:13px;font-weight:800;color:{{ $s->exam->subject?->color ?? 'var(--accent)' }};">{{ $s->variant }}</span>
            @else <span style="font-size:12px;color:var(--text-muted);">—</span> @endif
          </td>
          <td style="padding:12px 14px;font-size:13px;color:var(--text-2);">{{ $s->score }}/{{ $s->total_questions }}</td>
          <td style="padding:12px 14px;">
            <span style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:{{ $c }};">{{ $s->grade }}</span>
            <span style="font-size:11px;color:var(--text-3);margin-left:4px;">{{ round($s->percentage) }}%</span>
          </td>
          <td style="padding:12px 14px;font-size:12px;color:var(--text-3);">{{ \Carbon\Carbon::parse($s->completed_at)->format('Y.m.d') }}</td>
          <td style="padding:12px 14px;">
            <a href="{{ route('mock.results', $s) }}" class="ey-btn ey-btn-sm ey-btn-outline">Дүн</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

@endsection
