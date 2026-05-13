@extends('layouts.app')
@section('title', 'Achievement — Миний Badge')
@section('page-title', '🏆 Achievement')

@push('styles')
<style>
/* ── Achievement хуудасны CSS ────────────────────────────── */
.ach-hero {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 32px 28px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
}
.ach-hero::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--accent), #8b5cf6, #ec4899, #f59e0b);
}
.ach-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 24px;
}
@media (max-width: 700px) {
    .ach-stats { grid-template-columns: repeat(2, 1fr); }
}
.ach-stat-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 16px;
    text-align: center;
    transition: transform .2s, box-shadow .2s;
}
.ach-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,0,0,.12);
}
.ach-stat-val {
    font-size: 26px;
    font-weight: 800;
    letter-spacing: -.02em;
    line-height: 1;
    margin-bottom: 4px;
}
.ach-stat-label {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--text-3);
}
/* Progress ring */
.ach-ring-wrap {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}
.ach-ring-info h2 {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -.02em;
    color: var(--text);
    margin: 0 0 4px;
}
.ach-ring-info p {
    font-size: 13px;
    color: var(--text-3);
    margin: 0;
}
/* Category section */
.ach-section {
    margin-bottom: 24px;
}
.ach-section-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 14px;
}
.ach-section-title {
    font-size: 14px;
    font-weight: 700;
    color: var(--text);
    letter-spacing: -.01em;
}
.ach-section-pill {
    font-size: 10px;
    font-weight: 700;
    padding: 2px 9px;
    border-radius: 999px;
    background: var(--accent-light);
    color: var(--accent);
    letter-spacing: .03em;
}
.ach-section-line {
    flex: 1;
    height: 1px;
    background: var(--border);
}
/* Badge grid */
.ach-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(148px, 1fr));
    gap: 12px;
}
/* Badge card */
.ach-badge {
    background: var(--card);
    border: 1.5px solid var(--border);
    border-radius: 16px;
    padding: 18px 12px 14px;
    text-align: center;
    position: relative;
    transition: transform .2s, box-shadow .2s, border-color .2s;
    cursor: default;
}
.ach-badge.earned {
    cursor: pointer;
}
.ach-badge.earned:hover {
    transform: translateY(-3px);
}
.ach-badge.locked {
    opacity: .5;
}
.ach-badge-check {
    position: absolute;
    top: 8px; right: 8px;
    width: 18px; height: 18px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 9px;
    color: #fff;
    font-weight: 800;
}
.ach-badge-icon {
    font-size: 38px;
    line-height: 1;
    margin-bottom: 10px;
    display: block;
}
.ach-badge.locked .ach-badge-icon {
    filter: grayscale(1);
}
.ach-badge-name {
    font-size: 11px;
    font-weight: 700;
    color: var(--text);
    line-height: 1.35;
    margin-bottom: 4px;
}
.ach-badge-desc {
    font-size: 10px;
    color: var(--text-3);
    line-height: 1.45;
    margin-bottom: 8px;
}
/* Progress bar */
.ach-prog-wrap {
    background: var(--border-light);
    border-radius: 999px;
    height: 4px;
    overflow: hidden;
    margin: 6px 0 3px;
}
.ach-prog-fill {
    height: 100%;
    border-radius: 999px;
    transition: width .6s ease;
}
.ach-prog-pct {
    font-size: 9px;
    color: var(--text-muted);
}
/* Reward pill */
.ach-reward-pill {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    font-size: 9px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
    border: 1px solid rgba(245,158,11,.3);
    background: rgba(245,158,11,.08);
    color: #d97706;
    margin-top: 5px;
}
body.dark-mode .ach-reward-pill {
    color: #fcd34d;
    background: rgba(245,158,11,.12);
}
.ach-xp-pill {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    font-size: 9px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 999px;
    border: 1px solid rgba(99,102,241,.25);
    background: rgba(99,102,241,.08);
    color: var(--accent);
    margin-top: 3px;
}
.ach-date {
    font-size: 9px;
    color: var(--text-muted);
    margin-top: 5px;
}
/* Active rewards section */
.ach-rewards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
    margin-bottom: 24px;
}
.ach-reward-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 16px;
    position: relative;
    overflow: hidden;
}
.ach-reward-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0;
    width: 3px; height: 100%;
    background: var(--accent);
    border-radius: 3px 0 0 3px;
}
.ach-reward-type {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .07em;
    color: var(--accent);
    margin-bottom: 5px;
}
.ach-reward-msg {
    font-size: 13px;
    font-weight: 600;
    color: var(--text);
    margin-bottom: 8px;
    line-height: 1.4;
}
.ach-reward-code {
    font-family: 'Courier New', monospace;
    font-size: 12px;
    font-weight: 700;
    color: #d97706;
    background: rgba(245,158,11,.08);
    border: 1px dashed rgba(245,158,11,.3);
    padding: 5px 10px;
    border-radius: 8px;
    display: inline-block;
    letter-spacing: .05em;
}
body.dark-mode .ach-reward-code {
    color: #fcd34d;
}
.ach-reward-exp {
    font-size: 10px;
    color: var(--text-muted);
    margin-top: 6px;
}
/* Dark mode overrides */
body.dark-mode .ach-hero {
    background: var(--surface-2);
}
body.dark-mode .ach-stat-card,
body.dark-mode .ach-badge,
body.dark-mode .ach-reward-card {
    background: var(--surface-2);
    border-color: var(--border);
}
</style>
@endpush

@section('content')
@php
$pct = $stats['total'] > 0 ? round($stats['earned'] / $stats['total'] * 100) : 0;
$circumference = 2 * M_PI * 42;
$dashOffset = $circumference - ($pct / 100 * $circumference);
@endphp

{{-- ── Hero / Progress ring ────────────────────────────────────────── --}}
<div class="ach-hero">
    <div class="ach-ring-wrap">
        {{-- SVG ring --}}
        <svg width="110" height="110" viewBox="0 0 110 110" style="flex-shrink:0;">
            <circle cx="55" cy="55" r="42" fill="none"
                stroke="var(--border-light)" stroke-width="7"/>
            <circle cx="55" cy="55" r="42" fill="none"
                stroke="var(--accent)" stroke-width="7"
                stroke-linecap="round"
                stroke-dasharray="{{ $circumference }}"
                stroke-dashoffset="{{ $dashOffset }}"
                transform="rotate(-90 55 55)"
                style="transition:stroke-dashoffset 1s ease;"/>
            <text x="55" y="51" text-anchor="middle"
                font-size="20" font-weight="800"
                fill="var(--text)">{{ $pct }}%</text>
            <text x="55" y="65" text-anchor="middle"
                font-size="9" font-weight="600"
                fill="var(--text-3)" letter-spacing="0.05em">BADGE</text>
        </svg>
        <div class="ach-ring-info">
            <h2>Миний Achievement</h2>
            <p>{{ $stats['earned'] }} / {{ $stats['total'] }} badge цуглуулсан</p>
            <div style="display:flex;gap:10px;margin-top:14px;flex-wrap:wrap;">
                <div style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--text-3);">
                    <span style="font-size:15px;">🔥</span>
                    <span><strong style="color:var(--text);font-weight:700;">{{ $stats['streak'] }}</strong> өдрийн streak</span>
                </div>
                <div style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--text-3);">
                    <span style="font-size:15px;">⚡</span>
                    <span><strong style="color:var(--text);font-weight:700;">+{{ number_format($stats['xp_from_badges']) }}</strong> XP badge-аас</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Stats grid ──────────────────────────────────────────────────── --}}
<div class="ach-stats">
    <div class="ach-stat-card">
        <div class="ach-stat-val" style="color:var(--accent);">{{ $stats['earned'] }}</div>
        <div class="ach-stat-label">Авсан badge</div>
    </div>
    <div class="ach-stat-card">
        <div class="ach-stat-val" style="color:#f59e0b;">{{ $stats['streak'] }} 🔥</div>
        <div class="ach-stat-label">Streak</div>
    </div>
    <div class="ach-stat-card">
        <div class="ach-stat-val" style="color:#10b981;">+{{ number_format($stats['xp_from_badges']) }}</div>
        <div class="ach-stat-label">Badge XP</div>
    </div>
    <div class="ach-stat-card">
        <div class="ach-stat-val" style="color:#8b5cf6;">{{ $stats['total'] - $stats['earned'] }}</div>
        <div class="ach-stat-label">Үлдсэн</div>
    </div>
</div>

{{-- ── Active Rewards ──────────────────────────────────────────────── --}}
@if($rewards->isNotEmpty())
<div class="ach-section">
    <div class="ach-section-header">
        <span style="font-size:15px;">🎁</span>
        <span class="ach-section-title">Идэвхтэй Reward</span>
        <span class="ach-section-pill">{{ $rewards->count() }}</span>
        <div class="ach-section-line"></div>
    </div>
    <div class="ach-rewards-grid">
        @foreach($rewards as $reward)
        @php $rd = is_array($reward->reward_data) ? $reward->reward_data : (json_decode($reward->reward_data, true) ?? []); @endphp
        <div class="ach-reward-card">
            <div class="ach-reward-type">
                @if($reward->reward_type === 'coupon')           🎟 Купон
                @elseif($reward->reward_type === 'free_trial')   ✨ Free Trial
                @elseif($reward->reward_type === 'xp_multiplier') ⚡ XP Multiplier
                @elseif($reward->reward_type === 'premium_unlock') 👑 Premium Unlock
                @elseif($reward->reward_type === 'free_exam')    📝 Үнэгүй шалгалт
                @elseif($reward->reward_type === 'cosmetic')     🖼 Cosmetic
                @else {{ $reward->reward_type }}
                @endif
            </div>
            <div class="ach-reward-msg">{{ $rd['message'] ?? '—' }}</div>
            @if(!empty($rd['code']))
                <div class="ach-reward-code">{{ $rd['code'] }}</div>
            @endif
            @if(!empty($rd['activate_token']))
                <form method="POST" action="{{ route('achievements.activate-free-trial') }}" style="margin-top:10px;">
                    @csrf
                    <input type="hidden" name="token" value="{{ $rd['activate_token'] }}">
                    <button type="submit" class="ey-btn ey-btn-primary" style="font-size:11px;padding:6px 16px;width:100%;">
                        ✨ Одоо идэвхжүүлэх
                    </button>
                </form>
            @endif
            @if(!empty($rd['expires_at']))
                <div class="ach-reward-exp">{{ \Carbon\Carbon::parse($rd['expires_at'])->diffForHumans() }} дуусна</div>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- ── Badge grid by category ──────────────────────────────────────── --}}
@php
$categories = [
    'xp'           => ['label' => 'XP Milestone',       'icon' => '⚡'],
    'streak'       => ['label' => 'Streak',              'icon' => '🔥'],
    'exam_count'   => ['label' => 'Шалгалт тоо',        'icon' => '📝'],
    'high_score'   => ['label' => 'Өндөр оноо',         'icon' => '🎯'],
    'perfect_score'=> ['label' => 'Төгс оноо',          'icon' => '💯'],
    'night_study'  => ['label' => 'Нууц Achievement',   'icon' => '🔒'],
    'fast_exam'    => ['label' => 'Нууц Achievement',   'icon' => '🔒'],
];
$grouped = collect($allBadges)->groupBy('condition_type');
@endphp

@foreach($categories as $type => $cat)
@if($grouped->has($type))
@php
    $catItems  = collect($grouped[$type]);
    $catEarned = $catItems->where('is_earned', true)->count();
    $catTotal  = $catItems->count();
@endphp
<div class="ach-section">
    <div class="ach-section-header">
        <span style="font-size:15px;">{{ $cat['icon'] }}</span>
        <span class="ach-section-title">{{ $cat['label'] }}</span>
        <span class="ach-section-pill">{{ $catEarned }}/{{ $catTotal }}</span>
        <div class="ach-section-line"></div>
    </div>
    <div class="ach-grid">
        @foreach($catItems as $badge)
        @php
            $bColor     = $badge['color'] ?? '#6366f1';
            $isEarned   = (bool)($badge['is_earned'] ?? false);
            $rType      = $badge['reward_type'] ?? 'none';
            $rawMeta    = $badge['reward_meta'] ?? null;
            $rMeta      = is_array($rawMeta) ? $rawMeta : (is_string($rawMeta) ? (json_decode($rawMeta, true) ?? []) : []);
            $multiplier = $rMeta['multiplier'] ?? 1.5;
            $progress   = (int)($badge['progress'] ?? 0);
            $xpReward   = (int)($badge['xp_reward'] ?? 0);
        @endphp
        <div class="ach-badge {{ $isEarned ? 'earned' : 'locked' }}"
            style="{{ $isEarned ? 'border-color:'.$bColor.'44;box-shadow:0 4px 18px '.$bColor.'18;' : '' }}"
            @if($isEarned)
            onmouseover="this.style.boxShadow='0 8px 28px {{ $bColor }}33';this.style.borderColor='{{ $bColor }}88'"
            onmouseout="this.style.boxShadow='0 4px 18px {{ $bColor }}18';this.style.borderColor='{{ $bColor }}44'"
            @endif
        >
            @if($isEarned)
            <div class="ach-badge-check" style="background:{{ $bColor }};">✓</div>
            @endif

            <span class="ach-badge-icon">{{ $badge['icon'] }}</span>

            <div class="ach-badge-name">{{ $badge['name_mn'] }}</div>
            <div class="ach-badge-desc">{{ $badge['description'] }}</div>

            @if(!$isEarned && $progress > 0)
            <div class="ach-prog-wrap">
                <div class="ach-prog-fill" style="width:{{ $progress }}%;background:{{ $bColor }};"></div>
            </div>
            <div class="ach-prog-pct">{{ $progress }}%</div>
            @endif

            @if($rType && $rType !== 'none')
            <div class="ach-reward-pill">
                @if($rType === 'coupon')           🎟 Купон
                @elseif($rType === 'free_trial')   ✨ Free Trial
                @elseif($rType === 'xp_multiplier') ⚡ x{{ $multiplier }}
                @elseif($rType === 'premium_unlock') 👑 Premium
                @elseif($rType === 'free_exam')    📝 Үнэгүй
                @elseif($rType === 'cosmetic')     🖼 Frame
                @else {{ $rType }}
                @endif
            </div>
            @endif

            @if($xpReward > 0)
            <div class="ach-xp-pill">⚡ +{{ $xpReward }} XP</div>
            @endif

            @if($isEarned && !empty($badge['earned_at']))
            <div class="ach-date">{{ \Carbon\Carbon::parse($badge['earned_at'])->format('Y.m.d') }}</div>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endif
@endforeach

@endsection
