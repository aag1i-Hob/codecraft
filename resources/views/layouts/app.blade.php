<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ЭЕШ.AI') — ЭЕШ Бэлтгэх Систем</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><text y='26' font-size='28'>🎯</text></svg>">
    <link rel="stylesheet" href="{{ asset('css/eyesh.css') }}">
    @stack('styles')
</head>
<body>
<script>
// Хэрэглэгчийн profile.theme_preference нь нэвтэрсэн үед DB-аас ирнэ; өөрөөр бол localStorage
@auth
    const userTheme = "{{ auth()->user()->theme_preference ?? '' }}";
    if (userTheme === 'dark' || (!userTheme && localStorage.getItem('ey-dark-mode') === '1')) {
        document.body.classList.add('dark-mode');
    }
@else
    if (localStorage.getItem('ey-dark-mode') === '1') document.body.classList.add('dark-mode');
@endauth
</script>

<div class="ey-flash-container" id="ey-flash-container">
    @if(session('success'))
    <div class="ey-flash ey-flash-success ey-flash-animated">
        <span style="font-size:18px;">✅</span>
        <div style="flex:1;"><div style="font-weight:700;font-size:13px;">Амжилттай</div><div style="font-size:12px;opacity:.85;margin-top:1px;">{{ session('success') }}</div></div>
        <button onclick="this.closest('.ey-flash').remove()" style="background:none;border:none;cursor:pointer;color:inherit;font-size:16px;opacity:.5;padding:0;">✕</button>
    </div>
    @endif
    @if(session('error'))
    <div class="ey-flash ey-flash-error ey-flash-animated">
        <span style="font-size:18px;">❌</span>
        <div style="flex:1;"><div style="font-weight:700;font-size:13px;">Алдаа</div><div style="font-size:12px;opacity:.85;margin-top:1px;">{{ session('error') }}</div></div>
        <button onclick="this.closest('.ey-flash').remove()" style="background:none;border:none;cursor:pointer;color:inherit;font-size:16px;opacity:.5;padding:0;">✕</button>
    </div>
    @endif
    @if(session('info'))
    <div class="ey-flash ey-flash-info ey-flash-animated">
        <span style="font-size:18px;">ℹ️</span>
        <div style="flex:1;"><div style="font-weight:700;font-size:13px;">Мэдэгдэл</div><div style="font-size:12px;opacity:.85;margin-top:1px;">{{ session('info') }}</div></div>
        <button onclick="this.closest('.ey-flash').remove()" style="background:none;border:none;cursor:pointer;color:inherit;font-size:16px;opacity:.5;padding:0;">✕</button>
    </div>
    @endif
    @if(session('warning'))
    <div class="ey-flash ey-flash-warning ey-flash-animated">
        <span style="font-size:18px;">⚠️</span>
        <div style="flex:1;"><div style="font-weight:700;font-size:13px;">Анхааруулга</div><div style="font-size:12px;opacity:.85;margin-top:1px;">{{ session('warning') }}</div></div>
        <button onclick="this.closest('.ey-flash').remove()" style="background:none;border:none;cursor:pointer;color:inherit;font-size:16px;opacity:.5;padding:0;">✕</button>
    </div>
    @endif
    @foreach($errors->all() as $error)
    <div class="ey-flash ey-flash-error ey-flash-animated">
        <span style="font-size:18px;">⚠️</span>
        <div style="flex:1;font-size:12px;">{{ $error }}</div>
        <button onclick="this.closest('.ey-flash').remove()" style="background:none;border:none;cursor:pointer;color:inherit;font-size:16px;opacity:.5;padding:0;">✕</button>
    </div>
    @endforeach
</div>
<style>
.ey-flash-container{position:fixed;top:20px;right:20px;z-index:10000;display:flex;flex-direction:column;gap:10px;max-width:380px;}
.ey-flash{display:flex;align-items:center;gap:12px;padding:14px 16px;border-radius:14px;box-shadow:0 8px 32px rgba(0,0,0,.25);backdrop-filter:blur(12px);border:1px solid;min-width:280px;}
.ey-flash-success{background:rgba(16,185,129,.15);border-color:rgba(16,185,129,.3);color:#6ee7b7;}
.ey-flash-error{background:rgba(239,68,68,.15);border-color:rgba(239,68,68,.3);color:#fca5a5;}
.ey-flash-info{background:rgba(99,102,241,.15);border-color:rgba(99,102,241,.3);color:#a5b4fc;}
.ey-flash-warning{background:rgba(245,158,11,.15);border-color:rgba(245,158,11,.3);color:#fcd34d;}
@keyframes flash-in{from{opacity:0;transform:translateX(24px)}to{opacity:1;transform:translateX(0)}}
.ey-flash-animated{animation:flash-in .3s ease-out forwards;}
</style>

<div id="ey-overlay"></div>

<div class="ey-layout">
    {{-- ── SIDEBAR ── --}}
    <aside class="ey-sidebar">
        <div class="ey-sidebar-logo">
            <div class="logo-text">ЭЕШ<span>.AI</span></div>
            <div class="logo-sub">Шалгалтад бэлдэх систем</div>
        </div>

        <nav class="ey-sidebar-nav">
            <div class="ey-nav-label">Үндсэн</div>

            <a href="{{ route('dashboard') }}" class="ey-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="ey-nav-icon">⊞</span> Нүүр хуудас
            </a>
            <a href="{{ route('exams.index') }}" class="ey-nav-item {{ request()->routeIs('exams.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">📝</span> Тестүүд
            </a>
            <a href="{{ route('mock.index') }}" class="ey-nav-item {{ request()->routeIs('mock.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">🎯</span> Шалгалт
                @if(!auth()->user()->isPremium() && !auth()->user()->isTeacher())
                    <span class="ey-nav-badge gold">PRO</span>
                @endif
            </a>
            <a href="{{ route('lessons.index') }}" class="ey-nav-item {{ request()->routeIs('lessons.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">📚</span> Хичээлүүд
            </a>

            <div class="ey-nav-label" style="margin-top:4px;">AI Боломжууд</div>

            <a href="{{ route('ai.chat') }}" class="ey-nav-item {{ request()->routeIs('ai.chat') ? 'active' : '' }}">
                <span class="ey-nav-icon">🤖</span> AI Туслагч
                <span class="ey-nav-badge">Шинэ</span>
            </a>
            <a href="{{ route('ai.question-generator') }}" class="ey-nav-item {{ request()->routeIs('ai.question-generator') ? 'active' : '' }}">
                <span class="ey-nav-icon">✨</span> Асуулт үүсгэх
            </a>
            <a href="{{ route('ai.image-solver') }}" class="ey-nav-item {{ request()->routeIs('ai.image-solver') ? 'active' : '' }}">
                <span class="ey-nav-icon">📸</span> Зургаас шийдэх
            </a>

            <div class="ey-nav-label" style="margin-top:4px;">Нийгэмлэг</div>

            <a href="{{ route('student.classrooms') }}" class="ey-nav-item {{ request()->routeIs('student.classrooms') ? 'active' : '' }}">
                <span class="ey-nav-icon">🏫</span> Миний анги
            </a>
            <a href="{{ route('leaderboard') }}" class="ey-nav-item {{ request()->routeIs('leaderboard.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">🏆</span> Рейтинг
            </a>
            <a href="{{ route('achievements.index') }}" class="ey-nav-item {{ request()->routeIs('achievements.*') ? 'active' : '' }}">
                <span class="ey-nav-icon">🎖️</span> Achievement
                @php
                    $earnedBadgeCount = 0;
                    try {
                        $earnedBadgeCount = \Illuminate\Support\Facades\DB::table('user_badges')
                            ->where('user_id', auth()->id())->count();
                    } catch (\Exception $e) {}
                @endphp
                @if($earnedBadgeCount > 0)
                <span style="margin-left:auto;background:rgba(245,158,11,.2);color:#fcd34d;font-size:9px;font-weight:700;padding:1px 7px;border-radius:999px;border:1px solid rgba(245,158,11,.3);">{{ $earnedBadgeCount }}</span>
                @endif
            </a>

            @if(!auth()->user()->isPremium() && !auth()->user()->isTeacher())
            <div class="ey-sidebar-upsell">
                <div class="ey-sidebar-upsell-title">⭐ Premium</div>
                <div class="ey-sidebar-upsell-desc">Хязгааргүй шалгалт, AI боломж бүгд нэг дор</div>
                <a href="{{ route('premium.index') }}" class="ey-sidebar-upsell-btn">Premium авах ↗</a>
            </div>
            @endif

            {{-- Teacher-specific links --}}
            @if(auth()->user()->isTeacher())
            <div class="ey-nav-label" style="margin-top:4px;">Багшийн хэрэгсэл</div>
            <a href="{{ route('teacher.questions.create') }}" class="ey-nav-item {{ request()->routeIs('teacher.questions.create') ? 'active' : '' }}">
                <span class="ey-nav-icon">✏️</span> Асуулт нэмэх
            </a>
            <a href="{{ route('teacher.questions.import') }}" class="ey-nav-item {{ request()->routeIs('teacher.questions.import') ? 'active' : '' }}">
                <span class="ey-nav-icon">📥</span> CSV импортлох
            </a>
            @endif
        </nav>

        {{-- Premium хугацааны мэдээлэл --}}
        @if(auth()->user()->isPremium())
        @php
            $subExpiry = auth()->user()->premiumExpiresAt();
            $daysLeft  = $subExpiry ? (int) now()->diffInDays($subExpiry, false) : null;
        @endphp
        <div style="margin: 0 12px 10px; padding: 10px 12px;
                    background: linear-gradient(135deg, rgba(16,185,129,.15), rgba(6,78,59,.25));
                    border: 1px solid rgba(16,185,129,.25); border-radius: 10px;">
            <div style="display:flex; align-items:center; gap:6px; margin-bottom:4px;">
                <span style="font-size:13px;">💎</span>
                <span style="font-size:11px; font-weight:800; color:#6ee7b7;">Premium идэвхтэй</span>
            </div>
            @if($subExpiry)
                @if($daysLeft <= 7)
                <div style="font-size:10px; color:#fbbf24; font-weight:700;">
                    ⚠️ {{ $daysLeft }} өдөр үлдсэн
                </div>
                @else
                <div style="font-size:10px; color:rgba(255,255,255,.45);">
                    {{ \Carbon\Carbon::parse($subExpiry)->format('Y.m.d') }} хүртэл
                </div>
                @endif
                {{-- Progress bar --}}
                @php
                    $sub = auth()->user()->activeSubscription()->first();
                    $totalDays = $sub?->starts_at
                        ? (int) \Carbon\Carbon::parse($sub->starts_at)->diffInDays($subExpiry)
                        : null;
                    $pct = ($totalDays && $totalDays > 0) ? max(4, min(100, round($daysLeft / $totalDays * 100))) : null;
                @endphp
                @if($pct !== null)
                <div style="margin-top:6px; background:rgba(255,255,255,.1); border-radius:99px; height:4px; overflow:hidden;">
                    <div style="height:100%; border-radius:99px; width:{{ $pct }}%;
                                background: {{ $daysLeft <= 7 ? '#fbbf24' : '#10b981' }};
                                transition: width .3s;"></div>
                </div>
                @endif
            @else
                <div style="font-size:10px; color:rgba(255,255,255,.45);">Хязгааргүй хугацаатай</div>
            @endif
        </div>
        @endif

        <div class="ey-sidebar-user">
            <div class="ey-user-avatar">{{ substr(auth()->user()->name, 0, 2) }}</div>
            <div style="flex:1;min-width:0;">
                <div class="ey-user-name ey-truncate">{{ auth()->user()->name }}</div>
                <a href="{{ route('achievements.index') }}" style="text-decoration:none;">
                    <div class="ey-user-level" style="cursor:pointer;" onmouseover="this.style.color='#fcd34d'" onmouseout="this.style.color=''">
                        🎖️ Lv.{{ auth()->user()->level ?? 1 }} · {{ number_format(auth()->user()->xp_points ?? 0) }} XP
                    </div>
                </a>
            </div>
            <a href="{{ route('profile.show') }}" style="color:rgba(255,255,255,.25);font-size:13px;flex-shrink:0;">⚙</a>
        </div>
    </aside>

    {{-- ── MAIN ── --}}
    <div class="ey-main">
        <header class="ey-topbar">
            <button id="ey-menu-btn">☰</button>
            <div class="ey-topbar-title">@yield('page-title', 'Нүүр хуудас')</div>
            <div class="ey-topbar-actions">
                <div class="ey-chip ey-chip-xp">
                    <span>💎</span>
                    <span>{{ number_format(auth()->user()->xp_points ?? 0) }} XP</span>
                </div>
                @php $streak = session('streak', 0); @endphp
                @if($streak > 0)
                <div class="ey-chip ey-chip-streak">
                    <span>🔥</span>
                    <span>{{ $streak }}</span>
                </div>
                @endif
                {{-- Notification Bell — нэгдсэн x-inbox-bell component --}}
                <x-inbox-bell />
                <a href="{{ route('profile.show') }}" class="ey-topbar-avatar">{{ substr(auth()->user()->name, 0, 1) }}</a>
            </div>
        </header>

        <main class="ey-content">
            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('js/eyesh.js') }}"></script>
<script>
// Auto-dismiss flash messages
document.querySelectorAll('.ey-flash-animated').forEach(function(el) {
    setTimeout(function() {
        el.style.animation = 'flash-out .3s ease-in forwards';
        setTimeout(function() { el.remove(); }, 300);
    }, 5000);
});
</script>
{{-- Notification dropdown JS нь <x-inbox-bell /> component-д явдаг (@push('scripts')-аар нэмэгдэнэ) --}}
@stack('scripts')
@include('layouts.mascot')
</body>
</html>
