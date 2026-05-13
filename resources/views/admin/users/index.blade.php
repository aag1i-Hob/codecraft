@extends('layouts.admin')
@section('title', 'Хэрэглэгчид')
@section('page-title', '👥 Хэрэглэгчид')
@section('page-subtitle', 'Бүх бүртгэлтэй хэрэглэгчдийн удирдлага')

@section('content')
<div class="ey-stack-lg">

    {{-- ═══ ХУРААНГУЙ КАРТУУД ═══ --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;">
        @php
            $cards = [
                ['Нийт',      $stats['total'],    '#6366f1', '👥'],
                ['Суралцагч', $stats['students'], '#3b82f6', '🎓'],
                ['Багш',      $stats['teachers'], '#10b981', '👨‍🏫'],
                ['Админ',     $stats['admins'],   '#ef4444', '⚙️'],
                ['Хаагдсан',  $stats['inactive'], '#94a3b8', '⊘'],
            ];
        @endphp
        @foreach($cards as [$lbl, $val, $color, $icon])
            <div class="ey-card" style="padding:14px;border-left:3px solid {{ $color }}40;">
                <div style="font-size:11px;color:var(--text-3);font-weight:700;text-transform:uppercase;">{{ $icon }} {{ $lbl }}</div>
                <div style="font-size:22px;font-weight:900;color:{{ $color }};margin-top:4px;">{{ number_format($val) }}</div>
            </div>
        @endforeach
    </div>

    {{-- ═══ TOOLBAR ═══ --}}
    <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;" id="filter-form">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Нэр/имэйлээр хайх..." class="ey-input" style="max-width:240px;">
            <select name="role" onchange="this.form.submit()" class="ey-select" style="max-width:150px;">
                <option value="">Бүх үүрэг</option>
                <option value="student" @selected(request('role')==='student')>Суралцагч</option>
                <option value="teacher" @selected(request('role')==='teacher')>Багш</option>
                <option value="admin"   @selected(request('role')==='admin')>Админ</option>
            </select>
            <select name="status" onchange="this.form.submit()" class="ey-select" style="max-width:140px;">
                <option value="">Бүх статус</option>
                <option value="active"   @selected(request('status')==='active')>Идэвхтэй</option>
                <option value="inactive" @selected(request('status')==='inactive')>Хаагдсан</option>
            </select>
            @if(request('search') || request('role') || request('status'))
                <a href="{{ route('admin.users.index') }}" class="ey-btn ey-btn-ghost ey-btn-sm">✕ Цэвэрлэх</a>
            @endif
        </form>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('admin.users.export', request()->all()) }}" class="ey-btn ey-btn-ghost ey-btn-sm">📥 CSV</a>
            <a href="{{ route('admin.users.create') }}" class="ey-btn ey-btn-primary ey-btn-sm">+ Нэмэх</a>
        </div>
    </div>

    {{-- ═══ ХҮСНЭГТ ═══ --}}
    <form id="bulk-form" method="POST" action="{{ route('admin.users.bulk') }}">
        @csrf
        <input type="hidden" name="action" id="bulk-action">

        <div class="ey-card">
            {{-- Bulk bar --}}
            <div id="bulk-bar" style="display:none;padding:10px 16px;background:rgba(99,102,241,.06);border-bottom:1px solid rgba(99,102,241,.15);align-items:center;gap:8px;flex-wrap:wrap;">
                <span id="bulk-count" style="font-size:12px;font-weight:700;color:#6366f1;min-width:120px;"></span>
                <button type="button" onclick="doBulk('activate')"     class="ey-btn ey-btn-sm" style="background:rgba(16,185,129,.1);color:#10b981;">✓ Идэвхжүүлэх</button>
                <button type="button" onclick="doBulk('deactivate')"   class="ey-btn ey-btn-sm" style="background:rgba(239,68,68,.08);color:#ef4444;">⊘ Хаах</button>
                <button type="button" onclick="doBulk('make_teacher')" class="ey-btn ey-btn-sm" style="background:rgba(245,158,11,.08);color:#f59e0b;">👨‍🏫 Багш болгох</button>
                <button type="button" onclick="doBulk('make_student')" class="ey-btn ey-btn-sm" style="background:rgba(99,102,241,.08);color:#6366f1;">🎓 Суралцагч болгох</button>
                <button type="button" onclick="doBulk('delete')"       class="ey-btn ey-btn-sm" style="background:rgba(239,68,68,.08);color:#ef4444;">🗑 Устгах</button>
            </div>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--border);background:var(--surface);">
                            <th style="padding:10px 14px;width:36px;"><input type="checkbox" id="check-all" style="cursor:pointer;"></th>
                            <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Хэрэглэгч</th>
                            <th style="padding:10px 12px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Үүрэг</th>
                            <th style="padding:10px 12px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Сургууль</th>
                            <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">XP/Lv</th>
                            <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Шалгалт</th>
                            <th style="padding:10px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Статус</th>
                            <th style="padding:10px 16px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Үйлдэл</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $u)
                            <tr class="table-row" style="border-bottom:1px solid var(--border-light);transition:background .1s;{{ !$u->is_active ? 'opacity:.5;' : '' }}">
                                <td style="padding:12px 14px;">
                                    <input type="checkbox" name="ids[]" value="{{ $u->id }}" class="row-check" style="cursor:pointer;" {{ $u->id == auth()->id() ? 'disabled' : '' }}>
                                </td>
                                <td style="padding:12px 14px;">
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <img src="{{ $u->avatar_url }}" style="width:36px;height:36px;border-radius:50%;flex-shrink:0;" alt="">
                                        <div>
                                            <div style="font-weight:600;color:var(--text);">{{ $u->name }}</div>
                                            <div style="font-size:11px;color:var(--text-3);">{{ $u->email }}</div>
                                            <div style="font-size:10px;color:var(--text-3);margin-top:1px;">{{ $u->created_at->format('Y.m.d') }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding:12px;">
                                    @php
                                        $rc = match($u->role) {
                                            'teacher' => ['#10b981', 'rgba(16,185,129,.1)'],
                                            'admin'   => ['#ef4444', 'rgba(239,68,68,.1)'],
                                            default   => ['#6366f1', 'rgba(99,102,241,.1)'],
                                        };
                                        $rl = match($u->role) {
                                            'teacher' => '👨‍🏫 Багш',
                                            'admin'   => '⚙️ Админ',
                                            default   => '🎓 Суралцагч',
                                        };
                                    @endphp
                                    <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;background:{{ $rc[1] }};color:{{ $rc[0] }};">{{ $rl }}</span>
                                </td>
                                <td style="padding:12px;color:var(--text-3);font-size:12px;">
                                    {{ $u->school ?? '—' }}
                                    @if($u->grade) <br><span style="font-size:11px;">{{ $u->grade }}-р анги</span>@endif
                                </td>
                                <td style="padding:12px;text-align:center;">
                                    <div style="font-weight:700;color:#f59e0b;">{{ number_format($u->xp_points) }}</div>
                                    <div style="font-size:10px;color:var(--text-3);">Lv.{{ $u->level }}</div>
                                </td>
                                <td style="padding:12px;text-align:center;font-weight:600;color:var(--text);">{{ $u->exam_sessions_count }}</td>
                                <td style="padding:12px;text-align:center;">
                                    @if($u->is_active)
                                        <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;background:rgba(16,185,129,.1);color:#10b981;">● Идэвхтэй</span>
                                    @else
                                        <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;background:rgba(239,68,68,.1);color:#ef4444;">⊘ Хаагдсан</span>
                                    @endif
                                </td>
                                <td style="padding:12px 16px;text-align:right;">
                                    <div style="display:flex;align-items:center;justify-content:flex-end;gap:4px;flex-wrap:nowrap;">
                                        <a href="{{ route('admin.users.show', $u) }}" class="ey-btn ey-btn-ghost ey-btn-sm" title="Дэлгэрэнгүй" style="font-size:11px;">👁</a>
                                        <a href="{{ route('admin.users.edit', $u) }}" class="ey-btn ey-btn-ghost ey-btn-sm" title="Засах" style="font-size:11px;">✏️</a>
                                        @if($u->id != auth()->id())
                                            <form method="POST" action="{{ route('admin.users.impersonate', $u) }}" style="display:inline;" onsubmit="return confirm('{{ $u->name }} болон нэвтрэх үү?')">
                                                @csrf
                                                <button type="submit" class="ey-btn ey-btn-sm" title="Хэрэглэгчээр нэвтрэх" style="font-size:11px;background:rgba(168,85,247,.08);color:#a855f7;">🎭</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.users.toggle', $u) }}" style="display:inline;">
                                                @csrf
                                                <button type="submit" class="ey-btn ey-btn-sm" title="{{ $u->is_active ? 'Хаах' : 'Идэвхжүүлэх' }}" style="font-size:11px;{{ $u->is_active ? 'background:rgba(239,68,68,.08);color:#ef4444;' : 'background:rgba(16,185,129,.08);color:#10b981;' }}">
                                                    {{ $u->is_active ? '🔒' : '🔓' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" style="padding:56px;text-align:center;color:var(--text-3);"><div style="font-size:36px;margin-bottom:10px;">👥</div>Хэрэглэгч олдсонгүй</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="padding:14px 16px;border-top:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:12px;color:var(--text-3);">Нийт {{ $users->total() }} хэрэглэгч</span>
                {{ $users->withQueryString()->links() }}
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    const checkAll = document.getElementById('check-all');
    const bar      = document.getElementById('bulk-bar');
    const countEl  = document.getElementById('bulk-count');

    function updateBar() {
        const n = document.querySelectorAll('.row-check:checked').length;
        bar.style.display = n > 0 ? 'flex' : 'none';
        countEl.textContent = n + ' сонгогдсон';
    }

    checkAll.addEventListener('change', function () {
        document.querySelectorAll('.row-check:not(:disabled)').forEach(c => (c.checked = this.checked));
        updateBar();
    });
    document.querySelectorAll('.row-check').forEach(c => c.addEventListener('change', updateBar));

    window.doBulk = function (action) {
        const msgs = {
            activate: 'Идэвхжүүлэх', deactivate: 'Хаах',
            make_teacher: 'Багш болгох', make_student: 'Суралцагч болгох',
            delete: 'УСТГАХ',
        };
        const n = document.querySelectorAll('.row-check:checked').length;
        if (!n) return;
        if (!confirm(n + ' хэрэглэгчид "' + msgs[action] + '" үйлдэл хийх үү?')) return;
        document.getElementById('bulk-action').value = action;
        document.getElementById('bulk-form').submit();
    };
})();
</script>
@endsection
