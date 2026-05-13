@extends('layouts.teacher')
@section('title', 'Миний ангиуд')
@section('page-title', 'Миний ангиуд')
@section('page-subtitle', 'Имэйлээр сурагч нэмэх боломжтой ангиуд')

@section('content')
<div style="padding:24px;max-width:900px;margin:0 auto;">

    @if(session('success'))
    <div style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.3);border-radius:12px;padding:12px 16px;margin-bottom:20px;color:#10b981;font-size:13px;font-weight:600;">
        ✅ {{ session('success') }}
    </div>
    @endif

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
        <div></div>
        <a href="{{ route('teacher.classrooms.create') }}"
           style="background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;font-weight:700;padding:10px 22px;border-radius:12px;text-decoration:none;font-size:13px;">
            + Шинэ анги
        </a>
    </div>

    @if($classrooms->isEmpty())
    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:60px;text-align:center;">
        <div style="font-size:48px;margin-bottom:12px;">🏫</div>
        <div style="font-size:16px;font-weight:700;color:var(--text);margin-bottom:8px;">Анги байхгүй байна</div>
        <div style="font-size:13px;color:var(--text-3);margin-bottom:20px;">Анги үүсгэж, сурагчдыг имэйлээр нэм</div>
        <a href="{{ route('teacher.classrooms.create') }}"
           style="background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;font-weight:700;padding:12px 28px;border-radius:12px;text-decoration:none;font-size:14px;">
            Анги үүсгэх
        </a>
    </div>
    @else
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;">
        @foreach($classrooms as $cls)
        <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:22px;transition:border-color 0.15s;"
             onmouseover="this.style.borderColor='rgba(99,102,241,0.4)'" onmouseout="this.style.borderColor='var(--border)'">
            <div style="display:flex;align-items:start;justify-content:space-between;margin-bottom:14px;">
                <div style="width:44px;height:44px;background:rgba(99,102,241,0.12);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;">🏫</div>
                <span style="font-size:11px;font-weight:700;background:rgba(99,102,241,0.1);color:#818cf8;padding:3px 10px;border-radius:99px;">{{ $cls->code }}</span>
            </div>
            <div style="font-size:16px;font-weight:800;color:var(--text);margin-bottom:4px;">{{ $cls->name }}</div>
            @if($cls->description)
            <div style="font-size:12px;color:var(--text-3);margin-bottom:12px;line-height:1.5;">{{ $cls->description }}</div>
            @endif
            <div style="display:flex;align-items:center;gap:6px;margin-bottom:16px;">
                <span style="font-size:13px;color:var(--text-2);">👤 {{ $cls->students_count }} сурагч</span>
            </div>
            <a href="{{ route('teacher.classrooms.show', $cls) }}"
               style="display:block;text-align:center;background:var(--surface-2);border:1px solid var(--border);color:var(--text);font-weight:700;padding:10px;border-radius:10px;text-decoration:none;font-size:13px;transition:all 0.15s;"
               onmouseover="this.style.background='rgba(99,102,241,0.1)';this.style.borderColor='rgba(99,102,241,0.3)'"
               onmouseout="this.style.background='var(--surface-2)';this.style.borderColor='var(--border)'">
                Дэлгэрэнгүй →
            </a>
        </div>
        @endforeach
    </div>
    @endif

</div>
@endsection
