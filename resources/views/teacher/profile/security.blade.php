@extends('layouts.teacher')
@section('title','Аюулгүй байдал')
@section('page-title','🔒 Аюулгүй байдал')

@section('content')
@include('teacher.partials.profile-header')
@include('teacher.partials.profile-tabs', ['active' => 'security'])

<div style="max-width:760px;margin-top:14px;display:flex;flex-direction:column;gap:14px;">

    {{-- ═══ НУУЦ ҮГ СОЛИХ ═══ --}}
    <div class="card" style="padding:24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:6px;">🔑 Нууц үг солих</div>
        <div style="font-size:12px;color:var(--text-3);margin-bottom:16px;">Аюулгүй байдлын үүднээс нууц үгээ тогтмол шинэчилнэ үү.</div>

        <form method="POST" action="{{ route('teacher.profile.password') }}">
            @csrf @method('PATCH')

            <div class="ey-stack">
                <div>
                    <label class="ey-label">Одоогийн нууц үг *</label>
                    <input type="password" name="current_password" required class="ey-input ey-input-full" autocomplete="current-password">
                </div>
                <div>
                    <label class="ey-label">Шинэ нууц үг *</label>
                    <input type="password" name="password" required minlength="8" class="ey-input ey-input-full" autocomplete="new-password">
                    <div style="font-size:11px;color:var(--text-3);margin-top:4px;">8-аас дээш тэмдэгттэй, тоо, том үсэг агуулсан байх</div>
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

    {{-- ═══ TWO-FACTOR AUTH ═══ --}}
    <div class="card" style="padding:24px;">
        <div style="display:flex;align-items:start;justify-content:space-between;gap:14px;flex-wrap:wrap;">
            <div style="flex:1;min-width:240px;">
                <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:6px;">🛡️ Хоёр түвшний баталгаажуулалт</div>
                <div style="font-size:12px;color:var(--text-3);line-height:1.6;">
                    Идэвхжүүлсэн тохиолдолд таны бүртгэлд нэвтрэхдээ нууц үгээс гадна нэмэлт код шаардагдана.
                    Энэ нь таны бүртгэлийн аюулгүй байдлыг ихээхэн дээшлүүлнэ.
                </div>
            </div>
            <div style="flex-shrink:0;">
                @if($user->two_factor_enabled ?? false)
                    <span style="font-size:11px;font-weight:700;padding:5px 12px;border-radius:99px;background:rgba(16,185,129,.1);color:#10b981;">
                        ● ИДЭВХТЭЙ
                    </span>
                @else
                    <span style="font-size:11px;font-weight:700;padding:5px 12px;border-radius:99px;background:rgba(148,163,184,.1);color:#94a3b8;">
                        ⊘ ИДЭВХГҮЙ
                    </span>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('teacher.profile.two-factor') }}" style="margin-top:16px;">
            @csrf
            @if($user->two_factor_enabled ?? false)
                <button type="submit" class="ey-btn ey-btn-ghost" style="color:#ef4444;border-color:rgba(239,68,68,.3);"
                        onclick="return confirm('Хоёр түвшний баталгаажуулалт идэвхгүй болгох уу?')">
                    ⊘ Идэвхгүй болгох
                </button>
            @else
                <button type="submit" class="ey-btn ey-btn-primary">✓ Идэвхжүүлэх</button>
            @endif
        </form>
    </div>

    {{-- ═══ НЭВТРЭЛТИЙН ТҮҮХ ═══ --}}
    <div class="card" style="padding:24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📜 Сүүлийн нэвтрэлт</div>

        <div style="display:grid;grid-template-columns:140px 1fr;gap:10px 16px;font-size:13px;">
            <div style="color:var(--text-3);">Сүүлд нэвтэрсэн:</div>
            <div style="color:var(--text);font-weight:600;">
                @if($lastLogin)
                    {{ \Carbon\Carbon::parse($lastLogin)->format('Y.m.d H:i') }}
                    <span style="color:var(--text-3);font-weight:400;">({{ \Carbon\Carbon::parse($lastLogin)->diffForHumans() }})</span>
                @else
                    —
                @endif
            </div>

            <div style="color:var(--text-3);">IP хаяг:</div>
            <div style="color:var(--text);font-family:monospace;">{{ $lastIp ?? '—' }}</div>

            <div style="color:var(--text-3);">Имэйл баталгаажсан:</div>
            <div>
                @if($user->email_verified_at)
                    <span style="color:#10b981;font-weight:700;">✓ Баталгаажсан</span>
                    <span style="color:var(--text-3);font-size:11px;">({{ $user->email_verified_at->format('Y.m.d') }})</span>
                @else
                    <span style="color:#ef4444;font-weight:700;">⊘ Баталгаажаагүй</span>
                @endif
            </div>
        </div>
    </div>

    {{-- ═══ ДАНСНЫ ХАМГААЛАЛТ ═══ --}}
    <div class="card" style="padding:24px;background:rgba(245,158,11,.04);border:1px solid rgba(245,158,11,.15);">
        <div style="font-size:14px;font-weight:800;color:#fbbf24;margin-bottom:10px;">⚠️ Аюулгүй байдлын зөвлөмж</div>
        <ul style="margin:0;padding-left:20px;font-size:12px;color:var(--text-2);line-height:1.8;">
            <li>Нууц үгээ хэн нэгэнтэй хуваалцах ёсгүй, тэр дундаа имэйл, чат гэх мэт суваагаар явуулахгүй.</li>
            <li>Олон нийтийн компьютер, кафе вэб дээр нэвтрэхдээ "санах" товчийг идэвхгүй болгоно.</li>
            <li>Хоёр түвшний баталгаажуулалтыг идэвхжүүлэхийг зөвлөнө.</li>
            <li>Шинээр сэжигтэй нэвтрэлт ажиглавал нууц үгээ нэн даруй шинэчилнэ үү.</li>
        </ul>
    </div>
</div>
@endsection
