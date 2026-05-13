@extends('layouts.app')
@section('title', $subject->name_mn . ' — Тест')
@section('page-title', $subject->icon . ' ' . $subject->name_mn)

@section('content')
@php $color = $subject->color ?? '#6366f1'; @endphp

{{-- Буцах + Толгой --}}
<div style="display:flex;align-items:center;gap:12px;margin-bottom:24px;flex-wrap:wrap;">
  <a href="{{ route('exams.index') }}"
     style="display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:10px;
            border:1.5px solid var(--border);background:var(--surface-2);
            font-size:13px;font-weight:700;color:var(--text-2);text-decoration:none;">
    ← Буцах
  </a>
  <div style="display:flex;align-items:center;gap:12px;flex:1;">
    <div style="width:48px;height:48px;border-radius:14px;background:{{ $color }}18;
                display:flex;align-items:center;justify-content:center;font-size:24px;
                border:1.5px solid {{ $color }}33;flex-shrink:0;">
      {{ $subject->icon ?? '📖' }}
    </div>
    <div>
      <div style="font-size:20px;font-weight:900;color:var(--text);">{{ $subject->name_mn }}</div>
      <div style="font-size:12px;color:var(--text-3);">Нийт {{ $totalCount }} асуулт · {{ $topics->count() }} сэдэв</div>
    </div>
  </div>
  <a href="{{ route('exams.history') }}"
     style="font-size:12px;color:var(--text-3);text-decoration:none;padding:6px 14px;
            border-radius:99px;border:1px solid var(--border);background:var(--surface-2);">
    📋 Өмнөх тестүүд
  </a>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;">

  {{-- ── Зүүн: topic cards ──────────────────────────────────────── --}}
  <div>

    {{-- Бүх сэдэв card --}}
    <div style="margin-bottom:16px;">
      <div style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;
                  letter-spacing:.07em;margin-bottom:12px;">📌 Сэдвээр сонгох</div>

      {{-- Бүх сэдвийн нэгдсэн card --}}
      <div style="background:linear-gradient(135deg,{{ $color }}12,{{ $color }}06);
                  border:2px solid {{ $color }}33;border-radius:18px;padding:20px;
                  display:flex;align-items:center;justify-content:space-between;
                  margin-bottom:12px;gap:16px;">
        <div style="display:flex;align-items:center;gap:14px;">
          <div style="width:46px;height:46px;border-radius:13px;background:{{ $color }}22;
                      display:flex;align-items:center;justify-content:center;font-size:22px;
                      border:1.5px solid {{ $color }}44;flex-shrink:0;">📚</div>
          <div>
            <div style="font-size:15px;font-weight:900;color:var(--text);">Бүх сэдэв</div>
            <div style="font-size:12px;color:var(--text-3);margin-top:2px;">{{ $totalCount }} асуулт — бүгдийг нэгтгэн тест өгөх</div>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-shrink:0;">
          @if($canTake)
          <form method="POST" action="{{ route('exams.start.custom') }}">
            @csrf
            <input type="hidden" name="subject_id" value="{{ $subject->id }}">
            <input type="hidden" name="count" value="{{ min(20, $totalCount) }}">
            <input type="hidden" name="difficulty" value="">
            <button type="submit"
                    style="padding:10px 20px;border-radius:10px;font-size:13px;font-weight:800;
                           background:linear-gradient(135deg,{{ $color }},{{ $color }}cc);
                           color:#fff;border:none;cursor:pointer;white-space:nowrap;">
              ▶ Тест өгөх
            </button>
          </form>
          @endif
          <a href="{{ route('exams.index', ['subject' => $subject->id]) }}"
             style="padding:10px 16px;border-radius:10px;font-size:13px;font-weight:700;
                    border:1.5px solid {{ $color }}44;color:{{ $color }};text-decoration:none;
                    background:{{ $color }}10;white-space:nowrap;">
            ⚙️ Тохируулах
          </a>
        </div>
      </div>

      {{-- Topic cards grid --}}
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px;">
        @forelse($topics as $topic)
        @php
          $qc = $topic->q_count ?? 0;
          $diffColors = ['easy'=>'#10b981','medium'=>'#f59e0b','hard'=>'#ef4444'];
        @endphp
        <div style="background:var(--card);border:1.5px solid var(--border);border-radius:16px;
                    overflow:hidden;transition:all .2s;display:flex;flex-direction:column;"
             onmouseover="this.style.borderColor='{{ $color }}55';this.style.boxShadow='0 4px 20px {{ $color }}18';"
             onmouseout="this.style.borderColor='var(--border)';this.style.boxShadow='none';">

          {{-- Colored strip --}}
          <div style="height:4px;background:linear-gradient(90deg,{{ $color }}88,{{ $color }}33);"></div>

          <div style="padding:16px;flex:1;display:flex;flex-direction:column;gap:10px;">
            {{-- Нэр + тоо --}}
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
              <div>
                <div style="font-size:14px;font-weight:800;color:var(--text);line-height:1.35;">
                  {{ $topic->name_mn ?? $topic->name }}
                </div>
                <div style="font-size:11px;color:var(--text-3);margin-top:3px;">{{ $qc }} асуулт</div>
              </div>
              <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;
                           background:{{ $color }}15;color:{{ $color }};border:1px solid {{ $color }}30;
                           flex-shrink:0;">{{ $qc }}</span>
            </div>

            {{-- Difficulty mini bar --}}
            @php
              $easyC  = \App\Models\Question::where('topic_id',$topic->id)->where('difficulty','easy')->where('is_active',true)->count();
              $medC   = \App\Models\Question::where('topic_id',$topic->id)->where('difficulty','medium')->where('is_active',true)->count();
              $hardC  = \App\Models\Question::where('topic_id',$topic->id)->where('difficulty','hard')->where('is_active',true)->count();
              $total  = max(1, $easyC + $medC + $hardC);
            @endphp
            @if($qc > 0)
            <div>
              <div style="display:flex;gap:3px;height:6px;border-radius:99px;overflow:hidden;">
                @if($easyC > 0)<div style="flex:{{ $easyC }};background:#10b981;"></div>@endif
                @if($medC  > 0)<div style="flex:{{ $medC  }};background:#f59e0b;"></div>@endif
                @if($hardC > 0)<div style="flex:{{ $hardC }};background:#ef4444;"></div>@endif
              </div>
              <div style="display:flex;gap:10px;margin-top:4px;">
                @if($easyC) <span style="font-size:10px;color:#10b981;">🟢 {{ $easyC }}</span> @endif
                @if($medC)  <span style="font-size:10px;color:#f59e0b;">🟡 {{ $medC }}</span>  @endif
                @if($hardC) <span style="font-size:10px;color:#ef4444;">🔴 {{ $hardC }}</span> @endif
              </div>
            </div>
            @endif

            {{-- Товчнууд --}}
            <div style="display:flex;gap:8px;margin-top:auto;">
              <a href="{{ route('exams.topic', $topic) }}"
                 style="flex:1;text-align:center;padding:9px;border-radius:9px;font-size:12px;
                        font-weight:800;text-decoration:none;
                        background:{{ $color }}15;color:{{ $color }};
                        border:1.5px solid {{ $color }}33;">
                📋 Асуулт харах
              </a>
              @if($canTake && $qc > 0)
              <form method="POST" action="{{ route('exams.start.custom') }}" style="flex:1;">
                @csrf
                <input type="hidden" name="subject_id" value="{{ $subject->id }}">
                <input type="hidden" name="topic_id" value="{{ $topic->id }}">
                <input type="hidden" name="count" value="{{ min(20, $qc) }}">
                <input type="hidden" name="difficulty" value="">
                <button type="submit"
                        style="width:100%;padding:9px;border-radius:9px;font-size:12px;
                               font-weight:800;border:none;cursor:pointer;
                               background:linear-gradient(135deg,{{ $color }},{{ $color }}cc);
                               color:#fff;">
                  ▶ Тест өгөх
                </button>
              </form>
              @elseif($qc == 0)
              <div style="flex:1;padding:9px;border-radius:9px;font-size:12px;font-weight:700;
                          text-align:center;background:var(--surface-2);color:var(--text-muted);
                          border:1.5px solid var(--border);">
                Асуулт алга
              </div>
              @endif
            </div>
          </div>
        </div>
        @empty
        <div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-3);">
          Одоогоор сэдэв бүртгэгдээгүй байна.
        </div>
        @endforelse
      </div>
    </div>

  </div>

  {{-- ── Баруун: тохируулагч ──────────────────────────────────── --}}
  <div style="position:sticky;top:78px;">
    <div style="background:var(--card);border:1.5px solid var(--border);border-radius:18px;overflow:hidden;">
      <div style="height:5px;background:linear-gradient(90deg,{{ $color }},{{ $color }}88);"></div>
      <div style="padding:20px;">
        <div style="font-size:14px;font-weight:900;color:var(--text);margin-bottom:16px;">⚙️ Тест тохируулах</div>

        <form method="POST" action="{{ route('exams.start.custom') }}" id="test-form">
          @csrf
          <input type="hidden" name="subject_id" value="{{ $subject->id }}">

          {{-- Хүндийн түвшин --}}
          <div style="margin-bottom:16px;">
            <div style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;
                        letter-spacing:.07em;margin-bottom:8px;">Хүндийн түвшин</div>
            <div style="display:flex;flex-direction:column;gap:5px;">
              @foreach([
                ''=>['label'=>'🎲 Холимог (Adaptive)','c'=>'var(--accent)'],
                'easy'=>['label'=>'🟢 Хялбар','c'=>'#10b981'],
                'medium'=>['label'=>'🟡 Дундаж','c'=>'#f59e0b'],
                'hard'=>['label'=>'🔴 Хэцүү','c'=>'#ef4444'],
              ] as $val => $m)
              <label style="cursor:pointer;display:flex;align-items:center;gap:8px;padding:8px 10px;
                            border-radius:9px;border:1.5px solid var(--border);background:var(--surface-2);
                            transition:all .15s;" class="dlbl">
                <input type="radio" name="difficulty" value="{{ $val }}"
                       {{ $val==='' ? 'checked' : '' }}
                       style="accent-color:{{ $m['c'] }};width:14px;height:14px;" class="dradio"
                       data-color="{{ $m['c'] }}">
                <span style="font-size:12px;font-weight:700;color:var(--text-2);">{{ $m['label'] }}</span>
              </label>
              @endforeach
            </div>
          </div>

          {{-- Асуулт тоо --}}
          <div style="margin-bottom:18px;">
            <div style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;
                        letter-spacing:.07em;margin-bottom:8px;">
              Асуулт тоо
              <span style="font-size:10px;font-weight:400;text-transform:none;color:var(--text-muted);">(нийт {{ $totalCount }})</span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:5px;margin-bottom:8px;">
              @foreach([10,20,30,40,50] as $n)
              @php $ok = $totalCount >= $n; @endphp
              <label style="cursor:{{ $ok ? 'pointer' : 'not-allowed' }};">
                <input type="radio" name="count" value="{{ $n }}" {{ $n==20?'checked':'' }} {{ !$ok?'disabled':'' }}
                       style="display:none;" class="cradio">
                <span class="cchip" style="display:flex;align-items:center;justify-content:center;
                       height:36px;border-radius:8px;font-size:13px;font-weight:800;
                       border:1.5px solid {{ $n==20 ? $color : 'var(--border)' }};
                       background:{{ $n==20 ? $color : 'var(--surface-2)' }};
                       color:{{ $n==20 ? '#fff' : ($ok ? 'var(--text-2)' : 'var(--text-muted)') }};
                       opacity:{{ $ok ? '1' : '0.4' }};transition:all .15s;">
                  {{ $n }}
                </span>
              </label>
              @endforeach
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
              <span style="font-size:11px;color:var(--text-3);white-space:nowrap;">Өөр тоо:</span>
              <input type="number" id="ccount" min="5" max="{{ min(60,$totalCount) }}"
                     placeholder="5–{{ min(60,$totalCount) }}"
                     style="flex:1;padding:6px 8px;border-radius:7px;border:1.5px solid var(--border);
                            background:var(--surface-2);color:var(--text);font-size:13px;font-weight:700;"
                     oninput="setCC(this.value)">
            </div>
          </div>

          @if(!$canTake)
          <button type="button" disabled
                  style="width:100%;padding:13px;border-radius:11px;font-size:14px;font-weight:900;
                         background:var(--border-light);color:var(--text-3);border:none;cursor:not-allowed;">
            Өнөөдрийн хязгаарт хүрсэн
          </button>
          @else
          <button type="submit"
                  style="width:100%;padding:13px;border-radius:11px;font-size:14px;font-weight:900;
                         background:linear-gradient(135deg,{{ $color }},{{ $color }}bb);
                         color:#fff;border:none;cursor:pointer;box-shadow:0 4px 14px {{ $color }}44;
                         transition:all .2s;"
                  onmouseover="this.style.transform='translateY(-2px)';"
                  onmouseout="this.style.transform='translateY(0)';">
            ▶ Тест эхлүүлэх
            <span id="clbl" style="font-size:11px;opacity:.8;margin-left:4px;">(20 асуулт)</span>
          </button>
          @endif
        </form>

      </div>
    </div>
  </div>

</div>

@push('scripts')
<script>
const SC = '{{ $color }}';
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
    document.querySelectorAll('.cchip').forEach(c => {
      c.style.background = 'var(--surface-2)'; c.style.color = 'var(--text-2)'; c.style.borderColor = 'var(--border)';
    });
    const chip = r.nextElementSibling;
    chip.style.background = SC; chip.style.color = '#fff'; chip.style.borderColor = SC;
    document.getElementById('ccount').value = '';
    let h = document.getElementById('hcc'); if(h) h.remove();
    document.querySelectorAll('.cradio').forEach(x => x.disabled = false);
    updateLbl();
  });
});
function setCC(v) {
  document.querySelectorAll('.cradio').forEach(r => { r.checked = false; r.disabled = true; });
  document.querySelectorAll('.cchip').forEach(c => {
    c.style.background = 'var(--surface-2)'; c.style.color = 'var(--text-2)'; c.style.borderColor = 'var(--border)';
  });
  let h = document.getElementById('hcc');
  if(!h){ h = document.createElement('input'); h.type='hidden'; h.name='count'; h.id='hcc'; document.getElementById('test-form').appendChild(h); }
  h.value = v; updateLbl();
}
function updateLbl() {
  const cr = document.querySelector('.cradio:checked');
  const hc = document.getElementById('hcc');
  let n = hc?.value || cr?.value || 20;
  const el = document.getElementById('clbl'); if(el) el.textContent = '(' + n + ' асуулт)';
}
document.addEventListener('DOMContentLoaded', updateLbl);
</script>
@endpush
@endsection
