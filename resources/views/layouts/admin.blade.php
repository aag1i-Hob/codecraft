<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Админ') — EYESH Admin</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><text y='26' font-size='28'>⚙️</text></svg>">
    <link rel="stylesheet" href="{{ asset('css/eyesh.css') }}">
    <style>
        .ey-nav-item.active { background: rgba(239,68,68,.18); color: #fff; }
        .ey-nav-item.active::before { background: #ef4444; }
        .ey-nav-item.active .ey-nav-icon { color: #fca5a5; }
        .ey-sidebar-logo .logo-text span { color: #fca5a5; }

        .admin-badge {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 18px; height: 18px; padding: 0 5px;
            background: rgba(255,255,255,.08); border-radius: 99px;
            font-size: 10px; font-weight: 700; color: rgba(255,255,255,.4);
            margin-left: auto;
        }
        .admin-badge.urgent { background: rgba(239,68,68,.25); color: #fca5a5; animation: pulse 2s infinite; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.6} }
        @keyframes slide-up { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
        .animate-slide-up { animation: slide-up 0.3s ease-out; }

        /* Impersonation banner */
        .imp-banner {
            background: linear-gradient(90deg, rgba(245,158,11,.18), rgba(239,68,68,.18));
            border-bottom: 1px solid rgba(245,158,11,.4);
            padding: 10px 18px;
            display: flex; align-items: center; gap: 12px;
            font-size: 13px; color: #fde68a; font-weight: 600;
        }
        .imp-banner a {
            color: #fff; background: rgba(0,0,0,.25); padding: 5px 12px;
            border-radius: 6px; text-decoration: none; font-weight: 700;
            font-size: 12px; margin-left: auto;
        }
    </style>
    @stack('styles')
</head>
<body>
<script>if(localStorage.getItem('ey-dark-mode')==='1')document.body.classList.add('dark-mode');</script>

<div class="ey-flash-container">
    @if(session('success'))
        <div class="ey-flash ey-flash-success">✅ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="ey-flash ey-flash-error">❌ {{ session('error') }}</div>
    @endif
    @foreach($errors->all() as $error)
        <div class="ey-flash ey-flash-error">❌ {{ $error }}</div>
    @endforeach
</div>

<div id="ey-overlay"></div>

{{-- ─── Cached badge counts (sidebar-д) ─── --}}
@php
    $sidebarBadges = app(\App\Services\Admin\AdminStatsService::class)->sidebarBadges();
@endphp

<div class="ey-layout">

    {{-- ADMIN SIDEBAR --}}
    <aside class="ey-sidebar">
        <div class="ey-sidebar-logo">
            <div class="logo-text">EYESH<span>.ADM</span></div>
            <div class="logo-sub">Удирдлагын панел</div>
        </div>

        <nav class="ey-sidebar-nav">

            {{-- ▸ ҮНДСЭН --}}
            <div class="ey-nav-label">Үндсэн</div>
            <a href="{{ route('admin.dashboard') }}" class="ey-nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <span class="ey-nav-icon">🏠</span> Хянах самбар
            </a>
            <a href="{{ route('admin.system.monitor') }}" class="ey-nav-item {{ request()->routeIs('admin.system.monitor*') ? 'active' : '' }}">
                <span class="ey-nav-icon">📡</span> Real-time монитор
            </a>

            {{-- ▸ АГУУЛГА --}}
            <div class="ey-nav-label" style="margin-top:4px;">Агуулга</div>
            <a href="{{ route('admin.questions.index') }}" class="ey-nav-item {{ request()->routeIs('admin.questions.index') ? 'active' : '' }}">
                <span class="ey-nav-icon">❓</span> Асуултын сан
                <span class="admin-badge">{{ $sidebarBadges['questions'] }}</span>
            </a>
            <a href="{{ route('admin.questions.review') }}" class="ey-nav-item {{ request()->routeIs('admin.questions.review*') ? 'active' : '' }}">
                <span class="ey-nav-icon">🔍</span> Асуулт review
                @if($sidebarBadges['pending_review'] > 0)
                    <span class="admin-badge urgent">{{ $sidebarBadges['pending_review'] }}</span>
                @endif
            </a>
            <a href="{{ route('admin.exams.index') }}" class="ey-nav-item {{ request()->routeIs('admin.exams.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">📋</span> Шалгалтууд
                <span class="admin-badge">{{ $sidebarBadges['exams'] }}</span>
            </a>
            <a href="{{ route('admin.lessons.index') }}" class="ey-nav-item {{ request()->routeIs('admin.lessons.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">📚</span> Хичээлүүд
            </a>
            <a href="{{ route('admin.subjects.index') }}" class="ey-nav-item {{ request()->routeIs('admin.subjects.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">🗂️</span> Хичээлийн сэдвүүд
            </a>

            {{-- ▸ ХЭРЭГЛЭГЧ --}}
            <div class="ey-nav-label" style="margin-top:4px;">Хэрэглэгч</div>
            <a href="{{ route('admin.users.index') }}" class="ey-nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">👥</span> Хэрэглэгчид
                <span class="admin-badge">{{ $sidebarBadges['students'] }}</span>
            </a>
            <a href="{{ route('admin.subscriptions.index') }}" class="ey-nav-item {{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">💳</span> Захиалгууд
                @if($sidebarBadges['pending_subs'] > 0)
                    <span class="admin-badge urgent">{{ $sidebarBadges['pending_subs'] }}</span>
                @endif
            </a>
            <a href="{{ route('admin.notifications.index') }}" class="ey-nav-item {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">📢</span> Мэдэгдэл
            </a>

            {{-- ▸ ТАЙЛАН --}}
            <div class="ey-nav-label" style="margin-top:4px;">Тайлан</div>
            <a href="{{ route('admin.reports.analytics') }}" class="ey-nav-item {{ request()->routeIs('admin.reports.analytics') ? 'active' : '' }}">
                <span class="ey-nav-icon">📊</span> Аналитик
            </a>
            <a href="{{ route('admin.reports.financial') }}" class="ey-nav-item {{ request()->routeIs('admin.reports.financial') ? 'active' : '' }}">
                <span class="ey-nav-icon">💰</span> Санхүү
            </a>

            {{-- ▸ СИСТЕМ --}}
            <div class="ey-nav-label" style="margin-top:4px;">Систем</div>
            <a href="{{ route('admin.system.activity-log') }}" class="ey-nav-item {{ request()->routeIs('admin.system.activity-log*') ? 'active' : '' }}">
                <span class="ey-nav-icon">📜</span> Үйл ажиллагааны лог
            </a>
            <a href="{{ route('admin.system.settings') }}" class="ey-nav-item {{ request()->routeIs('admin.system.settings') ? 'active' : '' }}">
                <span class="ey-nav-icon">⚙️</span> Тохиргоо
            </a>
            <a href="{{ route('admin.system.guide') }}" class="ey-nav-item {{ request()->routeIs('admin.system.guide') ? 'active' : '' }}">
                <span class="ey-nav-icon">📖</span> Гарын авлага
            </a>
            <a href="{{ route('dashboard.preview') }}" class="ey-nav-item" style="opacity:.55;">
                <span class="ey-nav-icon">👁️</span> Хэрэглэгчийн view
            </a>
        </nav>

        <div class="ey-sidebar-user">
            <img src="{{ auth()->user()->avatar_url }}" style="width:34px;height:34px;border-radius:50%;border:2px solid rgba(239,68,68,.45);flex-shrink:0;" alt="">
            <div style="flex:1;min-width:0;">
                <div class="ey-user-name ey-truncate">{{ auth()->user()->name }}</div>
                <div class="ey-user-level">
                    @if(auth()->user()->is_super_admin ?? false)
                        🛡️ Super Admin
                    @else
                        👑 Администратор
                    @endif
                </div>
            </div>
        </div>

        <div style="padding:6px 10px 12px;">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="ey-nav-item" style="width:100%;background:none;border:none;cursor:pointer;text-align:left;color:rgba(239,68,68,.65);">
                    <span class="ey-nav-icon">🚪</span> Гарах
                </button>
            </form>
        </div>
    </aside>

    {{-- MAIN --}}
    <div class="ey-main">

        {{-- Impersonation banner --}}
        @if(session('impersonator_id'))
            <div class="imp-banner">
                ⚠️ Та <strong>{{ auth()->user()->name }}</strong> хэрэглэгчээр нэвтрэн ажиллаж байна.
                <a href="{{ route('admin.users.leave-impersonation') }}">← Админ руу буцах</a>
            </div>
        @endif

        <header class="ey-topbar">
            <button id="ey-menu-btn">☰</button>
            <div class="ey-topbar-title">@yield('page-title', 'Админ панел')</div>
            <div class="ey-topbar-actions">
                <span style="font-size:12px;color:var(--text-3);">{{ now()->format('Y.m.d H:i') }}</span>
            </div>
        </header>

        <main class="ey-content animate-slide-up">
            @hasSection('page-subtitle')
                <div style="font-size:13px;color:var(--text-3);margin-bottom:14px;">@yield('page-subtitle')</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('js/eyesh.js') }}"></script>
@stack('scripts')
</body>
</html>
