@extends('layouts.admin')
@section('title', 'Мэдэгдэл')
@section('page-title', '📢 Мэдэгдлийн систем')
@section('page-subtitle', 'Бүх төрлийн хэрэглэгчид сегментчилсэн мэдэгдэл илгээх')

@section('content')
<div class="ey-stack-lg">

    {{-- ═══ СЕГМЕНТИЙН ХУРААНГУЙ ═══ --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;">
        @php
            $tiles = [
                ['Нийт хэрэглэгч',    $stats['total'],         '#6366f1', '👥'],
                ['Суралцагч',         $stats['students'],      '#3b82f6', '🎓'],
                ['Багш',              $stats['teachers'],      '#10b981', '👨‍🏫'],
                ['Premium',           $stats['premium_users'], '#fbbf24', '💎'],
                ['7 хоног идэвхгүй',  $stats['inactive_7d'],   '#94a3b8', '😴'],
                ['Дундаж < 50%',      $stats['low_score'],     '#ef4444', '📉'],
            ];
        @endphp
        @foreach($tiles as [$lbl, $val, $color, $icon])
            <div class="ey-card" style="padding:14px;border-left:3px solid {{ $color }}40;">
                <div style="font-size:11px;color:var(--text-3);font-weight:700;">{{ $icon }} {{ $lbl }}</div>
                <div style="font-size:22px;font-weight:900;color:{{ $color }};margin-top:4px;">{{ number_format($val) }}</div>
            </div>
        @endforeach
    </div>

    <div style="display:grid;grid-template-columns:1fr 380px;gap:16px;">

        {{-- ═══ ИЛГЭЭХ FORM ═══ --}}
        <div class="ey-card" style="padding:24px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📨 Шинэ мэдэгдэл илгээх</div>

            <form method="POST" action="{{ route('admin.notifications.send') }}" class="ey-stack">
                @csrf

                <div>
                    <label class="ey-label">Сегмент *</label>
                    <select name="segment" id="segment-select" class="ey-select ey-input-full" required onchange="toggleExtra()">
                        <option value="all">📣 Бүх хэрэглэгч ({{ $stats['total'] }})</option>
                        <option value="students">🎓 Суралцагч ({{ $stats['students'] }})</option>
                        <option value="teachers">👨‍🏫 Багш ({{ $stats['teachers'] }})</option>
                        <option value="premium">💎 Premium ({{ $stats['premium_users'] }})</option>
                        <option value="inactive_7d">😴 7 хоног идэвхгүй ({{ $stats['inactive_7d'] }})</option>
                        <option value="low_score">📉 Дундаж <50% ({{ $stats['low_score'] }})</option>
                        <option value="by_subject">📚 Тодорхой хичээлээр</option>
                        <option value="by_grade">🏫 Тодорхой ангиар</option>
                    </select>
                </div>

                <div id="extra-subject" style="display:none;">
                    <label class="ey-label">Хичээл *</label>
                    <select name="subject_id" class="ey-select ey-input-full">
                        <option value="">— Сонгох —</option>
                        @foreach($subjects as $s)
                            <option value="{{ $s->id }}">{{ $s->icon ?? '📚' }} {{ $s->name_mn }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="extra-grade" style="display:none;">
                    <label class="ey-label">Анги *</label>
                    <select name="grade" class="ey-select ey-input-full">
                        <option value="">— Сонгох —</option>
                        @foreach([10,11,12] as $g)
                            <option value="{{ $g }}">{{ $g }}-р анги</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="ey-label">Гарчиг * <span style="font-weight:400;color:var(--text-3);">(100 тэмдэгт хүртэл)</span></label>
                    <input type="text" name="title" maxlength="100" required class="ey-input ey-input-full" placeholder="Жишээ: Шинэ ЭЕШ хувилбар нээгдлээ!">
                </div>

                <div>
                    <label class="ey-label">Зурвас * <span style="font-weight:400;color:var(--text-3);">(500 тэмдэгт хүртэл)</span></label>
                    <textarea name="message" rows="4" maxlength="500" required class="ey-input ey-input-full" placeholder="Дэлгэрэнгүй мэдээлэл оруулна уу..."></textarea>
                </div>

                <div style="display:flex;gap:10px;margin-top:8px;">
                    <button type="submit" class="ey-btn ey-btn-primary" onclick="return confirm('Энэ сегментэд мэдэгдэл илгээх үү?')">📤 Илгээх</button>
                    <button type="reset"  class="ey-btn ey-btn-ghost">Цэвэрлэх</button>
                </div>
            </form>
        </div>

        {{-- ═══ СҮҮЛИЙН МЭДЭГДЭЛ ═══ --}}
        <div class="ey-card" style="overflow:hidden;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:14px;font-weight:800;color:var(--text);">
                📋 Сүүлд илгээсэн
            </div>
            <div style="max-height:560px;overflow-y:auto;">
                @forelse($recent as $n)
                    <div style="padding:12px 20px;border-bottom:1px solid var(--border-light);">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                            <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:99px;background:rgba(99,102,241,.1);color:#a5b4fc;text-transform:uppercase;">
                                {{ $n->segment }}
                            </span>
                            <form method="POST" action="{{ route('admin.notifications.destroy', $n->id) }}" style="margin:0;" onsubmit="return confirm('Устгах уу?')">
                                @csrf @method('DELETE')
                                <button type="submit" style="background:none;border:none;color:var(--text-3);cursor:pointer;font-size:11px;">🗑</button>
                            </form>
                        </div>
                        <div style="font-size:13px;font-weight:700;color:var(--text);margin-top:4px;">{{ $n->title }}</div>
                        <div style="font-size:11px;color:var(--text-3);margin-top:2px;line-height:1.4;">{{ Str::limit($n->message, 80) }}</div>
                        <div style="font-size:10px;color:var(--text-3);margin-top:4px;">{{ \Carbon\Carbon::parse($n->created_at)->diffForHumans() }}</div>
                    </div>
                @empty
                    <div style="padding:32px;text-align:center;color:var(--text-3);font-size:13px;">Илгээсэн мэдэгдэл байхгүй</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
function toggleExtra() {
    const v = document.getElementById('segment-select').value;
    document.getElementById('extra-subject').style.display = v === 'by_subject' ? 'block' : 'none';
    document.getElementById('extra-grade').style.display   = v === 'by_grade'   ? 'block' : 'none';
}
</script>
@endsection
