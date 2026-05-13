@extends('layouts.admin')
@section('title','Шалгалтууд')
@section('page-title','📋 Шалгалтуудын удирдлага')

@section('content')
<div style="display:flex;flex-direction:column;gap:18px;">

  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;">
      <select name="subject_id" onchange="this.form.submit()" class="input" style="width:auto;">
        <option value="">Бүх хичээл</option>
        @foreach($subjects as $s)
        <option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->name_mn }}</option>
        @endforeach
      </select>
      <select name="type" onchange="this.form.submit()" class="input" style="width:auto;">
        <option value="">Бүх төрөл</option>
        <option value="practice" {{ request('type') === 'practice' ? 'selected' : '' }}>📝 Дасгал</option>
        <option value="mock" {{ request('type') === 'mock' ? 'selected' : '' }}>🎯 Mock</option>
        <option value="topic" {{ request('type') === 'topic' ? 'selected' : '' }}>📚 Сэдвийн</option>
      </select>
    </form>
    <a href="{{ route('admin.exams.create') }}" class="btn btn-primary" style="margin-left:auto;">➕ Шалгалт үүсгэх</a>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;">
    @forelse($exams as $exam)
    @php $sc = $exam->subject?->color ?? '#6366f1'; @endphp
    <div class="card" style="overflow:hidden;transition:all 0.2s;"
         onmouseover="this.style.borderColor='{{ $sc }}30';this.style.transform='translateY(-2px)'"
         onmouseout="this.style.borderColor='';this.style.transform=''">
      {{-- Cover --}}
      <div style="height:100px;background:linear-gradient(135deg,{{ $sc }}20,{{ $sc }}08);position:relative;display:flex;align-items:center;justify-content:center;overflow:hidden;">
        <div style="position:absolute;inset:0;opacity:0.05;background-image:repeating-linear-gradient(45deg,{{ $sc }} 0,{{ $sc }} 1px,transparent 0,transparent 50%);background-size:16px 16px;"></div>
        @if($exam->cover_url)
        <img src="{{ $exam->cover_url }}" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0.3;" alt="">
        @endif
        <span style="font-size:36px;position:relative;z-index:1;">{{ $exam->subject?->icon ?? '📝' }}</span>
        <div style="position:absolute;top:8px;left:8px;display:flex;gap:5px;">
          <span style="font-size:10px;font-weight:700;padding:2px 7px;border-radius:99px;background:rgba(0,0,0,0.5);color:#fff;backdrop-filter:blur(4px);">{{ $exam->type_icon }} {{ $exam->type_label }}</span>
          @if(!$exam->is_free)
          <span style="font-size:10px;font-weight:800;padding:2px 7px;border-radius:99px;background:linear-gradient(135deg,#f59e0b,#d97706);color:#000;">👑</span>
          @else
          <span style="font-size:10px;font-weight:700;padding:2px 7px;border-radius:99px;background:rgba(16,185,129,0.7);color:#fff;">🆓</span>
          @endif
        </div>
        <div style="position:absolute;top:8px;right:8px;">
          <span style="font-size:10px;padding:2px 7px;border-radius:99px;background:{{ $exam->is_active ? 'rgba(16,185,129,0.8)' : 'rgba(239,68,68,0.7)' }};color:#fff;font-weight:700;">{{ $exam->is_active ? '✓' : '✗' }}</span>
        </div>
      </div>

      <div style="padding:14px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:6px;line-height:1.3;">{{ $exam->title_mn }}</div>
        <div style="display:flex;gap:10px;font-size:11px;color:var(--text-3);margin-bottom:12px;">
          <span>❓ {{ $exam->total_questions }}</span>
          <span>⏱ {{ $exam->duration_minutes }}м</span>
          <span>👥 {{ $exam->sessions_count }}</span>
          <span style="color:{{ $exam->difficulty_color }};">{{ $exam->difficulty_label }}</span>
        </div>
        @if($exam->tags_array)
        <div style="display:flex;flex-wrap:wrap;gap:3px;margin-bottom:10px;">
          @foreach(array_slice($exam->tags_array,0,3) as $tag)
          <span style="font-size:10px;padding:2px 6px;background:rgba(99,102,241,0.08);border-radius:99px;color:#818cf8;">{{ $tag }}</span>
          @endforeach
        </div>
        @endif
        <div style="display:flex;gap:6px;">
          <a href="{{ route('admin.exams.edit', $exam) }}" style="flex:1;text-align:center;font-size:12px;color:#818cf8;background:rgba(99,102,241,0.08);padding:6px;border-radius:8px;text-decoration:none;font-weight:700;transition:all 0.15s;" onmouseover="this.style.background='rgba(99,102,241,0.18)'" onmouseout="this.style.background='rgba(99,102,241,0.08)'">✏️ Засах</a>
          <form method="POST" action="{{ route('admin.exams.toggle', $exam) }}" style="flex:1;">
            @csrf
            <button type="submit" style="width:100%;font-size:12px;font-weight:700;padding:6px;border-radius:8px;border:none;cursor:pointer;background:{{ $exam->is_active ? 'rgba(239,68,68,0.08)' : 'rgba(16,185,129,0.08)' }};color:{{ $exam->is_active ? '#f87171' : '#34d399' }};">
              {{ $exam->is_active ? '🚫 Нуух' : '✅ Нээх' }}
            </button>
          </form>
        </div>
      </div>
    </div>
    @empty
    <div style="grid-column:1/-1;padding:48px;text-align:center;color:var(--text-3);">
      <div style="font-size:36px;margin-bottom:10px;">📋</div>
      <div>Шалгалт байхгүй байна</div>
    </div>
    @endforelse
  </div>
  {{ $exams->withQueryString()->links() }}
</div>
@endsection
