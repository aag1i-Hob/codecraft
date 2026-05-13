{{-- Багшийн профайлын дээд хэсэг — бүх tab дээр гарна --}}
{{-- Сурагчийн profile-header-тай адилхан бүтэц, teacher green accent-тай --}}

<div class="ey-profile-header ey-mb-lg" style="position:relative;overflow:hidden;border-radius:16px;
     background:linear-gradient(135deg,rgba(16,185,129,.1),rgba(52,211,153,.05));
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
            {{-- Avatar --}}
            <div style="position:relative;flex-shrink:0;">
                <img src="{{ $user->avatar_url ?? '' }}"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                     style="width:80px;height:80px;border-radius:50%;border:3px solid rgba(16,185,129,.5);object-fit:cover;" alt="">
                <div style="display:none;width:80px;height:80px;border-radius:50%;
                            background:linear-gradient(135deg,#10b981,#34d399);
                            color:#fff;align-items:center;justify-content:center;
                            font-size:30px;font-weight:900;border:3px solid rgba(16,185,129,.5);">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                @if($user->isPremium())
                    <div style="position:absolute;bottom:0;right:0;background:#f59e0b;border-radius:50%;
                                width:22px;height:22px;display:flex;align-items:center;justify-content:center;
                                font-size:11px;border:2px solid var(--surface);">💎</div>
                @endif
            </div>

            {{-- Нэр + мэдээлэл --}}
            <div style="padding-bottom:8px;flex:1;min-width:200px;">
                <div style="font-size:22px;font-weight:800;color:var(--text);">{{ $user->name }}</div>
                <div style="font-size:12px;color:var(--text-3);margin-top:2px;">{{ $user->email }}</div>
                <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap;">
                    @if($user->isPremium())
                        <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                     background:rgba(251,191,36,.15);color:#fbbf24;font-weight:700;">💎 Premium</span>
                    @endif
                    <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                 background:rgba(16,185,129,.15);color:#34d399;font-weight:700;">👨‍🏫 Багш</span>
                    @if(!empty($user->subject_expertise) && is_array($user->subject_expertise))
                        @foreach(array_slice($user->subject_expertise, 0, 2) as $subj)
                            <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                         background:rgba(16,185,129,.1);color:#6ee7b7;font-weight:700;">📚 {{ $subj }}</span>
                        @endforeach
                    @endif
                    @if($user->school)
                        <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                     background:rgba(148,163,184,.15);color:#94a3b8;font-weight:700;">🏫 {{ $user->school }}</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Stats row --}}
        @if(!empty($stats))
        <div style="margin-top:16px;padding-top:16px;border-top:1px solid rgba(255,255,255,.06);
                    display:grid;grid-template-columns:repeat(4,1fr);gap:8px;">
            @foreach([
                ['🏫','Ангиуд',        $stats['classrooms'] ?? 0],
                ['👨‍🎓','Сурагчид',      $stats['students']   ?? 0],
                ['❓','Асуулт',         $stats['questions']  ?? 0],
                ['📋','Шалгалт',        $stats['exams']      ?? 0],
            ] as [$icon, $label, $val])
            <div style="text-align:center;padding:10px 6px;background:rgba(16,185,129,.05);
                        border-radius:10px;border:1px solid rgba(16,185,129,.1);">
                <div style="font-size:18px;font-weight:900;color:var(--text);">{{ $val }}</div>
                <div style="font-size:10px;color:var(--text-3);margin-top:2px;">{{ $icon }} {{ $label }}</div>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>
