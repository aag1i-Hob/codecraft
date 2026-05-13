@extends('layouts.admin')
@section('title', 'Хэрэглэгч нэмэх')
@section('page-title', '+ Хэрэглэгч нэмэх')
@section('page-subtitle', 'Шинэ хэрэглэгчийн бүртгэл үүсгэх')

@section('content')
<div style="max-width:580px;">
<div class="ey-card" style="padding:28px;">
    <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        <div class="ey-stack">
            <div>
                <label class="ey-label">Бүтэн нэр *</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="ey-input ey-input-full">
                @error('name')<div class="ey-error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="ey-label">Имэйл хаяг *</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="ey-input ey-input-full">
                @error('email')<div class="ey-error">{{ $message }}</div>@enderror
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <div>
                    <label class="ey-label">Нууц үг *</label>
                    <input type="password" name="password" required minlength="8" class="ey-input ey-input-full">
                </div>
                <div>
                    <label class="ey-label">Нууц үг давтах *</label>
                    <input type="password" name="password_confirmation" required class="ey-input ey-input-full">
                </div>
            </div>
            <div>
                <label class="ey-label">Үүрэг *</label>
                <select name="role" class="ey-select ey-input-full" required>
                    <option value="student" @selected(old('role')==='student')>🎓 Суралцагч</option>
                    <option value="teacher" @selected(old('role')==='teacher')>👨‍🏫 Багш</option>
                    <option value="admin"   @selected(old('role')==='admin')>⚙️ Админ</option>
                </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <div>
                    <label class="ey-label">Сургууль</label>
                    <input type="text" name="school" value="{{ old('school') }}" class="ey-input ey-input-full">
                </div>
                <div>
                    <label class="ey-label">Анги (сурагч)</label>
                    <select name="grade" class="ey-select ey-input-full">
                        <option value="">—</option>
                        @foreach([10,11,12] as $g)<option value="{{ $g }}" @selected(old('grade')==$g)>{{ $g }}-р анги</option>@endforeach
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:8px;">
                <button type="submit" class="ey-btn ey-btn-primary">✓ Үүсгэх</button>
                <a href="{{ route('admin.users.index') }}" class="ey-btn ey-btn-ghost">Буцах</a>
            </div>
        </div>
    </form>
</div>
</div>
@endsection
