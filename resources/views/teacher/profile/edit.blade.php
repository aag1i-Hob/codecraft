@extends('layouts.teacher')
@section('title','Профайл засах')
@section('page-title','✏️ Профайл засах')

@section('content')
@include('teacher.partials.profile-header')
@include('teacher.partials.profile-tabs', ['active' => 'edit'])

<div style="max-width:760px;margin-top:14px;">
    <form method="POST" action="{{ route('teacher.profile.update') }}" enctype="multipart/form-data">
        @csrf @method('PATCH')

        {{-- ═══ AVATAR + ҮНДСЭН ИНФО ═══ --}}
        <div class="card" style="padding:24px;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">📸 Зураг ба үндсэн мэдээлэл</div>

            <div style="display:flex;gap:20px;align-items:flex-start;margin-bottom:20px;">
                <img src="{{ $user->avatar_url }}" id="avatar-preview"
                     style="width:80px;height:80px;border-radius:50%;border:2px solid var(--border);flex-shrink:0;" alt="">
                <div style="flex:1;">
                    <label class="ey-label">Шинэ зураг</label>
                    <input type="file" name="avatar" accept="image/*" onchange="previewAvatar(event)"
                           style="font-size:12px;color:var(--text-2);width:100%;">
                    <div style="font-size:11px;color:var(--text-3);margin-top:4px;">JPG, PNG · 5MB хүртэл</div>
                </div>
            </div>

            <div class="ey-stack">
                <div>
                    <label class="ey-label">Бүтэн нэр *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="ey-input ey-input-full">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div>
                        <label class="ey-label">Имэйл *</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="ey-input ey-input-full">
                    </div>
                    <div>
                        <label class="ey-label">Утас</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="ey-input ey-input-full" placeholder="9911-2233">
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ МЭРГЭЖИЛ ═══ --}}
        <div class="card" style="padding:24px;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">🎓 Мэргэжлийн мэдээлэл</div>

            <div class="ey-stack">
                <div>
                    <label class="ey-label">Сургууль</label>
                    <input type="text" name="school" value="{{ old('school', $user->school) }}" class="ey-input ey-input-full">
                </div>

                <div>
                    <label class="ey-label">Багшилсан жил</label>
                    <input type="number" name="years_experience" min="0" max="60"
                           value="{{ old('years_experience', $user->years_experience) }}"
                           class="ey-input" style="max-width:140px;">
                </div>

                <div>
                    <label class="ey-label">Заадаг хичээлүүд <span style="font-weight:400;color:var(--text-3);">(check хийж сонгоно)</span></label>
                    @php $myExpertise = is_array($user->subject_expertise) ? $user->subject_expertise : []; @endphp
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px;background:var(--surface);padding:14px;border-radius:10px;">
                        @foreach($subjects as $s)
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;">
                                <input type="checkbox" name="subject_expertise[]" value="{{ $s->name_mn }}"
                                       @checked(in_array($s->name_mn, $myExpertise))>
                                {{ $s->icon ?? '📚' }} {{ $s->name_mn }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="ey-label">Намтар / тухай</label>
                    <textarea name="bio" rows="4" class="ey-input ey-input-full" maxlength="1000"
                              placeholder="Өөрийн талаар, заах хичээл, туршлага гэх мэт богино танилцуулга...">{{ old('bio', $user->bio) }}</textarea>
                    <div style="font-size:11px;color:var(--text-3);margin-top:4px;">Дээд тал нь 1000 тэмдэгт</div>
                </div>
            </div>
        </div>

        {{-- ═══ ЛИНКҮҮД ═══ --}}
        <div class="card" style="padding:24px;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">🔗 Холбоосууд</div>

            <div class="ey-stack">
                <div>
                    <label class="ey-label">LinkedIn профайл</label>
                    <input type="url" name="linkedin_url" value="{{ old('linkedin_url', $user->linkedin_url) }}"
                           class="ey-input ey-input-full" placeholder="https://linkedin.com/in/your-handle">
                </div>
                <div>
                    <label class="ey-label">Хувийн вэб</label>
                    <input type="url" name="website_url" value="{{ old('website_url', $user->website_url) }}"
                           class="ey-input ey-input-full" placeholder="https://example.com">
                </div>
            </div>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="ey-btn ey-btn-primary">✓ Хадгалах</button>
            <a href="{{ route('teacher.profile.show') }}" class="ey-btn ey-btn-ghost">Болих</a>
        </div>
    </form>
</div>

<script>
function previewAvatar(event) {
    const file = event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (e) => document.getElementById('avatar-preview').src = e.target.result;
    reader.readAsDataURL(file);
}
</script>
@endsection
