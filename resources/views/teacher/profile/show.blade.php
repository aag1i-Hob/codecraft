@extends('layouts.teacher')
@section('title','Профайл')
@section('page-title','👤 Профайл')

@section('content')

{{-- ── Нийтлэг профайл header (сурагчийнхтай адилхан) ── --}}
@include('teacher.partials.profile-header')

{{-- ── Tab + агуулга ── --}}
<div style="display:flex;flex-direction:column;gap:14px;">

    {{-- Tabs --}}
    <div class="card" style="padding:8px;display:flex;gap:4px;">
        @php
            $tabs = [
                ['show',        '📋 Тойм',         'teacher.profile.show'],
                ['edit',        '✏️ Засах',        'teacher.profile.edit'],
                ['security',    '🔒 Аюулгүй',      'teacher.profile.security'],
                ['preferences', '⚙️ Тохиргоо',     'teacher.profile.preferences'],
            ];
        @endphp
        @foreach($tabs as [$slug, $label, $rt])
            @php $active = request()->routeIs($rt); @endphp
            <a href="{{ route($rt) }}"
               style="flex:1;padding:10px;text-align:center;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;
                      {{ $active ? 'background:rgba(16,185,129,.12);color:#10b981;' : 'color:var(--text-3);' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

        {{-- Profile info display --}}
        <div class="card" style="padding:24px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:16px;">📋 Хувийн мэдээлэл</div>

            <div style="display:grid;grid-template-columns:140px 1fr;gap:12px 16px;font-size:13px;">
                <div style="color:var(--text-3);">Нэр:</div>
                <div style="color:var(--text);font-weight:600;">{{ $user->name }}</div>

                <div style="color:var(--text-3);">Имэйл:</div>
                <div style="color:var(--text);">{{ $user->email }}</div>

                <div style="color:var(--text-3);">Утас:</div>
                <div style="color:var(--text);">{{ $user->phone ?? '—' }}</div>

                <div style="color:var(--text-3);">Сургууль:</div>
                <div style="color:var(--text);">{{ $user->school ?? '—' }}</div>

                <div style="color:var(--text-3);">Туршлага:</div>
                <div style="color:var(--text);">{{ $user->years_experience ? $user->years_experience . ' жил' : '—' }}</div>

                <div style="color:var(--text-3);">Хичээлүүд:</div>
                <div style="color:var(--text);">
                    @if(is_array($user->subject_expertise) && count($user->subject_expertise))
                        @foreach($user->subject_expertise as $s)
                            <span style="display:inline-block;padding:2px 8px;border-radius:99px;background:rgba(16,185,129,.08);color:#34d399;font-size:11px;font-weight:700;margin-right:4px;">{{ $s }}</span>
                        @endforeach
                    @else
                        —
                    @endif
                </div>

                @if($user->bio)
                    <div style="color:var(--text-3);">Намтар:</div>
                    <div style="color:var(--text);line-height:1.6;">{{ $user->bio }}</div>
                @endif

                @if($user->linkedin_url)
                    <div style="color:var(--text-3);">LinkedIn:</div>
                    <div><a href="{{ $user->linkedin_url }}" target="_blank" style="color:#60a5fa;font-size:12px;">{{ $user->linkedin_url }}</a></div>
                @endif

                @if($user->website_url)
                    <div style="color:var(--text-3);">Вэб:</div>
                    <div><a href="{{ $user->website_url }}" target="_blank" style="color:#60a5fa;font-size:12px;">{{ $user->website_url }}</a></div>
                @endif
            </div>

            <div style="margin-top:20px;padding-top:18px;border-top:1px solid var(--border);display:flex;gap:10px;">
                <a href="{{ route('teacher.profile.edit') }}" class="ey-btn ey-btn-primary">✏️ Засах</a>
                <a href="{{ route('teacher.profile.security') }}" class="ey-btn ey-btn-ghost">🔒 Аюулгүй байдал</a>
            </div>
        </div>

    </div>

    @if(!$user->isPremium())
        <a href="{{ route('teacher.premium') }}" class="card" style="display:block;padding:18px;margin-top:4px;text-decoration:none;background:linear-gradient(135deg,rgba(251,191,36,.15),rgba(245,158,11,.05));border:1px solid rgba(251,191,36,.2);text-align:center;">
            <div style="font-size:24px;">💎</div>
            <div style="font-size:13px;font-weight:800;color:#fbbf24;margin-top:6px;">Premium авах</div>
            <div style="font-size:11px;color:var(--text-3);margin-top:4px;">AI асуулт үүсгэх, тайлан гэх мэт</div>
        </a>
    @endif

@endsection
