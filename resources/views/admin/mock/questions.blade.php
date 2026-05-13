@extends('layouts.admin')
@section('title', $exam->display_title . ' — Асуулт')
@section('page-title', '🎯 Шалгалтын асуулт')
@section('page-subtitle', $exam->display_title)

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

@if(session('success'))
<div style="background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.3);border-radius:12px;padding:14px 18px;color:#6ee7b7;font-size:13px;font-weight:700;">
  ✅ {{ session('success') }}
</div>
@endif

{{-- Info bar --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;">
  @foreach([
    ['label'=>'Хичээл','value'=>$exam->subject?->name_mn,'color'=>'#818cf8'],
    ['label'=>'Жил','value'=>$exam->eyesh_year . ' он','color'=>'#f59e0b'],
    ['label'=>'Хугацаа','value'=>$exam->duration_minutes . ' мин','color'=>'#34d399'],
    ['label'=>'Асуулт','value'=>$exam->questions->count() . ' / ' . $exam->total_questions,'color'=>'#f472b6'],
  ] as $c)
  <div style="background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:16px;text-align:center;">
    <div style="font-size:11px;color:var(--text-3);margin-bottom:4px;">{{ $c['label'] }}</div>
    <div style="font-size:18px;font-weight:900;color:{{ $c['color'] }};">{{ $c['value'] }}</div>
  </div>
  @endforeach
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

  {{-- Нэмсэн асуулт --}}
  <div class="card" style="overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:13px;font-weight:800;color:var(--text);">
      ✅ Нэмэгдсэн асуулт ({{ $exam->questions->count() }})
    </div>
    <div style="max-height:600px;overflow-y:auto;">
      @forelse($exam->questions->sortBy('pivot.order') as $q)
      <div style="padding:14px 16px;border-bottom:1px solid var(--border);display:flex;gap:12px;align-items:flex-start;">
        <div style="font-size:11px;font-weight:800;color:var(--text-3);min-width:20px;padding-top:2px;">{{ $q->pivot->order }}</div>
        <div style="flex:1;">
          <div style="font-size:12px;color:var(--text);line-height:1.5;margin-bottom:6px;">{{ Str::limit($q->body, 90) }}</div>
          <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <span style="font-size:10px;padding:2px 8px;border-radius:99px;background:rgba(16,185,129,.12);color:#34d399;font-weight:700;">{{ $q->difficulty }}</span>
            @foreach($q->answers->where('is_correct', true) as $a)
            <span style="font-size:10px;padding:2px 8px;border-radius:99px;background:rgba(245,158,11,.12);color:#fbbf24;font-weight:700;">✓ {{ $a->label }}</span>
            @endforeach
          </div>
        </div>
        <form method="POST" action="{{ route('admin.exams.mock-questions.detach', [$exam, $q]) }}">
          @csrf @method('DELETE')
          <button type="submit" onclick="return confirm('Хасах уу?')"
                  style="font-size:11px;color:#ef4444;background:rgba(239,68,68,.08);border:none;padding:5px 10px;border-radius:7px;cursor:pointer;font-family:inherit;font-weight:700;white-space:nowrap;">
            ✕ Хасах
          </button>
        </form>
      </div>
      @empty
      <div style="padding:40px;text-align:center;color:var(--text-3);font-size:13px;">Асуулт нэмэгдээгүй байна</div>
      @endforelse
    </div>
  </div>

  {{-- Нэмж болох асуулт --}}
  <div class="card" style="overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
      <div style="font-size:13px;font-weight:800;color:var(--text);">➕ Нэмж болох асуулт ({{ $available->count() }})</div>
    </div>
    <form method="POST" action="{{ route('admin.exams.mock-questions.attach', $exam) }}">
      @csrf
      <div style="max-height:520px;overflow-y:auto;">
        @forelse($available as $q)
        <label style="padding:12px 16px;border-bottom:1px solid var(--border);display:flex;gap:12px;align-items:flex-start;cursor:pointer;transition:background .15s;"
               onmouseover="this.style.background='var(--surface-2)'" onmouseout="this.style.background=''">
          <input type="checkbox" name="question_ids[]" value="{{ $q->id }}"
                 style="margin-top:3px;accent-color:#818cf8;">
          <div style="flex:1;">
            <div style="font-size:12px;color:var(--text);line-height:1.5;margin-bottom:5px;">{{ Str::limit($q->body, 90) }}</div>
            <div style="display:flex;gap:5px;flex-wrap:wrap;">
              <span style="font-size:10px;padding:2px 7px;border-radius:99px;background:rgba(129,140,248,.12);color:#818cf8;font-weight:700;">ЭЕШ {{ $q->year }}</span>
              <span style="font-size:10px;padding:2px 7px;border-radius:99px;background:rgba(16,185,129,.12);color:#34d399;font-weight:700;">{{ $q->difficulty }}</span>
              @if($q->topic) <span style="font-size:10px;color:var(--text-3);">{{ $q->topic->name_mn }}</span> @endif
            </div>
          </div>
        </label>
        @empty
        <div style="padding:40px;text-align:center;color:var(--text-3);font-size:13px;">
          {{ $exam->eyesh_year }} оны {{ $exam->subject?->name_mn }} хичээлийн ЭЕШ архивын асуулт байхгүй байна
        </div>
        @endforelse
      </div>
      @if($available->count() > 0)
      <div style="padding:14px 16px;border-top:1px solid var(--border);">
        <button type="submit" class="btn btn-primary" style="width:100%;">✅ Сонгосон асуулт нэмэх</button>
      </div>
      @endif
    </form>
  </div>
</div>

<div style="display:flex;gap:10px;">
  <a href="{{ route('admin.exams.index') }}" style="font-size:13px;color:var(--text-3);text-decoration:none;background:var(--surface);border:1px solid var(--border);padding:9px 18px;border-radius:10px;font-weight:700;">
    ← Шалгалтын жагсаалт
  </a>
  <a href="{{ route('admin.exams.edit', $exam) }}" style="font-size:13px;color:#818cf8;text-decoration:none;background:rgba(99,102,241,.08);border:1px solid rgba(99,102,241,.2);padding:9px 18px;border-radius:10px;font-weight:700;">
    ✏️ Шалгалт засах
  </a>
</div>

</div>
@endsection
