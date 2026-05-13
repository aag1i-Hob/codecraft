@extends('layouts.teacher')
@section('title', 'Анги үүсгэх')
@section('page-title', 'Анги үүсгэх')
@section('page-subtitle', 'Шинэ анги нэмж сурагчдыг имэйлээр урих')

@section('content')
<div style="padding:24px;max-width:560px;margin:0 auto;">
    <div style="background:var(--card);border:1px solid var(--border);border-radius:20px;padding:32px;">
        <form method="POST" action="{{ route('teacher.classrooms.store') }}">
            @csrf

            <div style="margin-bottom:20px;">
                <label style="display:block;font-size:13px;font-weight:700;color:var(--text-2);margin-bottom:8px;">Ангийн нэр *</label>
                <input type="text" name="name" value="{{ old('name') }}"
                       placeholder="Жишээ: 11-р анги, Математикийн бүлэг А"
                       style="width:100%;background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:12px 16px;color:var(--text);font-size:14px;outline:none;box-sizing:border-box;"
                       required>
                @error('name')
                <p style="color:#ef4444;font-size:12px;margin-top:4px;">{{ $message }}</p>
                @enderror
            </div>

            <div style="margin-bottom:28px;">
                <label style="display:block;font-size:13px;font-weight:700;color:var(--text-2);margin-bottom:8px;">Тайлбар</label>
                <textarea name="description" rows="3"
                          placeholder="Ангийн товч тайлбар (заавал биш)"
                          style="width:100%;background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:12px 16px;color:var(--text);font-size:14px;outline:none;resize:vertical;box-sizing:border-box;">{{ old('description') }}</textarea>
            </div>

            <div style="display:flex;gap:12px;">
                <a href="{{ route('teacher.classrooms.index') }}"
                   style="flex:1;display:block;text-align:center;background:var(--surface-2);border:1px solid var(--border);color:var(--text);font-weight:700;padding:13px;border-radius:12px;text-decoration:none;font-size:14px;">
                    Буцах
                </a>
                <button type="submit"
                        style="flex:2;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;font-weight:800;padding:13px;border-radius:12px;border:none;cursor:pointer;font-size:14px;">
                    Анги үүсгэх →
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
