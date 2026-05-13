{{--
    resources/views/components/achievement-modal.blade.php
    layouts/app.blade.php-ийн </body> өмнө нэмнэ:
        @include('components.achievement-modal')
--}}

@auth
{{-- ── Achievement Unlock Modal ──────────────────────────────────────── --}}
<div id="ey-achievement-modal" style="
    display:none;
    position:fixed;inset:0;
    z-index:99999;
    background:rgba(0,0,0,.7);
    backdrop-filter:blur(6px);
    align-items:center;justify-content:center;
" onclick="eyAchievementClose()">
    <div id="ey-achievement-card" onclick="event.stopPropagation()" style="
        background:linear-gradient(145deg,#1e1b4b,#0f172a);
        border:1px solid rgba(165,180,252,.25);
        border-radius:24px;
        padding:40px 32px;
        max-width:360px;width:90%;
        text-align:center;
        position:relative;
        box-shadow:0 0 80px rgba(99,102,241,.35);
        animation:ey-badge-pop .5s cubic-bezier(.34,1.56,.64,1) forwards;
    ">
        {{-- Confetti shimmer bar --}}
        <div style="position:absolute;top:0;left:0;right:0;height:3px;border-radius:24px 24px 0 0;background:linear-gradient(90deg,#f59e0b,#a855f7,#3b82f6,#10b981);"></div>

        {{-- Close --}}
        <button onclick="eyAchievementClose()" style="position:absolute;top:14px;right:16px;background:none;border:none;color:rgba(255,255,255,.4);font-size:20px;cursor:pointer;line-height:1;">✕</button>

        {{-- Badge icon --}}
        <div id="ey-ach-icon" style="
            font-size:64px;
            line-height:1;
            margin-bottom:12px;
            filter:drop-shadow(0 0 20px rgba(245,158,11,.5));
            animation:ey-badge-glow 2s ease-in-out infinite;
        ">🏆</div>

        {{-- Title --}}
        <div style="font-size:10px;font-weight:700;letter-spacing:.15em;text-transform:uppercase;color:#818cf8;margin-bottom:6px;">
            🎉 Achievement Нээгдлээ!
        </div>

        {{-- Badge name --}}
        <div id="ey-ach-name" style="font-family:'Inter',sans-serif;font-size:22px;font-weight:800;color:#fff;letter-spacing:-.02em;margin-bottom:8px;">
            Эхний алхам
        </div>

        {{-- XP reward --}}
        <div id="ey-ach-xp" style="
            display:inline-flex;align-items:center;gap:6px;
            background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.3);
            color:#fcd34d;padding:5px 16px;border-radius:999px;font-size:13px;font-weight:700;
            margin-bottom:16px;
        ">
            ⚡ +<span id="ey-ach-xp-val">50</span> XP
        </div>

        {{-- Reward badge --}}
        <div id="ey-ach-reward-wrap" style="display:none;margin-bottom:20px;">
            <div style="font-size:11px;color:rgba(255,255,255,.4);margin-bottom:6px;">🎁 Reward</div>
            <div id="ey-ach-reward-text" style="
                background:rgba(99,102,241,.15);border:1px solid rgba(99,102,241,.3);
                color:#a5b4fc;padding:8px 18px;border-radius:12px;font-size:13px;font-weight:600;
            "></div>
        </div>

        {{-- Free trial activate --}}
        <div id="ey-ach-trial-wrap" style="display:none;margin-bottom:20px;">
            <div style="font-size:11px;color:rgba(255,255,255,.4);margin-bottom:8px;">
                Та өөрөө идэвхжүүлэх цаг сонгоно
            </div>
            <form id="ey-trial-form" method="POST" action="{{ route('achievements.activate-free-trial') }}">
                @csrf
                <input type="hidden" name="token" id="ey-trial-token" value="">
                <button type="submit" style="
                    background:linear-gradient(135deg,#6366f1,#8b5cf6);
                    color:#fff;border:none;border-radius:12px;
                    padding:10px 24px;font-size:13px;font-weight:700;cursor:pointer;
                    box-shadow:0 4px 15px rgba(99,102,241,.4);
                ">✨ Premium идэвхжүүлэх</button>
            </form>
        </div>

        {{-- Queue indicator --}}
        <div id="ey-ach-queue" style="display:none;font-size:11px;color:rgba(255,255,255,.35);margin-top:6px;"></div>

        {{-- Next button --}}
        <button onclick="eyAchievementNext()" style="
            background:rgba(255,255,255,.08);
            border:1px solid rgba(255,255,255,.12);
            color:rgba(255,255,255,.6);
            border-radius:12px;padding:10px 28px;
            font-size:13px;font-weight:600;cursor:pointer;
            transition:all .2s;
        " onmouseover="this.style.background='rgba(255,255,255,.14)'" onmouseout="this.style.background='rgba(255,255,255,.08)'">
            Хаах →
        </button>
    </div>
</div>

<style>
@keyframes ey-badge-pop {
    0%   { opacity:0; transform:scale(.6) translateY(20px); }
    100% { opacity:1; transform:scale(1) translateY(0); }
}
@keyframes ey-badge-glow {
    0%,100% { filter:drop-shadow(0 0 20px rgba(245,158,11,.5)); }
    50%      { filter:drop-shadow(0 0 35px rgba(245,158,11,.9)); }
}
</style>

<script>
(function () {
    var _queue  = [];
    var _showing = false;
    var CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).getAttribute?.('content') || '';

    // Page load болон results page-ийн дараа шинэ badge шалгана
    function checkNewBadges() {
        fetch('/achievements/new-badges', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r){ return r.json(); })
        .then(function(data){
            if (data.badges && data.badges.length) {
                _queue = _queue.concat(data.badges);
                if (!_showing) showNext();
            }
        })
        .catch(function(){});
    }

    function showNext() {
        if (!_queue.length) { _showing = false; return; }
        _showing = true;

        var badge  = _queue.shift();
        var modal  = document.getElementById('ey-achievement-modal');
        var card   = document.getElementById('ey-achievement-card');

        document.getElementById('ey-ach-icon').textContent   = badge.icon || '🏆';
        document.getElementById('ey-ach-name').textContent   = badge.name_mn || badge.name;
        document.getElementById('ey-ach-xp-val').textContent = badge.xp_reward || 0;

        // XP row харуулах/нуух
        document.getElementById('ey-ach-xp').style.display =
            (badge.xp_reward > 0) ? 'inline-flex' : 'none';

        // Card border color — badge color
        card.style.boxShadow = '0 0 80px ' + (badge.color || '#6366f1') + '55';

        // Reward
        var rewardWrap  = document.getElementById('ey-ach-reward-wrap');
        var rewardText  = document.getElementById('ey-ach-reward-text');
        var trialWrap   = document.getElementById('ey-ach-trial-wrap');
        var trialToken  = document.getElementById('ey-trial-token');

        rewardWrap.style.display = 'none';
        trialWrap.style.display  = 'none';

        if (badge.reward_type && badge.reward_type !== 'none') {
            var meta = badge.reward_meta;
            if (typeof meta === 'string') { try { meta = JSON.parse(meta); } catch(e){ meta = {}; } }
            meta = meta || {};

            if (badge.reward_type === 'free_trial' && meta.activate_token) {
                trialToken.value = meta.activate_token;
                trialWrap.style.display = 'block';
            } else {
                var text = rewardLabel(badge.reward_type, meta);
                if (text) {
                    rewardText.textContent = text;
                    rewardWrap.style.display = 'block';
                }
            }
        }

        // Queue indicator
        var qEl = document.getElementById('ey-ach-queue');
        qEl.style.display = _queue.length ? 'block' : 'none';
        qEl.textContent   = _queue.length ? ('+ ' + _queue.length + ' badge хүлээж байна') : '';

        // Re-trigger animation
        card.style.animation = 'none';
        void card.offsetWidth;
        card.style.animation = 'ey-badge-pop .5s cubic-bezier(.34,1.56,.64,1) forwards';

        modal.style.display = 'flex';

        // Auto-close after 12s
        clearTimeout(window._eyAchTimer);
        window._eyAchTimer = setTimeout(eyAchievementNext, 12000);
    }

    function rewardLabel(type, meta) {
        switch (type) {
            case 'coupon':
                return '🎟️ ' + (meta.discount || 20) + '% хөнгөлөлтийн купон';
            case 'xp_multiplier':
                return '⚡ XP x' + (meta.multiplier || 1.5) + ' — ' + (meta.duration_days || 7) + ' хоног';
            case 'premium_unlock':
                return '👑 ' + (meta.days || 30) + ' хоногийн үнэгүй Premium';
            case 'free_exam':
                return '📝 ' + (meta.attempts || 3) + ' үнэгүй шалгалт';
            case 'cosmetic':
                return '🖼️ Profile frame нэмэгдлээ';
            default:
                return null;
        }
    }

    window.eyAchievementClose = function() {
        document.getElementById('ey-achievement-modal').style.display = 'none';
        clearTimeout(window._eyAchTimer);
        _showing = false;
    };

    window.eyAchievementNext = function() {
        document.getElementById('ey-achievement-modal').style.display = 'none';
        clearTimeout(window._eyAchTimer);
        if (_queue.length) {
            setTimeout(showNext, 400);
        } else {
            _showing = false;
        }
    };

    // 2 секундийн дараа шалгана (page load animation дуусчихсан байх)
    setTimeout(checkNewBadges, 2000);
})();
</script>
@endauth
