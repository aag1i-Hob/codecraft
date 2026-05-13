{{-- Профайлын дээд хэсэг (header) — бүх tab дээр гарна --}}
@php
  $xpTarget = (($user->level ?? 1)) * 500 + 2500;
  $xpPct    = min(100, round(($user->xp_points ?? 0) / max($xpTarget, 1) * 100));
@endphp

<div class="ey-profile-header ey-mb-lg" style="position:relative;overflow:hidden;border-radius:16px;
     background:linear-gradient(135deg,rgba(99,102,241,.12),rgba(168,85,247,.06));
     border:1px solid var(--border);padding:24px;">
    <div style="position:relative;z-index:1;">
        {{-- Logout товч — баруун дээд буланд --}}
        <div style="position:absolute;top:0;right:0;">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        style="display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;
                               color:var(--text-3);background:transparent;border:1px solid var(--border);
                               border-radius:8px;padding:6px 12px;cursor:pointer;transition:all .2s;"
                        onmouseover="this.style.color='#f87171';this.style.borderColor='rgba(248,113,113,.5)'"
                        onmouseout="this.style.color='var(--text-3)';this.style.borderColor='var(--border)'">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    Гарах
                </button>
            </form>
        </div>

        <div style="display:flex;align-items:flex-end;gap:16px;margin-bottom:0;flex-wrap:wrap;">
            <div style="position:relative;flex-shrink:0;">
                <img src="{{ $user->avatar_url ?? '' }}"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                     style="width:80px;height:80px;border-radius:50%;border:3px solid rgba(99,102,241,.5);object-fit:cover;" alt="">
                <div style="display:none;width:80px;height:80px;border-radius:50%;
                            background:linear-gradient(135deg,#6366f1,#a855f7);
                            color:#fff;align-items:center;justify-content:center;
                            font-size:30px;font-weight:900;border:3px solid rgba(99,102,241,.5);">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
            </div>
            <div style="padding-bottom:8px;flex:1;min-width:200px;">
                <div style="font-size:22px;font-weight:800;color:var(--text);">{{ $user->name }}</div>
                <div style="font-size:12px;color:var(--text-3);margin-top:2px;">{{ $user->email }}</div>
                <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap;">
                    @if($user->isPremium())
                        <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                     background:rgba(251,191,36,.15);color:#fbbf24;font-weight:700;">⭐ Premium</span>
                    @endif
                    <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                 background:rgba(99,102,241,.15);color:#a5b4fc;font-weight:700;">🏆 Lv.{{ $user->level ?? 1 }}</span>
                    <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                 background:rgba(99,102,241,.15);color:#a5b4fc;font-weight:700;">💎 {{ number_format($user->xp_points ?? 0) }} XP</span>
                    @if($user->school)
                        <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                     background:rgba(148,163,184,.15);color:#94a3b8;font-weight:700;">🏫 {{ $user->school }}</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- XP progress --}}
        <div style="padding:16px 0 0;">
            <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--text-3);margin-bottom:6px;">
                <span>Lv.{{ $user->level ?? 1 }} → Lv.{{ ($user->level ?? 1) + 1 }}</span>
                <span>{{ number_format($user->xp_points ?? 0) }} / {{ number_format($xpTarget) }} XP</span>
            </div>
            <div style="height:6px;background:rgba(255,255,255,.08);border-radius:3px;overflow:hidden;">
                <div style="height:100%;width:{{ $xpPct }}%;
                            background:linear-gradient(90deg,#6366f1,#a855f7);border-radius:3px;transition:width .4s;"></div>
            </div>
        </div>
    </div>
</div>
