@extends('layouts.app')
@section('title','Тохиргоо')
@section('page-title','⚙️ Тохиргоо')

@section('content')
@include('student.partials.profile-header')
@include('student.partials.profile-tabs', ['active' => 'preferences'])

<div style="max-width:720px;">
    <form method="POST" action="{{ route('profile.preferences.update') }}">
        @csrf @method('PATCH')

        {{-- ═══ NOTIFICATIONS ═══ --}}
        <div class="card" style="padding:24px;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:6px;">🔔 Мэдэгдлийн тохиргоо</div>
            <div style="font-size:12px;color:var(--text-3);margin-bottom:18px;">
                Аль мэдэгдлүүдийг имэйлээр хүлээж авах, аль нь зөвхөн систем дотор харагдахыг сонгоно.
            </div>

            @php
                $options = [
                    ['in_app',              '🔔 Систем доторх мэдэгдэл', 'Сайт дээр гарч ирэх бүх мэдэгдлүүд'],
                    ['email',               '📧 Имэйл мэдэгдэл',          'Бусад имэйл тохиргооны гол шилжүүлэгч'],
                    ['email_invitations',   '✉️ Ангид урих имэйл',         'Багшаас урилга ирэх үед'],
                    ['email_reminders',     '⏰ Шалгалтын сануулга',       'Deadline ойртсон үед санамж'],
                    ['email_announcements', '📢 Багшийн зарлал',           'Анги дотор бичсэн зарлал'],
                    ['email_achievements',  '🏆 Амжилт, badge',            'Шинэ level, achievement олох үед'],
                ];
            @endphp

            <div style="display:flex;flex-direction:column;gap:2px;">
                @foreach($options as [$key, $label, $desc])
                    @php $checked = $prefs[$key] ?? true; @endphp
                    <label style="display:flex;align-items:center;gap:14px;padding:12px;border-radius:8px;cursor:pointer;
                                  transition:background .12s;"
                           onmouseover="this.style.background='rgba(99,102,241,.04)'"
                           onmouseout="this.style.background='transparent'">
                        <input type="checkbox" name="notification_preferences[{{ $key }}]" value="1" @checked($checked)
                               style="width:18px;height:18px;cursor:pointer;flex-shrink:0;">
                        <div style="flex:1;">
                            <div style="font-size:13px;font-weight:600;color:var(--text);">{{ $label }}</div>
                            <div style="font-size:11px;color:var(--text-3);margin-top:2px;">{{ $desc }}</div>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- ═══ SOUND ═══ --}}
        <div class="card" style="padding:20px 24px;margin-bottom:14px;">
            <label style="display:flex;align-items:center;gap:14px;cursor:pointer;">
                <input type="checkbox" name="sound_enabled" value="1" @checked($user->sound_enabled ?? true)
                       style="width:18px;height:18px;cursor:pointer;flex-shrink:0;">
                <div>
                    <div style="font-size:13px;font-weight:700;color:var(--text);">🔊 Дуу идэвхтэй</div>
                    <div style="font-size:11px;color:var(--text-3);margin-top:2px;">Шалгалт явцад achievement, timer warnings дуу</div>
                </div>
            </label>
        </div>

        {{-- ═══ THEME ═══ --}}
        <div class="card" style="padding:24px;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">🎨 Харагдах байдал</div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                @foreach([
                    ['dark',  '🌙 Бараан горим'],
                    ['light', '☀️ Цайвар горим'],
                ] as [$val, $label])
                    @php $isSel = ($user->theme_preference ?? 'dark') === $val; @endphp
                    <label style="display:flex;align-items:center;gap:12px;padding:14px;border-radius:10px;cursor:pointer;
                                  border:2px solid {{ $isSel ? '#6366f1' : 'var(--border)' }};
                                  background:{{ $isSel ? 'rgba(99,102,241,.06)' : 'var(--surface-2)' }};">
                        <input type="radio" name="theme_preference" value="{{ $val }}" @checked($isSel) style="cursor:pointer;">
                        <span style="font-size:13px;font-weight:600;color:var(--text);">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- ═══ LANGUAGE ═══ --}}
        <div class="card" style="padding:24px;margin-bottom:14px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">🌐 Хэл</div>

            <select name="locale" class="ey-select" style="max-width:240px;">
                <option value="mn" @selected(($user->locale ?? 'mn') === 'mn')>🇲🇳 Монгол</option>
                <option value="en" @selected(($user->locale ?? 'mn') === 'en')>🇬🇧 English</option>
            </select>
            <div style="font-size:11px;color:var(--text-3);margin-top:8px;">Системийн интерфэйсийн хэлийг сонгоно.</div>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="ey-btn ey-btn-primary">✓ Тохиргоо хадгалах</button>
            <a href="{{ route('profile.show') }}" class="ey-btn ey-btn-ghost">Болих</a>
        </div>
    </form>
</div>
@endsection
