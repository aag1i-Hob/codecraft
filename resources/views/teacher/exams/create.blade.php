@extends('layouts.teacher')
@section('title', 'Шалгалт үүсгэх')
@section('page-title', 'Шинэ шалгалт үүсгэх')
@section('page-subtitle', 'Асуултуудыг сонгоод шалгалт үүсгэнэ')

@section('content')
<div style="padding:24px;max-width:900px;margin:0 auto;">
    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:28px;">
        <form method="POST" action="{{ route('teacher.exams.store') }}">
            @csrf

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
                <div style="grid-column:span 2;">
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Шалгалтын нэр *</label>
                    <input type="text" name="title_mn" value="{{ old('title_mn') }}" required
                           style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:11px 14px;color:var(--text);font-size:14px;outline:none;box-sizing:border-box;">
                </div>
                {{-- Анги сонгох --}}
                <div style="grid-column:span 2;">
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">🏫 Анги (заавал биш)</label>
                    <select name="classroom_id" style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:11px 14px;color:var(--text);font-size:13px;">
                        <option value="">— Тусдаа шалгалт (ангид хамааралгүй) —</option>
                        @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" {{ old('classroom_id')==$cls->id?'selected':'' }}>
                            {{ $cls->name }} ({{ $cls->accepted_count }} сурагч)
                        </option>
                        @endforeach
                    </select>
                    <div style="font-size:11px;color:var(--text-3);margin-top:4px;">Анги сонговол тэр ангийн сурагчид шалгалтын мэдэгдэл авна</div>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Хичээл</label>
                    <select name="subject_id" style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:11px 14px;color:var(--text);font-size:13px;">
                        <option value="">— Сонгох —</option>
                        @foreach($subjects as $s)<option value="{{ $s->id }}" @selected(old('subject_id')==$s->id)>{{ $s->name_mn }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Хугацаа (минут) *</label>
                    <input type="number" name="duration_minutes" value="{{ old('duration_minutes', 30) }}" min="5" max="300" required
                           style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:11px 14px;color:var(--text);font-size:13px;outline:none;box-sizing:border-box;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Тэнцэх оноо (%) *</label>
                    <input type="number" name="passing_score" value="{{ old('passing_score', 60) }}" min="0" max="100" required
                           style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:11px 14px;color:var(--text);font-size:13px;outline:none;box-sizing:border-box;">
                </div>
                <div style="display:flex;align-items:center;gap:8px;padding-top:24px;">
                    <input type="checkbox" name="is_random" id="is_random" value="1" {{ old('is_random') ? 'checked' : '' }}>
                    <label for="is_random" style="font-size:13px;color:var(--text-2);margin:0;cursor:pointer;">Асуултыг санамсаргүй дарааллаар харуулах</label>
                </div>
            </div>

            {{-- Question selection --}}
            <div style="margin-bottom:20px;">
                <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:10px;">Асуулт сонгох * ({{ count($myQuestions) }} боломжит асуулт)</label>
                @if($myQuestions->isEmpty())
                <div style="background:rgba(239,68,68,.07);border:1px solid rgba(239,68,68,.2);border-radius:10px;padding:16px;text-align:center;">
                    <p style="margin:0;color:#f87171;font-size:13px;">Асуулт байхгүй байна. <a href="{{ route('teacher.questions.create') }}" style="color:#f87171;font-weight:700;">Асуулт нэмэх →</a></p>
                </div>
                @else
                <div style="max-height:320px;overflow-y:auto;border:1px solid var(--border);border-radius:10px;">
                    @foreach($myQuestions as $q)
                    <label style="display:flex;align-items:center;gap:12px;padding:12px 16px;border-bottom:1px solid var(--border);cursor:pointer;margin:0;" onmouseover="this.style.background='var(--surface-2)'" onmouseout="this.style.background=''">
                        <input type="checkbox" name="question_ids[]" value="{{ $q->id }}" style="accent-color:#6366f1;">
                        <div style="flex:1;">
                            <p style="margin:0;font-size:13px;color:var(--text-2);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $q->body }}</p>
                            <p style="margin:2px 0 0;font-size:11px;color:var(--text-3);">{{ $q->subject->name_mn ?? '' }} {{ $q->topic ? '· '.$q->topic->name_mn : '' }} · {{ ['easy'=>'Хялбар','medium'=>'Дунд','hard'=>'Хэцүү'][$q->difficulty] }}</p>
                        </div>
                    </label>
                    @endforeach
                </div>
                @error('question_ids')<p style="color:#f87171;font-size:11px;margin:4px 0 0;">{{ $message }}</p>@enderror
                @endif
            </div>

            <div style="display:flex;gap:12px;">
                <button type="submit" {{ $myQuestions->isEmpty() ? 'disabled' : '' }} style="background:#6366f1;color:#fff;border:none;border-radius:10px;padding:11px 28px;font-size:14px;font-weight:700;cursor:pointer;opacity:{{ $myQuestions->isEmpty() ? '.5' : '1' }};">Шалгалт үүсгэх</button>
                <a href="{{ route('teacher.exams.index') }}" style="color:var(--text-3);font-size:14px;text-decoration:none;padding:11px 0;">Цуцлах</a>
            </div>
        </form>
    </div>
</div>
@endsection
