@extends('layouts.admin')
@section('title', 'Үйл ажиллагааны лог')
@section('page-title', '📜 Үйл ажиллагааны лог')
@section('page-subtitle', 'Бүх админы үйлдлийн дэлгэрэнгүй түүх')

@section('content')
<div class="ey-stack-lg">

    {{-- ═══ ХУРААНГУЙ ═══ --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;">
        <div class="ey-card" style="padding:14px;border-left:3px solid #6366f140;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;">📝 Нийт лог</div>
            <div style="font-size:22px;font-weight:900;color:#6366f1;margin-top:4px;">{{ number_format($summary['total']) }}</div>
        </div>
        <div class="ey-card" style="padding:14px;border-left:3px solid #3b82f640;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;">📅 Өнөөдөр</div>
            <div style="font-size:22px;font-weight:900;color:#3b82f6;margin-top:4px;">{{ number_format($summary['today']) }}</div>
        </div>
        <div class="ey-card" style="padding:14px;border-left:3px solid #f59e0b40;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;">⚠️ Анхааруулга (7 хон.)</div>
            <div style="font-size:22px;font-weight:900;color:#f59e0b;margin-top:4px;">{{ $summary['warning'] }}</div>
        </div>
        <div class="ey-card" style="padding:14px;border-left:3px solid #ef444440;">
            <div style="font-size:11px;color:var(--text-3);font-weight:700;">🚨 Чухал (7 хон.)</div>
            <div style="font-size:22px;font-weight:900;color:#ef4444;margin-top:4px;">{{ $summary['critical'] }}</div>
        </div>
    </div>

    {{-- ═══ TOP АДМИНУУД ═══ --}}
    @if($topAdmins->isNotEmpty())
        <div class="ey-card" style="padding:18px 22px;">
            <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:10px;">🔝 7 хоногт хамгийн идэвхтэй админууд</div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                @foreach($topAdmins as $admin)
                    <div style="display:flex;align-items:center;gap:8px;padding:6px 12px;background:var(--surface);border-radius:99px;font-size:12px;">
                        <strong style="color:var(--text);">{{ $admin->user->name ?? '—' }}</strong>
                        <span style="color:#a5b4fc;font-weight:700;">{{ $admin->actions }} үйлдэл</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ═══ ШҮҮЛТ ═══ --}}
    <form method="GET" class="ey-card" style="padding:14px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <input type="text" name="action" value="{{ request('action') }}" placeholder="Үйлдэл (e.g. user., question.)" class="ey-input" style="max-width:220px;">
        <select name="user_id" onchange="this.form.submit()" class="ey-select" style="max-width:200px;">
            <option value="">Бүх админ</option>
            @foreach($admins as $a)
                <option value="{{ $a->id }}" @selected(request('user_id')==$a->id)>{{ $a->name }}</option>
            @endforeach
        </select>
        <select name="level" onchange="this.form.submit()" class="ey-select" style="max-width:150px;">
            <option value="">Бүх түвшин</option>
            <option value="info"     @selected(request('level')==='info')>📘 Info</option>
            <option value="warning"  @selected(request('level')==='warning')>⚠️ Warning</option>
            <option value="critical" @selected(request('level')==='critical')>🚨 Critical</option>
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="ey-input" style="max-width:150px;">
        <input type="date" name="date_to"   value="{{ request('date_to') }}"   class="ey-input" style="max-width:150px;">
        <button type="submit" class="ey-btn ey-btn-primary ey-btn-sm">🔍 Шүүх</button>
        @if(request()->anyFilled(['action','user_id','level','date_from','date_to']))
            <a href="{{ route('admin.system.activity-log') }}" class="ey-btn ey-btn-ghost ey-btn-sm">✕ Цэвэрлэх</a>
        @endif
        <a href="{{ route('admin.system.activity-log.export', request()->all()) }}" class="ey-btn ey-btn-ghost ey-btn-sm" style="margin-left:auto;">📥 CSV</a>
    </form>

    {{-- ═══ ЛОГИЙН ХҮСНЭГТ ═══ --}}
    <div class="ey-card" style="overflow:hidden;">
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border);background:var(--surface);">
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Огноо</th>
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Админ</th>
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Үйлдэл</th>
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Тайлбар</th>
                        <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Түвшин</th>
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr class="table-row" style="border-bottom:1px solid var(--border-light);">
                            <td style="padding:10px 14px;color:var(--text-3);font-size:12px;white-space:nowrap;">
                                {{ $log->created_at->format('Y.m.d H:i') }}
                                <div style="font-size:10px;">{{ $log->created_at->diffForHumans() }}</div>
                            </td>
                            <td style="padding:10px 14px;">
                                @if($log->user)
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <img src="{{ $log->user->avatar_url }}" style="width:24px;height:24px;border-radius:50%;" alt="">
                                        <span style="font-weight:600;color:var(--text);">{{ $log->user->name }}</span>
                                    </div>
                                @else
                                    <span style="color:var(--text-3);font-style:italic;">Систем</span>
                                @endif
                            </td>
                            <td style="padding:10px 14px;">
                                <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:99px;background:rgba(99,102,241,.1);color:#a5b4fc;">
                                    {{ $log->action_label }}
                                </span>
                                <div style="font-size:11px;color:var(--text-3);font-family:monospace;margin-top:3px;">{{ $log->action }}</div>
                            </td>
                            <td style="padding:10px 14px;color:var(--text);">
                                {{ $log->description ?? '—' }}
                                @if($log->subject_id)
                                    <span style="font-size:10px;color:var(--text-3);">#{{ $log->subject_id }}</span>
                                @endif
                            </td>
                            <td style="padding:10px 14px;text-align:center;">
                                @php
                                    $lc = match($log->level) {
                                        'critical' => ['#ef4444', '🚨'],
                                        'warning'  => ['#f59e0b', '⚠️'],
                                        default    => ['#6366f1', '📘'],
                                    };
                                @endphp
                                <span style="font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;background:{{ $lc[0] }}20;color:{{ $lc[0] }};">
                                    {{ $lc[1] }} {{ $log->level }}
                                </span>
                            </td>
                            <td style="padding:10px 14px;color:var(--text-3);font-size:11px;font-family:monospace;">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="padding:48px;text-align:center;color:var(--text-3);"><div style="font-size:30px;">📜</div>Лог олдсонгүй</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:14px 16px;border-top:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:12px;color:var(--text-3);">Нийт {{ $logs->total() }} лог</span>
            {{ $logs->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
