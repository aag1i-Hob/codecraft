@extends('layouts.teacher')
@section('title', 'Шалгалтууд')
@section('page-title', 'Шалгалтын жагсаалт')
@section('page-subtitle', 'Миний бүх шалгалтуудыг удирдах')

@section('content')
<div style="display:flex;flex-direction:column;gap:16px;">

    @if($myQuestionCount < 1)
    <div style="background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.25);border-radius:12px;padding:14px 18px;">
        <p style="margin:0;font-size:13px;color:#fbbf24;">⚠️ Шалгалт үүсгэхийн тулд эхлээд <a href="{{ route('teacher.questions.create') }}" style="color:#fbbf24;font-weight:700;">асуулт нэмэх</a> хэрэгтэй.</p>
    </div>
    @endif

    {{-- Toolbar --}}
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:space-between;">
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
            <select name="subject_id" class="ey-select" style="max-width:160px;">
                <option value="">Бүх хичээл</option>
                @foreach($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id')==$s->id)>{{ $s->name_mn }}</option>@endforeach
            </select>
            <select name="classroom_id" class="ey-select" style="max-width:160px;">
                <option value="">Бүх анги</option>
                @foreach(\App\Models\Classroom::where('teacher_id',auth()->id())->get() as $cls)
                <option value="{{ $cls->id }}" @selected(request('classroom_id')==$cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
            <select name="status" class="ey-select" style="max-width:140px;">
                <option value="">Бүх төлөв</option>
                <option value="active" @selected(request('status')==='active')>Идэвхтэй</option>
                <option value="inactive" @selected(request('status')==='inactive')>Идэвхгүй</option>
            </select>
            <button type="submit" class="ey-btn ey-btn-ghost ey-btn-sm">Шүүх</button>
        </form>
        <a href="{{ route('teacher.exams.create') }}" class="ey-btn ey-btn-primary ey-btn-sm">+ Шалгалт үүсгэх</a>
    </div>

    <div class="ey-card">
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border);background:var(--surface);">
                        <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Шалгалт</th>
                        <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Хичээл</th>
                        <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Анги</th>
                        <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Асуулт</th>
                        <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Оролдлого</th>
                        <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Дундаж</th>
                        <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Төлөв</th>
                        <th style="padding:10px 16px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Үйлдэл</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($exams as $exam)
                    @php
                        $sessCount = $exam->sessions()->where('status','completed')->count();
                        $avgScore  = $exam->sessions()->where('status','completed')->avg('percentage');
                    @endphp
                    <tr style="border-bottom:1px solid var(--border-light);transition:background .1s;" onmouseover="this.style.background='var(--surface)'" onmouseout="this.style.background=''">
                        <td style="padding:12px 16px;">
                            <div style="font-weight:600;color:var(--text);">{{ $exam->title_mn }}</div>
                            <div style="font-size:10px;color:var(--text-3);margin-top:2px;">{{ $exam->duration_minutes }} мин · Тэнцэх: {{ $exam->passing_score }}%</div>
                        </td>
                        <td style="padding:12px;text-align:center;font-size:12px;color:var(--text-3);">{{ $exam->subject->name_mn ?? '—' }}</td>
                        <td style="padding:12px;text-align:center;">
                            @if($exam->classroom)
                            <a href="{{ route('teacher.classrooms.show', $exam->classroom) }}" style="font-size:11px;color:#10b981;font-weight:700;text-decoration:none;">🏫 {{ $exam->classroom->name }}</a>
                            @else
                            <span style="font-size:11px;color:var(--text-3);">—</span>
                            @endif
                        </td>
                        <td style="padding:12px;text-align:center;color:var(--text-3);">{{ $exam->total_questions }}</td>
                        <td style="padding:12px;text-align:center;font-weight:600;color:var(--text);">{{ $sessCount }}</td>
                        <td style="padding:12px;text-align:center;">
                            @if($avgScore !== null)
                                <span style="font-weight:700;color:{{ $avgScore>=60?'#10b981':'#ef4444' }};">{{ round($avgScore) }}%</span>
                            @else<span style="color:var(--text-3);">—</span>@endif
                        </td>
                        <td style="padding:12px;text-align:center;">
                            <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;{{ $exam->is_active ? 'background:rgba(16,185,129,.1);color:#10b981;' : 'background:rgba(239,68,68,.08);color:#ef4444;' }}">
                                {{ $exam->is_active ? '● Идэвхтэй' : '⊘ Идэвхгүй' }}
                            </span>
                        </td>
                        <td style="padding:12px 16px;text-align:right;">
                            <div style="display:flex;align-items:center;justify-content:flex-end;gap:4px;">
                                <a href="{{ route('teacher.exams.show', $exam) }}" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:11px;">📊 Дүн</a>
                                <a href="{{ route('teacher.exams.edit', $exam) }}" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:11px;">✏️</a>
                                <form method="POST" action="{{ route('teacher.exams.toggle', $exam) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="ey-btn ey-btn-sm" style="font-size:11px;{{ $exam->is_active ? 'background:rgba(245,158,11,.08);color:#f59e0b;' : 'background:rgba(16,185,129,.08);color:#10b981;' }}">
                                        {{ $exam->is_active ? '⊘' : '✓' }}
                                    </button>
                                </form>
                                @if(!$sessCount)
                                <form method="POST" action="{{ route('teacher.exams.destroy', $exam) }}" style="display:inline;" onsubmit="return confirm('Шалгалт устгах уу?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ey-btn ey-btn-sm" style="font-size:11px;background:rgba(239,68,68,.08);color:#ef4444;">🗑</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="padding:56px;text-align:center;color:var(--text-3);">
                            <div style="font-size:36px;margin-bottom:10px;">📋</div>
                            <div style="font-size:14px;font-weight:700;margin-bottom:8px;">Шалгалт байхгүй байна</div>
                            <a href="{{ route('teacher.exams.create') }}" class="ey-btn ey-btn-primary ey-btn-sm">+ Шалгалт үүсгэх</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($exams->hasPages())
        <div style="padding:14px 16px;border-top:1px solid var(--border-light);">{{ $exams->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection
