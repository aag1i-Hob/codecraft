@extends('layouts.app')
@section('title','Профайл засах')
@section('page-title','✏️ Профайл засах')

@section('content')
@include('student.partials.profile-header')
@include('student.partials.profile-tabs', ['active' => 'edit'])

<div style="max-width:720px;">
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
        @csrf @method('PATCH')

        {{-- ═══ AVATAR ═══ --}}
        <div class="card" style="padding:24px;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">📸 Профайл зураг</div>
            <div style="display:flex;gap:20px;align-items:center;">
                <img src="{{ $user->avatar_url ?? '' }}" id="avatar-preview"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                     style="width:80px;height:80px;border-radius:50%;border:2px solid var(--border);object-fit:cover;flex-shrink:0;" alt="">
                <div style="display:none;width:80px;height:80px;border-radius:50%;
                            background:linear-gradient(135deg,#6366f1,#a855f7);color:#fff;
                            align-items:center;justify-content:center;font-size:30px;font-weight:900;">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div style="flex:1;">
                    <input type="file" name="avatar" accept="image/*" onchange="previewAvatar(event)"
                           style="font-size:12px;color:var(--text-2);width:100%;">
                    <div style="font-size:11px;color:var(--text-3);margin-top:4px;">JPG, PNG · 5MB хүртэл</div>
                </div>
            </div>
        </div>

        {{-- ═══ ҮНДСЭН МЭДЭЭЛЭЛ ═══ --}}
        <div class="card" style="padding:24px;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">📋 Хувийн мэдээлэл</div>

            <div class="ey-stack">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div>
                        <label class="ey-label">Бүтэн нэр *</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="ey-input ey-input-full">
                    </div>
                    <div>
                        <label class="ey-label">Имэйл *</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="ey-input ey-input-full">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div>
                        <label class="ey-label">Утас</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="ey-input ey-input-full" placeholder="9911-2233">
                    </div>
                    <div>
                        <label class="ey-label">Хот / аймаг</label>
                        <input type="text" name="city" value="{{ old('city', $user->city) }}" class="ey-input ey-input-full" placeholder="Улаанбаатар">
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ СУРГУУЛЬ ═══ --}}
        <div class="card" style="padding:24px;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">🎓 Сургалтын мэдээлэл</div>

            <div class="ey-stack">
                <div>
                    <label class="ey-label">Сургууль</label>
                    <input type="text" name="school" value="{{ old('school', $user->school) }}" class="ey-input ey-input-full" placeholder="Сургуулийн нэр">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div>
                        <label class="ey-label">Анги</label>
                        <select name="grade" class="ey-select ey-input-full">
                            <option value="">— Сонгох —</option>
                            @foreach(range(9, 12) as $g)
                                <option value="{{ $g }}" @selected(old('grade', $user->grade) == $g)>{{ $g }}-р анги</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ey-label">ЭЕШ огноо</label>
                        <input type="date" name="exam_date" value="{{ old('exam_date', $user->exam_date) }}" class="ey-input ey-input-full">
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ НАМТАР ═══ --}}
        <div class="card" style="padding:24px;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">💬 Намтар / тухай</div>
            <textarea name="bio" rows="3" maxlength="500" class="ey-input ey-input-full"
                      placeholder="Өөрийн талаар богино танилцуулга...">{{ old('bio', $user->bio) }}</textarea>
            <div style="font-size:11px;color:var(--text-3);margin-top:4px;">Дээд тал нь 500 тэмдэгт</div>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="ey-btn ey-btn-primary">💾 Хадгалах</button>
            <a href="{{ route('profile.show') }}" class="ey-btn ey-btn-ghost">Болих</a>
        </div>
    </form>
</div>

<script>
function previewAvatar(event) {
    const file = event.target.files[0];
    if (!file) return;
    const r = new FileReader();
    r.onload = (e) => {
        const img = document.getElementById('avatar-preview');
        img.src = e.target.result;
        img.style.display = 'block';
        if (img.nextElementSibling) img.nextElementSibling.style.display = 'none';
    };
    r.readAsDataURL(file);
}
</script>
@endsection
