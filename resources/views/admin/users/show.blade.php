@extends('layouts.admin')
@section('title', $user->name . ' — Дэлгэрэнгүй')
@section('page-title', '👤 ' . $user->name)
@section('page-subtitle', $user->email . ' · ' . ($user->role === 'student' ? 'Суралцагч' : ($user->role === 'teacher' ? 'Багш' : 'Админ')))

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

    {{-- Header card --}}
    <div class="ey-card" style="padding:24px;">
        <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
            <img src="{{ $user->avatar_url }}" style="width:72px;height:72px;border-radius:50%;flex-shrink:0;border:3px solid var(--border);" alt="">
            <div style="flex:1;min-width:200px;">
                <div style="font-size:20px;font-weight:900;color:var(--text);">{{ $user->name }}</div>
                <div style="font-size:13px;color:var(--text-3);margin-top:3px;">{{ $user->email }}</div>
                <div style="display:flex;gap:10px;margin-top:8px;flex-wrap:wrap;">
                    @php $rc = match($user->role){'teacher'=>['#10b981','rgba(16,185,129,.1)'],'admin'=>['#ef4444','rgba(239,68,68,.1)'],default=>['#6366f1','rgba(99,102,241,.1)']}; @endphp
                    <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;background:{{ $rc[1] }};color:{{ $rc[0] }};">{{ $user->role==='teacher'?'👨‍🏫 Багш':($user->role==='admin'?'⚙️ Админ':'🎓 Суралцагч') }}</span>
                    @if($user->school)<span style="font-size:11px;padding:3px 10px;border-radius:99px;background:var(--surface-2);color:var(--text-3);">🏫 {{ $user->school }}</span>@endif
                    @if($user->grade)<span style="font-size:11px;padding:3px 10px;border-radius:99px;background:var(--surface-2);color:var(--text-3);">{{ $user->grade }}-р анги</span>@endif
                    @if($user->is_active)<span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;background:rgba(16,185,129,.1);color:#10b981;">● Идэвхтэй</span>@else<span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;background:rgba(239,68,68,.1);color:#ef4444;">⊘ Хаагдсан</span>@endif
                </div>
            </div>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;min-width:280px;">
                @foreach([['🏆','XP',number_format($user->xp_points),'#f59e0b'],['⭐','Түвшин','Lv.'.$user->level,'#8b5cf6'],['📋','Шалгалт',$recentSessions->count(),'#6366f1']] as [$icon,$label,$val,$color])
                <div style="text-align:center;padding:14px;background:var(--surface);border-radius:10px;border:1px solid var(--border);">
                    <div style="font-size:20px;">{{ $icon }}</div>
                    <div style="font-size:16px;font-weight:900;color:{{ $color }};margin-top:4px;">{{ $val }}</div>
                    <div style="font-size:10px;color:var(--text-3);">{{ $label }}</div>
                </div>
                @endforeach
            </div>
            <div style="display:flex;flex-direction:column;gap:6px;">
                <a href="{{ route('admin.users.edit', $user) }}" class="ey-btn ey-btn-primary ey-btn-sm">✏️ Засах</a>
                @if($user->id!=auth()->id())
                <form method="POST" action="{{ route('admin.users.impersonate', $user) }}" onsubmit="return confirm('{{ $user->name }} болж нэвтрэх үү?')">
                    @csrf
                    <button type="submit" class="ey-btn ey-btn-sm ey-btn-full" style="background:rgba(168,85,247,.08);color:#a855f7;">
                        🎭 Хэрэглэгчээр нэвтрэх
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                    @csrf
                    <button type="submit" class="ey-btn ey-btn-sm ey-btn-full" style="{{ $user->is_active?'background:rgba(239,68,68,.08);color:#ef4444;':'background:rgba(16,185,129,.08);color:#10b981;' }}">
                        {{ $user->is_active ? '🔒 Хаах' : '🔓 Нээх' }}
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

        {{-- Score trend --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">📈 Оноо өөрчлөлт (сүүлийн 20)</div>
            @if($scoreTrend->isEmpty())
                <div style="text-align:center;padding:28px;color:var(--text-3);font-size:13px;">Шалгалтын мэдээлэл байхгүй</div>
            @else
            <div style="display:flex;align-items:flex-end;gap:3px;height:80px;">
                @foreach($scoreTrend as $s)
                @php $h = max(4, ($s->percentage / 100) * 72); $c = $s->percentage >= 60 ? '#10b981' : '#ef4444'; @endphp
                <div title="{{ $s->exam->subject->name_mn ?? '' }}: {{ $s->percentage }}%" style="flex:1;height:{{ $h }}px;background:{{ $c }};border-radius:3px 3px 0 0;opacity:.75;transition:opacity .15s;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.75"></div>
                @endforeach
            </div>
            <div style="display:flex;justify-content:space-between;margin-top:6px;font-size:10px;color:var(--text-3);">
                <span>Хуучин</span><span>Сүүлийн</span>
            </div>
            @endif
        </div>

        {{-- Subject accuracy --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">📚 Хичээл тус бүрийн зөвшил</div>
            @forelse($subjectStats as $s)
            <div style="margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                    <span style="font-size:12px;color:var(--text);">{{ $s->name_mn }}</span>
                    <span style="font-size:12px;font-weight:700;color:{{ $s->accuracy >= 60 ? '#10b981' : '#ef4444' }};">{{ round($s->accuracy) }}%</span>
                </div>
                <div style="height:6px;background:var(--border);border-radius:3px;overflow:hidden;">
                    <div style="width:{{ min(100,$s->accuracy) }}%;height:100%;background:{{ $s->color ?? '#6366f1' }};border-radius:3px;"></div>
                </div>
            </div>
            @empty
            <div style="text-align:center;padding:28px;color:var(--text-3);font-size:13px;">Мэдээлэл байхгүй</div>
            @endforelse
        </div>

        {{-- Weak topics --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">⚠️ Хүнд сэдвүүд</div>
            @forelse($weakTopics as $wt)
            <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 10px;border-radius:8px;background:rgba(239,68,68,.05);margin-bottom:6px;border:1px solid rgba(239,68,68,.1);">
                <div>
                    <div style="font-size:12px;font-weight:600;color:var(--text);">{{ $wt->topic->name_mn ?? '—' }}</div>
                    <div style="font-size:10px;color:var(--text-3);">{{ $wt->topic->subject->name_mn ?? '' }}</div>
                </div>
                <span style="font-size:13px;font-weight:800;color:#ef4444;">{{ round($wt->accuracy_rate) }}%</span>
            </div>
            @empty
            <div style="text-align:center;padding:28px;color:var(--text-3);font-size:13px;">Хүнд сэдэв алга — сайн байна! ✅</div>
            @endforelse
        </div>

        {{-- XP History --}}
        <div class="ey-card" style="padding:20px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">⚡ XP Түүх</div>
            @forelse($xpHistory as $xp)
            <div style="display:flex;align-items:center;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border-light);">
                <span style="font-size:12px;color:var(--text-3);">{{ $xp->reason }}</span>
                <div style="text-align:right;">
                    <span style="font-size:13px;font-weight:700;color:#f59e0b;">+{{ $xp->amount }}</span>
                    <div style="font-size:10px;color:var(--text-3);">{{ $xp->created_at->diffForHumans() }}</div>
                </div>
            </div>
            @empty
            <div style="text-align:center;padding:28px;color:var(--text-3);font-size:13px;">XP олгогдоогүй байна</div>
            @endforelse
        </div>
    </div>

    {{-- Recent sessions --}}
    <div class="ey-card">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:13px;font-weight:800;color:var(--text);">📋 Сүүлийн шалгалтууд</div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="background:var(--surface);">
                        <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Шалгалт</th>
                        <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Оноо</th>
                        <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Зөв/Нийт</th>
                        <th style="padding:10px 16px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Огноо</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentSessions as $s)
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:11px 16px;">
                            <div style="font-weight:600;color:var(--text);">{{ $s->exam->title_mn ?? '—' }}</div>
                            <div style="font-size:11px;color:var(--text-3);">{{ $s->exam->subject->name_mn ?? '' }}</div>
                        </td>
                        <td style="padding:11px 12px;text-align:center;">
                            <span style="font-size:14px;font-weight:800;color:{{ $s->percentage>=60?'#10b981':'#ef4444' }};">{{ $s->percentage }}%</span>
                        </td>
                        <td style="padding:11px 12px;text-align:center;color:var(--text-3);">{{ $s->score }}/{{ $s->total_questions }}</td>
                        <td style="padding:11px 16px;text-align:right;font-size:11px;color:var(--text-3);">{{ $s->completed_at?->format('Y.m.d H:i') ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="padding:32px;text-align:center;color:var(--text-3);">Шалгалт байхгүй</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Password reset --}}
    <div class="ey-card" style="padding:20px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">🔑 Нууц үг шинэчлэх</div>
        <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            @csrf
            <div>
                <label class="ey-label">Шинэ нууц үг</label>
                <input type="password" name="password" minlength="8" required class="ey-input" style="width:200px;" placeholder="Дор хаяж 8 тэмдэгт">
            </div>
            <div>
                <label class="ey-label">Давтах</label>
                <input type="password" name="password_confirmation" required class="ey-input" style="width:200px;">
            </div>
            <button type="submit" class="ey-btn ey-btn-ghost" onclick="return confirm('Нууц үг шинэчлэх үү?')">🔑 Шинэчлэх</button>
        </form>
    </div>

    {{-- ═══ RECENT ADMIN ACTIVITY (хэрэглэгчтэй холбоотой) ═══ --}}
    @if(isset($recentActivity) && $recentActivity->isNotEmpty())
        <div class="ey-card" style="overflow:hidden;">
            <div style="padding:14px 22px;border-bottom:1px solid var(--border);font-size:14px;font-weight:800;color:var(--text);">
                📜 Энэ хэрэглэгчтэй холбоотой админы үйлдлүүд
            </div>
            <div style="max-height:280px;overflow-y:auto;">
                @foreach($recentActivity as $log)
                    <div style="padding:10px 22px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;gap:10px;">
                        @php
                            $lc = match($log->level) {
                                'critical' => '#ef4444',
                                'warning'  => '#f59e0b',
                                default    => '#6366f1',
                            };
                        @endphp
                        <span style="width:6px;height:6px;border-radius:50%;background:{{ $lc }};flex-shrink:0;"></span>
                        <div style="flex:1;font-size:12px;">
                            <strong style="color:var(--text);">{{ $log->user->name ?? 'Систем' }}</strong>
                            <span style="color:var(--text-3);"> — {{ $log->action_label }}</span>
                            @if($log->description)
                                <div style="color:var(--text-3);margin-top:2px;">{{ $log->description }}</div>
                            @endif
                        </div>
                        <span style="font-size:11px;color:var(--text-3);flex-shrink:0;">{{ $log->created_at->diffForHumans() }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div>
        <a href="{{ route('admin.users.index') }}" class="ey-btn ey-btn-ghost">← Жагсаалт руу буцах</a>
    </div>
</div>
@endsection
