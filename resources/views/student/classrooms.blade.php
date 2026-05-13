@extends('layouts.app')
@section('title','Миний ангиуд')
@section('page-title','🏫 Миний ангиуд')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;max-width:900px;">

  {{-- Notifications --}}
  @php
    $pendingInvites = collect();
    try {
      $pendingInvites = \Illuminate\Support\Facades\DB::table('notifications')
        ->where('notifiable_id', auth()->id())
        ->where('type','classroom_invitation')
        ->whereNull('read_at')
        ->get()->map(fn($n) => (object)['data' => json_decode($n->data,true), 'id' => $n->id]);
    } catch (\Exception $e) {}
  @endphp

  @if($pendingInvites->isNotEmpty())
  <div style="background:rgba(245,158,11,.06);border:1.5px solid rgba(245,158,11,.25);border-radius:14px;padding:20px;">
    <div style="font-size:14px;font-weight:800;color:#f59e0b;margin-bottom:14px;">📬 Ирсэн урилгууд</div>
    @foreach($pendingInvites as $notif)
    @php $d = $notif->data; @endphp
    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(245,158,11,.15);flex-wrap:wrap;gap:10px;">
      <div>
        <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $d['teacher_name'] ?? '' }} багш таныг урьж байна</div>
        <div style="font-size:12px;color:var(--text-3);">🏫 {{ $d['classroom_name'] ?? '' }}</div>
      </div>
      <div style="display:flex;gap:8px;">
        <a href="{{ route('teacher.classrooms.accept') }}?token={{ $d['token'] ?? '' }}"
           class="ey-btn ey-btn-primary" style="font-size:12px;padding:7px 16px;">✅ Зөвшөөрөх</a>
        <a href="{{ route('teacher.classrooms.decline') }}?token={{ $d['token'] ?? '' }}"
           class="ey-btn ey-btn-ghost" style="font-size:12px;padding:7px 16px;color:rgba(239,68,68,.7);">❌ Татгалзах</a>
      </div>
    </div>
    @endforeach
  </div>
  @endif

  {{-- Код оруулах --}}
  <div class="card" style="padding:20px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:12px;">🔑 Кодоор анги нэгдэх</div>
    <form method="POST" action="{{ route('classroom.join') }}" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
      @csrf
      <input type="text" name="code" value="{{ old('code') }}"
             placeholder="ABC123" maxlength="10"
             style="text-transform:uppercase;font-size:20px;font-weight:900;letter-spacing:6px;width:180px;text-align:center;"
             class="ey-input" autocomplete="off" spellcheck="false">
      <button type="submit" class="ey-btn ey-btn-primary" style="padding:12px 24px;font-size:14px;">
        🔑 Нэгдэх
      </button>
    </form>
    @if(session('join_success'))
    <div style="margin-top:12px;padding:12px 16px;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.25);border-radius:10px;font-size:13px;color:#10b981;font-weight:600;display:flex;align-items:center;gap:8px;">
      {{ session('join_success') }}
    </div>
    @endif
    @if(session('join_error'))
    <div style="margin-top:12px;padding:12px 16px;background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.25);border-radius:10px;font-size:13px;color:#f87171;font-weight:600;display:flex;align-items:center;gap:8px;">
      {{ session('join_error') }}
    </div>
    @endif
  </div>

  {{-- Ангиуд --}}
  @forelse($classrooms as $cls)
  <div class="card" style="padding:0;overflow:hidden;">
    {{-- Header --}}
    <div style="padding:20px;background:linear-gradient(135deg,rgba(16,185,129,.08),rgba(5,150,105,.04));border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
      <div>
        <div style="font-size:16px;font-weight:900;color:var(--text);">🏫 {{ $cls->name }}</div>
        <div style="font-size:12px;color:var(--text-3);margin-top:4px;">
          👨‍🏫 {{ $cls->teacher->name ?? '' }}
          @if($cls->description) · {{ $cls->description }}@endif
        </div>
      </div>
    </div>

    {{-- Ангийн шалгалтууд --}}
    @php
      $myExams = $classroomExams->where('classroom_id', $cls->id);
    @endphp
    @if($myExams->isNotEmpty())
    <div style="padding:16px 20px;">
      <div style="font-size:12px;font-weight:800;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;margin-bottom:12px;">📋 Тестүүд</div>
      <div style="display:flex;flex-direction:column;gap:10px;">
        @foreach($myExams as $exam)
        @php
          $mySession = $exam->sessions->first();
          $pct = $mySession ? round($mySession->percentage ?? 0) : null;
          $color = $pct !== null ? ($pct>=70?'#10b981':($pct>=50?'#f59e0b':'#ef4444')) : '#6366f1';
        @endphp
        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;background:var(--surface-2);border:1px solid var(--border);border-radius:10px;flex-wrap:wrap;gap:10px;">
          <div style="flex:1;min-width:0;">
            <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $exam->title_mn }}</div>
            <div style="font-size:11px;color:var(--text-3);margin-top:3px;">
              {{ $exam->subject->name_mn ?? '' }} · ⏱ {{ $exam->duration_minutes }} мин · ❓ {{ $exam->total_questions }} асуулт
            </div>
          </div>

          @if($pct !== null)
          <div style="text-align:center;background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.2);border-radius:10px;padding:8px 14px;flex-shrink:0;">
            <div style="font-size:18px;font-weight:900;color:{{ $color }};">{{ $pct }}%</div>
            <div style="font-size:10px;color:var(--text-3);">Оноо</div>
          </div>
          @endif

          <div style="display:flex;gap:8px;flex-shrink:0;">
            @if($pct !== null)
            <a href="{{ route('exams.results', $mySession) }}" class="ey-btn ey-btn-ghost" style="font-size:12px;">📊 Дүн</a>
            @endif
            <form method="POST" action="{{ route('exams.start', $exam) }}">
              @csrf
              <button type="submit" class="ey-btn ey-btn-primary" style="font-size:12px;">
                {{ $pct !== null ? '🔄 Дахин' : '▶ Өгөх' }}
              </button>
            </form>
          </div>
        </div>
        @endforeach
      </div>
    </div>
    @else
    <div style="padding:24px;text-align:center;color:var(--text-3);font-size:13px;">
      Одоогоор шалгалт байхгүй байна
    </div>
    @endif
  </div>
  @empty
  <div class="card" style="padding:48px;text-align:center;">
    <div style="font-size:48px;margin-bottom:12px;">🏫</div>
    <div style="font-size:16px;font-weight:700;color:var(--text);margin-bottom:8px;">Анги байхгүй байна</div>
    <div style="font-size:13px;color:var(--text-3);">Багшийн урилга хүлээх эсвэл кодоор нэгдэнэ үү</div>
  </div>
  @endforelse
</div>
@endsection
