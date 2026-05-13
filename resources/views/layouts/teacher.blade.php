<!DOCTYPE html>
<html lang="{{ auth()->user()->locale ?? 'mn' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Багш') — EYESH Багш</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><text y='26' font-size='26'>👨‍🏫</text></svg>">
    <script>
        // Зорьсон theme-ийг хэрэглэх (профайлд тохируулсан theme нь priority-той)
        const userTheme = "{{ auth()->user()->theme_preference ?? '' }}";
        if (userTheme === 'dark' || (!userTheme && localStorage.getItem('ey-dark-mode') === '1')) {
            document.body?.classList.add('dark-mode');
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/eyesh.css') }}">
    <style>
        /* Teacher accent — green */
        .ey-sidebar { --teacher-accent: #10b981; }
        .ey-sidebar-logo .logo-text span { color: #6ee7b7; }
        .ey-nav-item.active { background: rgba(16,185,129,.16); color: #fff; }
        .ey-nav-item.active::before { background: #10b981; }
        .ey-nav-item.active .ey-nav-icon { color: #6ee7b7; }

        .teacher-badge {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 18px; height: 18px; padding: 0 5px;
            background: rgba(255,255,255,.08); border-radius: 99px;
            font-size: 10px; font-weight: 700; color: rgba(255,255,255,.4);
            margin-left: auto;
        }
        .teacher-badge.urgent {
            background: rgba(245,158,11,.25);
            color: #fcd34d;
            animation: pulse 2s infinite;
        }
        .premium-lock { font-size: 10px; margin-left: auto; color: rgba(251,191,36,.6); }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.6} }
        @keyframes slide-up { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
        .animate-slide-up { animation: slide-up .3s ease-out; }
    </style>
    @stack('styles')
</head>
<body>

<div class="ey-flash-container">
    @if(session('success'))
        <div class="ey-flash ey-flash-success">✅ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="ey-flash ey-flash-error">❌ {{ session('error') }}</div>
    @endif
    @if(session('info'))
        <div class="ey-flash" style="background:rgba(99,102,241,.1);border:1px solid rgba(99,102,241,.3);color:#a5b4fc;">ℹ️ {{ session('info') }}</div>
    @endif
    @foreach($errors->all() as $error)
        <div class="ey-flash ey-flash-error">❌ {{ $error }}</div>
    @endforeach
</div>

<div id="ey-overlay"></div>

{{-- ─── Cached badge counts (sidebar-д) ─── --}}
@php
    $teacherBadges = app(\App\Services\Teacher\TeacherStatsService::class)->sidebarBadges();
    $isPremium     = auth()->user()->isPremium();
@endphp

<div class="ey-layout">

    {{-- ── TEACHER SIDEBAR ── --}}
    <aside class="ey-sidebar">
        <div class="ey-sidebar-logo">
            <div class="logo-text">EYESH<span>.TCH</span></div>
            <div class="logo-sub">Багшийн самбар</div>
        </div>

        <nav class="ey-sidebar-nav">

            {{-- ▸ ҮНДСЭН --}}
            <div class="ey-nav-label">Үндсэн</div>
            <a href="{{ route('teacher.dashboard') }}" class="ey-nav-item {{ request()->routeIs('teacher.dashboard') ? 'active' : '' }}">
                <span class="ey-nav-icon">🏠</span> Хянах самбар
            </a>

            {{-- ▸ АНГИ --}}
            <div class="ey-nav-label" style="margin-top:4px;">Анги удирдлага</div>
            <a href="{{ route('teacher.classrooms.index') }}" class="ey-nav-item {{ request()->routeIs('teacher.classrooms.*') && !request()->routeIs('teacher.classrooms.attendance.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">🏫</span> Ангиуд
                <span class="teacher-badge">{{ $teacherBadges['classrooms'] }}</span>
            </a>
            <a href="{{ route('teacher.students.index') }}" class="ey-nav-item {{ request()->routeIs('teacher.students.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">👨‍🎓</span> Сурагчид
                <span class="teacher-badge">{{ $teacherBadges['students'] }}</span>
            </a>
            <a href="{{ route('teacher.announcements.index') }}" class="ey-nav-item {{ request()->routeIs('teacher.announcements.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">📢</span> Зарлал
            </a>
            @if($teacherBadges['pending_invites'] > 0)
                <a href="{{ route('teacher.classrooms.index') }}" class="ey-nav-item" style="padding-left:32px;">
                    <span class="ey-nav-icon" style="font-size:13px;">⏳</span> Урилга
                    <span class="teacher-badge urgent">{{ $teacherBadges['pending_invites'] }}</span>
                </a>
            @endif

            {{-- ▸ АГУУЛГА --}}
            <div class="ey-nav-label" style="margin-top:4px;">Агуулга</div>
            <a href="{{ route('teacher.questions.index') }}" class="ey-nav-item {{ request()->routeIs('teacher.questions.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">❓</span> Асуултын сан
                <span class="teacher-badge">{{ $teacherBadges['questions'] }}</span>
            </a>
            <a href="{{ route('teacher.exams.index') }}" class="ey-nav-item {{ request()->routeIs('teacher.exams.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">📋</span> Шалгалт
            </a>

            {{-- ▸ ТАЙЛАН --}}
            <div class="ey-nav-label" style="margin-top:4px;">Тайлан</div>
            <a href="{{ route('teacher.analytics.subjects') }}" class="ey-nav-item {{ request()->routeIs('teacher.analytics.subjects') ? 'active' : '' }}">
                <span class="ey-nav-icon">📊</span> Хичээлийн аналитик
            </a>
            <a href="{{ route('teacher.analytics.learning') }}" class="ey-nav-item {{ request()->routeIs('teacher.analytics.learning') ? 'active' : '' }}">
                <span class="ey-nav-icon">📈</span> Суралцах хэв маяг
            </a>

            {{-- ▸ AI (PREMIUM) --}}
            <div class="ey-nav-label" style="margin-top:4px;">AI туслах <span style="color:#fbbf24;">💎</span></div>
            <a href="{{ $isPremium ? route('teacher.ai.question-generator') : route('teacher.premium') }}"
               class="ey-nav-item {{ request()->routeIs('teacher.ai.question-generator') ? 'active' : '' }}">
                <span class="ey-nav-icon">🤖</span> Асуулт үүсгэгч
                @if(!$isPremium)<span class="premium-lock">🔒</span>@endif
            </a>
            <a href="{{ $isPremium ? route('teacher.ai.report') : route('teacher.premium') }}"
               class="ey-nav-item {{ request()->routeIs('teacher.ai.report') ? 'active' : '' }}">
                <span class="ey-nav-icon">📝</span> AI тайлан
                @if(!$isPremium)<span class="premium-lock">🔒</span>@endif
            </a>

            {{-- ▸ ТОХИРГОО --}}
            <div class="ey-nav-label" style="margin-top:4px;">Тохиргоо</div>
            <a href="{{ route('dashboard') }}" class="ey-nav-item" style="opacity:.55;">
                <span class="ey-nav-icon">👁️</span> Хэрэглэгчийн харагдац
            </a>
        </nav>
    </aside>

    {{-- ── MAIN ── --}}
    <div class="ey-main">
        <header class="ey-topbar">
            <button id="ey-menu-btn">☰</button>
            <div class="ey-topbar-title">@yield('page-title', 'Багшийн самбар')</div>
            <div class="ey-topbar-actions" style="display:flex;align-items:center;gap:10px;">
                @if($teacherBadges['unread_notif'] > 0)
                    <span style="font-size:12px;padding:3px 10px;border-radius:99px;background:rgba(245,158,11,.1);color:#fbbf24;font-weight:700;">
                        🔔 {{ $teacherBadges['unread_notif'] }}
                    </span>
                @endif
                <span style="font-size:12px;color:var(--text-3);">{{ now()->format('Y.m.d H:i') }}</span>

                {{-- ── Avatar dropdown ── --}}
                <div style="position:relative;" id="teacher-user-menu">
                    <button onclick="document.getElementById('teacher-user-dropdown').classList.toggle('open')"
                            style="display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.05);
                                   border:1px solid var(--border);border-radius:10px;padding:5px 10px 5px 6px;
                                   cursor:pointer;transition:all .2s;"
                            onmouseover="this.style.background='rgba(16,185,129,.08)'"
                            onmouseout="this.style.background='rgba(255,255,255,.05)'">
                        <img src="{{ auth()->user()->avatar_url }}"
                             style="width:28px;height:28px;border-radius:50%;border:2px solid rgba(16,185,129,.4);object-fit:cover;" alt="">
                        <span style="font-size:13px;font-weight:600;color:var(--text);max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            {{ auth()->user()->name }}
                        </span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color:var(--text-3);flex-shrink:0;">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>

                    {{-- Dropdown --}}
                    <div id="teacher-user-dropdown"
                         style="display:none;position:absolute;top:calc(100% + 8px);right:0;
                                background:var(--surface);border:1px solid var(--border);border-radius:12px;
                                min-width:200px;box-shadow:0 8px 32px rgba(0,0,0,.3);z-index:999;overflow:hidden;">

                        {{-- User info --}}
                        <div style="padding:14px 16px;border-bottom:1px solid var(--border);background:rgba(16,185,129,.04);">
                            <div style="font-size:13px;font-weight:700;color:var(--text);">{{ auth()->user()->name }}</div>
                            <div style="font-size:11px;color:var(--text-3);margin-top:2px;">{{ auth()->user()->email }}</div>
                            <div style="font-size:11px;color:#10b981;margin-top:4px;font-weight:600;">
                                {{ $isPremium ? '💎 Premium Багш' : '👨‍🏫 Багш' }}
                            </div>
                        </div>

                        {{-- Profile link --}}
                        <a href="{{ route('teacher.profile.show') }}"
                           style="display:flex;align-items:center;gap:10px;padding:11px 16px;
                                  text-decoration:none;color:var(--text-2);font-size:13px;
                                  transition:background .15s;"
                           onmouseover="this.style.background='rgba(255,255,255,.04)'"
                           onmouseout="this.style.background='transparent'">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                            </svg>
                            Профайл
                        </a>

                        {{-- Preferences --}}
                        <a href="{{ route('teacher.profile.preferences') }}"
                           style="display:flex;align-items:center;gap:10px;padding:11px 16px;
                                  text-decoration:none;color:var(--text-2);font-size:13px;
                                  transition:background .15s;"
                           onmouseover="this.style.background='rgba(255,255,255,.04)'"
                           onmouseout="this.style.background='transparent'">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="3"/><path d="M19.07 4.93A10 10 0 1 0 4.93 19.07 10 10 0 0 0 19.07 4.93z"/>
                            </svg>
                            Тохиргоо
                        </a>

                        <div style="height:1px;background:var(--border);margin:4px 0;"></div>

                        {{-- Logout --}}
                        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                            @csrf
                            <button type="submit"
                                    style="display:flex;align-items:center;gap:10px;width:100%;
                                           padding:11px 16px;background:transparent;border:none;
                                           cursor:pointer;color:#f87171;font-size:13px;text-align:left;
                                           transition:background .15s;"
                                    onmouseover="this.style.background='rgba(248,113,113,.06)'"
                                    onmouseout="this.style.background='transparent'">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                    <polyline points="16 17 21 12 16 7"/>
                                    <line x1="21" y1="12" x2="9" y2="12"/>
                                </svg>
                                Гарах
                            </button>
                        </form>
                    </div>
                </div>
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
<script>
// Avatar dropdown — гадна дарахад хаах
document.addEventListener('click', function(e) {
    const menu = document.getElementById('teacher-user-menu');
    const dropdown = document.getElementById('teacher-user-dropdown');
    if (!menu || !dropdown) return;
    if (!menu.contains(e.target)) {
        dropdown.style.display = 'none';
        dropdown.classList.remove('open');
    }
});
// .open классыг display:block болгох
const _dd = document.getElementById('teacher-user-dropdown');
if (_dd) {
    new MutationObserver(() => {
        _dd.style.display = _dd.classList.contains('open') ? 'block' : 'none';
    }).observe(_dd, { attributes: true, attributeFilter: ['class'] });
}
</script>
@stack('scripts')
</body>
</html>
