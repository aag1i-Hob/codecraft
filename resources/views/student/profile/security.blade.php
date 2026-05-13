@extends('layouts.app')
@section('title','Аюулгүй байдал')
@section('page-title','🔒 Аюулгүй байдал')

@section('content')
@include('student.partials.profile-header')
@include('student.partials.profile-tabs', ['active' => 'security'])

<div style="max-width:720px;display:flex;flex-direction:column;gap:14px;">

    {{-- ═══ НУУЦ ҮГ СОЛИХ ═══ --}}
    <div class="card" style="padding:24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:6px;">🔑 Нууц үг солих</div>
        <div style="font-size:12px;color:var(--text-3);margin-bottom:18px;">
            Аюулгүй байдлын үүднээс нууц үгээ тогтмол шинэчилнэ үү.
        </div>

        <form method="POST" action="{{ route('profile.password') }}">
            @csrf @method('PATCH')

            <div class="ey-stack">
                <div>
                    <label class="ey-label">Одоогийн нууц үг *</label>
                    <input type="password" name="current_password" required class="ey-input ey-input-full" autocomplete="current-password">
                </div>
                <div>
                    <label class="ey-label">Шинэ нууц үг *</label>
                    <input type="password" name="password" required minlength="8" class="ey-input ey-input-full" autocomplete="new-password">
                    <div style="font-size:11px;color:var(--text-3);margin-top:4px;">8-аас дээш тэмдэгттэй, тоо/үсэг агуулсан байх</div>
                </div>
                <div>
                    <label class="ey-label">Нууц үг давтан баталгаажуулах *</label>
                    <input type="password" name="password_confirmation" required class="ey-input ey-input-full">
                </div>
            </div>

            <div style="margin-top:18px;">
                <button type="submit" class="ey-btn ey-btn-primary">🔑 Нууц үг шинэчлэх</button>
            </div>
        </form>
    </div>

    {{-- ═══ НЭВТРЭЛТИЙН ТҮҮХ ═══ --}}
    <div class="card" style="padding:24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📜 Бүртгэлийн мэдээлэл</div>

        <div style="display:grid;grid-template-columns:160px 1fr;gap:10px 16px;font-size:13px;">
            <div style="color:var(--text-3);">Бүртгүүлсэн:</div>
            <div style="color:var(--text);font-weight:600;">{{ $user->created_at->format('Y оны M сарын d') }}</div>

            <div style="color:var(--text-3);">Сүүлд орсон:</div>
            <div style="color:var(--text);">
                @if($user->last_login_at ?? null)
                    {{ \Carbon\Carbon::parse($user->last_login_at)->format('Y.m.d H:i') }}
                @else
                    —
                @endif
            </div>

            <div style="color:var(--text-3);">Имэйл баталгаажсан:</div>
            <div>
                @if($user->email_verified_at)
                    <span style="color:#10b981;font-weight:700;">✓ Баталгаажсан</span>
                @else
                    <span style="color:#ef4444;font-weight:700;">⊘ Баталгаажаагүй</span>
                @endif
            </div>
        </div>
    </div>

    {{-- ═══ АЮУЛГҮЙ БАЙДЛЫН ЗӨВЛӨМЖ ═══ --}}
    <div class="card" style="padding:20px;background:rgba(245,158,11,.04);border-color:rgba(245,158,11,.2);">
        <div style="font-size:14px;font-weight:800;color:#fbbf24;margin-bottom:10px;">⚠️ Аюулгүй байдлын зөвлөмж</div>
        <ul style="margin:0;padding-left:18px;font-size:12px;color:var(--text-2);line-height:1.8;">
            <li>Нууц үгээ хэн нэгэнтэй битгий хуваалцаарай.</li>
            <li>Олон нийтийн компьютер ашиглавал "санах" сонголтыг идэвхгүй болгоно.</li>
            <li>Шинэ сэжигтэй нэвтрэлт ажиглавал нууц үгээ нэн даруй шинэчилнэ үү.</li>
            <li>Нэг нууц үгийг олон сайтад бүү ашиглана.</li>
        </ul>
    </div>

    {{-- ═══ DANGER ZONE — бүртгэл устгах ═══ --}}
    <div class="card" style="padding:24px;background:rgba(239,68,68,.03);border:1px solid rgba(239,68,68,.2);">
        <div style="font-size:14px;font-weight:800;color:#fca5a5;margin-bottom:6px;">⚠️ Аюултай бүс</div>
        <div style="font-size:12px;color:var(--text-3);margin-bottom:14px;line-height:1.6;">
            Бүртгэл устгах нь буцаах боломжгүй үйлдэл. Бүх тестийн түүх, XP, achievement зэрэг бүрэн арилна.
        </div>

        <button type="button" onclick="document.getElementById('delete-form').style.display='block';this.style.display='none';"
                class="ey-btn ey-btn-ghost" style="color:#ef4444;border-color:rgba(239,68,68,.3);">
            🗑 Бүртгэл устгах
        </button>

        <form method="POST" action="{{ route('profile.destroy') }}" id="delete-form" style="display:none;margin-top:14px;"
              onsubmit="return confirm('Та бүртгэлээ устгахдаа итгэлтэй байна уу? Энэ үйлдлийг буцаах боломжгүй!')">
            @csrf @method('DELETE')
            <div class="ey-stack" style="max-width:400px;">
                <div>
                    <label class="ey-label" style="color:#fca5a5;">Баталгаажуулахын тулд нууц үг оруулна уу *</label>
                    <input type="password" name="password" required class="ey-input ey-input-full">
                </div>
                <button type="submit" class="ey-btn" style="background:#ef4444;color:#fff;">
                    🗑 Бүртгэлээ бүрмөсөн устгах
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
