@extends('layouts.admin')
@section('title', 'Хэрэглэгч засах')
@section('page-title', '✏️ Хэрэглэгч засах')

@section('content')
<div style="max-width:680px;">
    <div class="ey-card" style="padding:28px;">
        <form method="POST" action="{{ route('admin.users.update', $user) }}">
            @csrf @method('PATCH')
            <div class="ey-stack">

                {{-- Profile preview --}}
                <div style="display:flex;align-items:center;gap:14px;padding:16px;background:var(--surface);border-radius:12px;">
                    <img src="{{ $user->avatar_url }}" style="width:48px;height:48px;border-radius:50%;" alt="">
                    <div>
                        <div style="font-weight:700;color:var(--text);">{{ $user->name }}</div>
                        <div style="font-size:12px;color:var(--text-3);">
                            ID: {{ $user->id }} · Бүртгүүлсэн: {{ $user->created_at->format('Y.m.d') }}
                            @if($user->last_login_at ?? null)
                                · Сүүлд орсон: {{ $user->last_login_at->diffForHumans() }}
                            @endif
                        </div>
                    </div>
                </div>

                <div>
                    <label class="ey-label">Бүтэн нэр *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="ey-input ey-input-full">
                </div>

                <div>
                    <label class="ey-label">Имэйл *</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="ey-input ey-input-full">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div>
                        <label class="ey-label">Шинэ нууц үг <span style="font-weight:400;color:var(--text-3);">(хоосон = өөрчлөхгүй)</span></label>
                        <input type="password" name="password" minlength="8" class="ey-input ey-input-full">
                    </div>
                    <div>
                        <label class="ey-label">Нууц үг давтах</label>
                        <input type="password" name="password_confirmation" class="ey-input ey-input-full">
                    </div>
                </div>

                <div>
                    <label class="ey-label">Үүрэг *</label>
                    <select name="role" class="ey-select ey-input-full" {{ $user->id==auth()->id()?'disabled':'' }}>
                        <option value="student" @selected(old('role',$user->role)==='student')>🎓 Суралцагч</option>
                        <option value="teacher" @selected(old('role',$user->role)==='teacher')>👨‍🏫 Багш</option>
                        <option value="admin"   @selected(old('role',$user->role)==='admin')>⚙️ Админ</option>
                    </select>
                    @if($user->id==auth()->id())<div style="font-size:11px;color:var(--text-3);margin-top:4px;">Өөрийнхөө үүргийг өөрчлөх боломжгүй</div>@endif
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div>
                        <label class="ey-label">Сургууль</label>
                        <input type="text" name="school" value="{{ old('school', $user->school) }}" class="ey-input ey-input-full">
                    </div>
                    <div>
                        <label class="ey-label">Анги</label>
                        <select name="grade" class="ey-select ey-input-full">
                            <option value="">—</option>
                            @foreach([10,11,12] as $g)
                                <option value="{{ $g }}" @selected(old('grade',$user->grade)==$g)>{{ $g }}-р анги</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- ═══ ЭРХҮҮД (зөвхөн super admin тохируулна, зөвхөн admin role-той хэрэглэгчид) ═══ --}}
                @if((auth()->user()->is_super_admin ?? false) && $user->isAdmin() && $user->id !== auth()->id())
                    <div style="border-top:1px solid var(--border);padding-top:20px;margin-top:6px;">
                        <label class="ey-label" style="font-weight:800;color:#fca5a5;">🛡️ Админы эрхүүд</label>
                        <div style="font-size:11px;color:var(--text-3);margin-bottom:10px;">
                            Хэрэв нэг ч эрх сонгогдоогүй бол энэ админ <strong>бүх эрхтэй</strong> (back-compat).
                            Сонгож тохируулсан үед зөвхөн тэр эрхүүдийг ашиглана.
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;background:var(--surface);padding:14px;border-radius:10px;">
                            @foreach($permissions as $key => $label)
                                <label style="display:flex;align-items:center;gap:8px;padding:6px 8px;cursor:pointer;border-radius:6px;font-size:13px;">
                                    <input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $userPermissions))>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div style="display:flex;gap:10px;margin-top:8px;">
                    <button type="submit" class="ey-btn ey-btn-primary">✓ Хадгалах</button>
                    <a href="{{ route('admin.users.show', $user) }}" class="ey-btn ey-btn-ghost">Буцах</a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
