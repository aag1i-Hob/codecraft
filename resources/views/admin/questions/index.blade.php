@extends('layouts.admin')
@section('title','Асуултын сан')
@section('page-title','❓ Асуултын сан')

@section('content')
<div style="display:flex;flex-direction:column;gap:18px;">

  {{-- Summary cards by subject --}}
  @if(!request()->hasAny(['search','subject_id','difficulty']))
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;">
    @foreach($subjects as $s)
    @php $count = $s->questions_count ?? 0; @endphp
    <a href="{{ route('admin.questions.index', ['subject_id' => $s->id]) }}"
       style="background:{{ $s->color ?? '#6366f1' }}12;border:1px solid {{ $s->color ?? '#6366f1' }}25;border-radius:14px;padding:18px 16px;text-decoration:none;display:flex;flex-direction:column;gap:8px;transition:all 0.18s;"
       onmouseover="this.style.transform='translateY(-2px)';this.style.borderColor='{{ $s->color ?? '#6366f1' }}50'"
       onmouseout="this.style.transform='';this.style.borderColor='{{ $s->color ?? '#6366f1' }}25'">
      <div style="font-size:28px;">{{ $s->icon }}</div>
      <div style="font-size:13px;font-weight:800;color:var(--text);">{{ $s->name_mn }}</div>
      <div style="font-size:22px;font-weight:900;color:{{ $s->color ?? '#6366f1' }};">{{ $count }}</div>
      <div style="font-size:11px;color:var(--text-3);">асуулт</div>
      <div style="display:flex;gap:4px;margin-top:2px;">
        @php
        $easy   = $s->easy_count ?? 0;
        $medium = $s->medium_count ?? 0;
        $hard   = $s->hard_count ?? 0;
        $total  = max($count, 1);
        @endphp
        <div style="height:4px;border-radius:99px;background:#10b981;flex:{{ $easy }};min-width:{{ $easy > 0 ? 4 : 0 }}px;"></div>
        <div style="height:4px;border-radius:99px;background:#f59e0b;flex:{{ $medium }};min-width:{{ $medium > 0 ? 4 : 0 }}px;"></div>
        <div style="height:4px;border-radius:99px;background:#ef4444;flex:{{ $hard }};min-width:{{ $hard > 0 ? 4 : 0 }}px;"></div>
      </div>
    </a>
    @endforeach
  </div>
  @endif

  {{-- Filters + Actions --}}
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;flex:1;">
      <div style="position:relative;flex:1;min-width:160px;">
        <span style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--text-3);">🔍</span>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Асуулт хайх..."
               class="input" style="padding-left:34px;">
      </div>
      <select name="subject_id" onchange="this.form.submit()" class="input" style="width:auto;">
        <option value="">Бүх хичээл</option>
        @foreach($subjects as $s)
        <option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->icon }} {{ $s->name_mn }}</option>
        @endforeach
      </select>
      <select name="difficulty" onchange="this.form.submit()" class="input" style="width:auto;">
        <option value="">Бүх хүндрэл</option>
        <option value="easy" {{ request('difficulty') === 'easy' ? 'selected' : '' }}>🟢 Хялбар</option>
        <option value="medium" {{ request('difficulty') === 'medium' ? 'selected' : '' }}>🟡 Дунд</option>
        <option value="hard" {{ request('difficulty') === 'hard' ? 'selected' : '' }}>🔴 Хэцүү</option>
      </select>
      <button type="submit" class="btn btn-ghost" style="padding:9px 14px;">Хайх</button>
      @if(request()->hasAny(['search','subject_id','difficulty']))
      <a href="{{ route('admin.questions.index') }}" style="font-size:12px;color:#f87171;text-decoration:none;display:flex;align-items:center;font-weight:700;">✕ Цэвэрлэх</a>
      @endif
    </form>
    <div style="display:flex;gap:8px;">
      <a href="{{ route('admin.questions.import') }}" class="btn btn-ghost" style="padding:9px 14px;">📥 CSV Import</a>
      <a href="{{ route('admin.questions.create') }}" class="btn btn-primary">➕ Асуулт нэмэх</a>
    </div>
  </div>

  {{-- Questions table --}}
  <div class="card" style="overflow:hidden;">
    <div style="padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
      <span style="font-size:13px;font-weight:700;color:var(--text-2);">Нийт {{ $questions->total() }} асуулт</span>
      <div style="display:flex;gap:8px;font-size:12px;color:var(--text-3);">
        <span style="display:flex;align-items:center;gap:4px;"><span style="width:8px;height:8px;border-radius:50%;background:#10b981;display:inline-block;"></span>Хялбар</span>
        <span style="display:flex;align-items:center;gap:4px;"><span style="width:8px;height:8px;border-radius:50%;background:#f59e0b;display:inline-block;"></span>Дунд</span>
        <span style="display:flex;align-items:center;gap:4px;"><span style="width:8px;height:8px;border-radius:50%;background:#ef4444;display:inline-block;"></span>Хэцүү</span>
      </div>
    </div>
    <table style="width:100%;border-collapse:collapse;">
      <thead>
        <tr style="background:var(--surface-2);border-bottom:1px solid var(--border);">
          @foreach(['#','Асуулт','Хичээл','Сэдэв','Хүндрэл','Хариулт','Үйлдэл'] as $h)
          <th style="padding:11px 14px;font-size:11px;font-weight:800;color:var(--text-3);text-transform:uppercase;letter-spacing:0.05em;text-align:left;">{{ $h }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse($questions as $q)
        <tr class="table-row" style="border-bottom:1px solid var(--border);">
          <td style="padding:12px 14px;font-size:12px;color:var(--text-3);width:40px;">{{ $q->id }}</td>
          <td style="padding:12px 14px;max-width:300px;">
            <div style="font-size:13px;font-weight:600;color:var(--text);line-height:1.4;">{{ Str::limit($q->body, 70) }}</div>
            @if($q->explanation)
            <div style="font-size:11px;color:var(--text-3);margin-top:2px;">💡 {{ Str::limit($q->explanation, 50) }}</div>
            @endif
          </td>
          <td style="padding:12px 14px;">
            @if($q->subject)
            <span style="font-size:12px;font-weight:700;color:{{ $q->subject->color ?? '#6366f1' }};background:{{ $q->subject->color ?? '#6366f1' }}15;padding:3px 9px;border-radius:99px;">{{ $q->subject->icon }} {{ $q->subject->name_mn }}</span>
            @endif
          </td>
          <td style="padding:12px 14px;font-size:12px;color:var(--text-3);">{{ $q->topic?->name_mn ?? '—' }}</td>
          <td style="padding:12px 14px;">
            @php $dc=['easy'=>['#10b981','Хялбар'],'medium'=>['#f59e0b','Дунд'],'hard'=>['#ef4444','Хэцүү']]; $d=$dc[$q->difficulty]??['#6366f1','—']; @endphp
            <span style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:700;color:{{ $d[0] }};">
              <span style="width:7px;height:7px;border-radius:50%;background:{{ $d[0] }};box-shadow:0 0 5px {{ $d[0] }};display:inline-block;"></span>
              {{ $d[1] }}
            </span>
          </td>
          <td style="padding:12px 14px;">
            @php $correct = $q->answers->where('is_correct',true)->first(); @endphp
            <div style="display:flex;gap:4px;flex-wrap:wrap;">
              @foreach($q->answers->sortBy('label') as $ans)
              <span style="font-size:11px;padding:2px 7px;border-radius:6px;font-weight:{{ $ans->is_correct ? '800' : '500' }};background:{{ $ans->is_correct ? 'rgba(16,185,129,0.15)' : 'var(--surface-2)' }};color:{{ $ans->is_correct ? '#34d399' : 'var(--text-3)' }};border:1px solid {{ $ans->is_correct ? 'rgba(16,185,129,0.3)' : 'var(--border)' }};">
                {{ $ans->label }}
              </span>
              @endforeach
            </div>
          </td>
          <td style="padding:12px 14px;">
            <div style="display:flex;gap:6px;">
              <a href="{{ route('admin.questions.edit', $q) }}" style="font-size:12px;color:#818cf8;background:rgba(99,102,241,0.08);padding:5px 10px;border-radius:7px;text-decoration:none;font-weight:700;transition:all 0.15s;" onmouseover="this.style.background='rgba(99,102,241,0.18)'" onmouseout="this.style.background='rgba(99,102,241,0.08)'">✏️</a>
              <form method="POST" action="{{ route('admin.questions.destroy', $q) }}" onsubmit="return confirm('Устгах уу?')">
                @csrf @method('DELETE')
                <button type="submit" style="font-size:12px;color:#f87171;background:rgba(239,68,68,0.08);padding:5px 10px;border-radius:7px;border:none;cursor:pointer;font-weight:700;">🗑</button>
              </form>
            </div>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="padding:48px;text-align:center;color:var(--text-3);">
          <div style="font-size:36px;margin-bottom:10px;">❓</div>
          <div>Асуулт байхгүй байна</div>
          <a href="{{ route('admin.questions.create') }}" style="display:inline-block;margin-top:12px;color:#818cf8;text-decoration:none;font-weight:700;">➕ Асуулт нэмэх</a>
        </td></tr>
        @endforelse
      </tbody>
    </table>
    <div style="padding:12px 16px;border-top:1px solid var(--border);">{{ $questions->withQueryString()->links() }}</div>
  </div>
</div>
@endsection
