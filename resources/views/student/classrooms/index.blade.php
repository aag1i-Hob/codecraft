@extends('layouts.app')
@section('title', 'Миний ангиуд')
@section('page-title', '🏫 Миний ангиуд')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;max-width:980px;margin:0 auto;">

    {{-- ═══ DEADLINE-ЫН ОЙРТСОН ШАЛГАЛТУУД (urgent) ═══ --}}
    @if($upcomingExams->isNotEmpty())
        <div style="background:linear-gradient(135deg,rgba(239,68,68,.1),rgba(245,158,11,.06));
                    border:1.5px solid rgba(239,68,68,.3);border-radius:14px;padding:18px 22px;">
            <div style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:800;color:#fca5a5;margin-bottom:12px;">
                <span style="font-size:18px;">⏰</span>
                <span>Удахгүй дуусах шалгалтууд ({{ $upcomingExams->count() }})</span>
            </div>
            <div style="display:flex;flex-direction:column;gap:10px;">
                @foreach($upcomingExams as $exam)
                    @php
                        $hoursLeft = $exam->available_until->diffInHours(now());
                        $urgent    = $hoursLeft <= 6;
                    @endphp
                    <div style="display:flex;align-items:center;justify-content:space-between;
                                padding:12px 14px;background:var(--surface);border-radius:10px;
                                border:1px solid {{ $urgent ? 'rgba(239,68,68,.3)' : 'var(--border)' }};
                                flex-wrap:wrap;gap:10px;">
                        <div style="flex:1;min-width:200px;">
                            <div style="font-size:13px;font-weight:700;color:var(--text);">📋 {{ $exam->title_mn }}</div>
                            <div style="font-size:11px;color:var(--text-3);margin-top:3px;">
                                {{ $exam->subject->name_mn ?? '' }} · {{ $exam->duration_minutes }} мин · {{ $exam->total_questions }} асуулт
                            </div>
                            <div style="font-size:11px;color:{{ $urgent ? '#fca5a5' : '#fbbf24' }};margin-top:4px;font-weight:700;">
                                ⏰ {{ $hoursLeft }} цаг үлдсэн ({{ $exam->available_until->format('M d, H:i') }})
                            </div>
                        </div>
                        <form method="POST" action="{{ route('exams.start', $exam) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="ey-btn ey-btn-primary" style="font-size:13px;">
                                ▶ Одоо өгөх
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ═══ ИРСЭН УРИЛГУУД ═══ --}}
    @if($pendingInvites->isNotEmpty())
        <div style="background:rgba(245,158,11,.06);border:1.5px solid rgba(245,158,11,.25);border-radius:14px;padding:18px 22px;">
            <div style="font-size:13px;font-weight:800;color:#fbbf24;margin-bottom:12px;">📨 Ирсэн урилгууд ({{ $pendingInvites->count() }})</div>
            <div style="display:flex;flex-direction:column;gap:10px;">
                @foreach($pendingInvites as $notif)
                    <div style="display:flex;align-items:center;justify-content:space-between;
                                padding:12px 14px;background:var(--surface);border-radius:10px;border:1px solid var(--border);
                                flex-wrap:wrap;gap:10px;">
                        <div>
                            <div style="font-size:13px;font-weight:700;color:var(--text);">
                                👨‍🏫 {{ $notif->data['teacher_name'] ?? '' }} багш таныг урьж байна
                            </div>
                            <div style="font-size:12px;color:var(--text-3);margin-top:3px;">
                                🏫 {{ $notif->data['classroom_name'] ?? '' }}
                            </div>
                        </div>
                        <div style="display:flex;gap:8px;">
                            <a href="{{ route('teacher.classrooms.accept', ['token' => $notif->data['token'] ?? '']) }}"
                               class="ey-btn ey-btn-primary" style="font-size:12px;text-decoration:none;">
                                ✓ Зөвшөөрөх
                            </a>
                            <a href="{{ route('teacher.classrooms.decline', ['token' => $notif->data['token'] ?? '']) }}"
                               class="ey-btn ey-btn-ghost" style="font-size:12px;text-decoration:none;color:#ef4444;">
                                ✕ Татгалзах
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ═══ КОДООР НЭГДЭХ ═══ --}}
    <div class="card" style="padding:20px 24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:6px;">🔑 Кодоор анги нэгдэх</div>
        <div style="font-size:12px;color:var(--text-3);margin-bottom:14px;">
            Багшаас авсан 6 оронтой кодыг оруулна уу.
        </div>
        <form method="POST" action="{{ route('classroom.join') }}" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            @csrf
            <input type="text" name="code" value="{{ old('code') }}"
                   placeholder="ABC123" maxlength="10" required
                   style="text-transform:uppercase;font-size:20px;font-weight:900;letter-spacing:6px;
                          width:200px;text-align:center;font-family:monospace;"
                   class="ey-input" autocomplete="off" spellcheck="false">
            <button type="submit" class="ey-btn ey-btn-primary" style="padding:12px 24px;">
                🔑 Нэгдэх
            </button>
        </form>
        @if(session('join_success'))
            <div style="margin-top:14px;padding:12px 16px;background:rgba(16,185,129,.1);
                        border:1px solid rgba(16,185,129,.25);border-radius:10px;
                        font-size:13px;color:#10b981;font-weight:600;">
                ✅ {{ session('join_success') }}
            </div>
        @endif
        @if(session('join_error'))
            <div style="margin-top:14px;padding:12px 16px;background:rgba(239,68,68,.08);
                        border:1px solid rgba(239,68,68,.25);border-radius:10px;
                        font-size:13px;color:#f87171;font-weight:600;">
                ❌ {{ session('join_error') }}
            </div>
        @endif
    </div>

    {{-- ═══ АНГИУД ═══ --}}
    @forelse($classrooms as $cls)
        <div class="card" style="padding:0;overflow:hidden;">
            {{-- Header --}}
            <div style="padding:18px 22px;
                        background:linear-gradient(135deg,rgba(16,185,129,.08),rgba(5,150,105,.04));
                        border-bottom:1px solid var(--border);
                        display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                <div>
                    <div style="font-size:16px;font-weight:900;color:var(--text);">🏫 {{ $cls->name }}</div>
                    <div style="font-size:12px;color:var(--text-3);margin-top:4px;">
                        👨‍🏫 {{ $cls->teacher->name ?? '' }}
                        @if($cls->description) · {{ $cls->description }}@endif
                    </div>
                </div>
                <span style="font-size:11px;color:var(--text-3);font-family:monospace;
                             padding:4px 10px;background:rgba(255,255,255,.04);border-radius:6px;">
                    Код: {{ $cls->code }}
                </span>
            </div>

            {{-- Шалгалтууд --}}
            @php $myExams = $classroomExams->where('classroom_id', $cls->id); @endphp
            @if($myExams->isNotEmpty())
                <div style="padding:16px 22px;">
                    <div style="font-size:12px;font-weight:800;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;margin-bottom:12px;">
                        📋 Тестүүд ({{ $myExams->count() }})
                    </div>
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        @foreach($myExams as $exam)
                            @php
                                $mySession = $exam->sessions->first();
                                $pct = $mySession ? round($mySession->percentage ?? 0) : null;
                                $color = $pct !== null
                                    ? ($pct >= 70 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444'))
                                    : '#6366f1';
                                $deadlineSoon = $exam->available_until
                                    && !$exam->available_until->isPast()
                                    && $exam->available_until->diffInHours(now()) <= 72
                                    && !$mySession;
                            @endphp
                            <div style="display:flex;align-items:center;justify-content:space-between;
                                        padding:14px 16px;background:var(--surface-2);
                                        border:1px solid {{ $deadlineSoon ? 'rgba(239,68,68,.3)' : 'var(--border)' }};
                                        border-radius:10px;flex-wrap:wrap;gap:10px;">
                                <div style="flex:1;min-width:0;">
                                    <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $exam->title_mn }}</div>
                                    <div style="font-size:11px;color:var(--text-3);margin-top:3px;">
                                        {{ $exam->subject->name_mn ?? '' }} ·
                                        ⏱ {{ $exam->duration_minutes }} мин ·
                                        ❓ {{ $exam->total_questions }} асуулт
                                    </div>
                                    @if($exam->available_until)
                                        @if($exam->available_until->isPast())
                                            <div style="font-size:11px;color:var(--text-3);margin-top:4px;">
                                                ⊘ Дууссан ({{ $exam->available_until->diffForHumans() }})
                                            </div>
                                        @elseif($deadlineSoon)
                                            <div style="font-size:11px;color:#fca5a5;margin-top:4px;font-weight:700;">
                                                ⏰ {{ $exam->available_until->diffForHumans() }} дуусна
                                            </div>
                                        @else
                                            <div style="font-size:11px;color:var(--text-3);margin-top:4px;">
                                                📅 Дуусах: {{ $exam->available_until->format('M d, H:i') }}
                                            </div>
                                        @endif
                                    @endif
                                </div>

                                @if($pct !== null)
                                    <div style="text-align:center;background:{{ $color }}15;
                                                border:1px solid {{ $color }}30;border-radius:10px;
                                                padding:8px 14px;flex-shrink:0;">
                                        <div style="font-size:18px;font-weight:900;color:{{ $color }};">{{ $pct }}%</div>
                                        <div style="font-size:10px;color:var(--text-3);">Оноо</div>
                                    </div>
                                @endif

                                <div style="display:flex;gap:8px;flex-shrink:0;">
                                    @if($pct !== null)
                                        <a href="{{ route('exams.results', $mySession) }}" class="ey-btn ey-btn-ghost" style="font-size:12px;">
                                            📊 Дүн
                                        </a>
                                    @endif
                                    @if(!$exam->available_until || !$exam->available_until->isPast())
                                        <form method="POST" action="{{ route('exams.start', $exam) }}" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="ey-btn ey-btn-primary" style="font-size:12px;">
                                                {{ $pct !== null ? '🔄 Дахин' : '▶ Өгөх' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div style="padding:24px;text-align:center;color:var(--text-3);font-size:13px;">
                    Энэ ангид одоогоор шалгалт байхгүй байна
                </div>
            @endif
        </div>
    @empty
        <div class="card" style="padding:48px;text-align:center;">
            <div style="font-size:48px;margin-bottom:12px;">🏫</div>
            <div style="font-size:16px;font-weight:700;color:var(--text);margin-bottom:8px;">Анги байхгүй байна</div>
            <div style="font-size:13px;color:var(--text-3);">Багшаас урилга хүлээх эсвэл код оруулж нэгдэнэ үү</div>
        </div>
    @endforelse
</div>
@endsection
