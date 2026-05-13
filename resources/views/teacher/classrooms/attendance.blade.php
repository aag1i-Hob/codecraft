@extends('layouts.teacher')
@section('title','Ирц бүртгэл — ' . $classroom->name)
@section('page-title','📅 ' . $classroom->name . ' — Ирц')
@section('page-subtitle', \Carbon\Carbon::parse($date)->format('Y оны M сарын d') . '-ний ирц')

@section('content')
<div class="ey-stack-lg">

    {{-- ═══ ӨДӨР СОНГОХ ═══ --}}
    <form method="GET" class="card" style="padding:14px 18px;display:flex;gap:10px;align-items:center;">
        <span style="font-size:12px;font-weight:700;color:var(--text-2);">📅 Өдөр:</span>
        <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="ey-input" style="max-width:200px;">
        <a href="{{ route('teacher.classrooms.show', $classroom) }}" class="ey-btn ey-btn-ghost ey-btn-sm" style="margin-left:auto;">← Ангид буцах</a>
    </form>

    {{-- ═══ 14 ӨДРИЙН TREND ═══ --}}
    @if($recentDays->isNotEmpty())
        <div class="card" style="padding:20px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📊 Сүүлийн 14 өдрийн ирц</div>
            <canvas id="attChart" height="100"></canvas>
        </div>
    @endif

    {{-- ═══ ИРЦ БҮРТГЭХ FORM ═══ --}}
    <form method="POST" action="{{ route('teacher.classrooms.attendance.store', $classroom) }}">
        @csrf
        <input type="hidden" name="date" value="{{ $date }}">

        <div class="card" style="overflow:hidden;">
            <div style="padding:14px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <div style="font-size:14px;font-weight:800;color:var(--text);">👥 {{ $students->count() }} сурагчийн ирц</div>
                <div style="display:flex;gap:6px;">
                    <button type="button" onclick="markAll('present')" class="ey-btn ey-btn-sm" style="background:rgba(16,185,129,.1);color:#10b981;">Бүгд ирсэн</button>
                    <button type="button" onclick="markAll('absent')"  class="ey-btn ey-btn-sm" style="background:rgba(239,68,68,.08);color:#ef4444;">Бүгд тасалсан</button>
                </div>
            </div>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--border);background:var(--surface);">
                            <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Сурагч</th>
                            <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;width:340px;">Төлөв</th>
                            <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Тэмдэглэл</th>
                            <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;width:90px;">Ирц %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php
                                $todayStatus = $marks[$student->id] ?? 'present';
                                $stat        = $attendanceStats[$student->id] ?? null;
                                $attendancePct = $stat && $stat->total > 0
                                                 ? round($stat->present / $stat->total * 100)
                                                 : null;
                            @endphp
                            <tr style="border-bottom:1px solid var(--border-light);">
                                <td style="padding:12px 14px;">
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <img src="{{ $student->avatar_url }}" style="width:32px;height:32px;border-radius:50%;flex-shrink:0;" alt="">
                                        <div>
                                            <div style="font-weight:600;color:var(--text);">{{ $student->name }}</div>
                                            <div style="font-size:11px;color:var(--text-3);">{{ $student->grade ?? '' }}{{ $student->grade ? '-р анги' : '' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding:8px 14px;">
                                    <div style="display:flex;gap:4px;justify-content:center;" class="att-buttons" data-uid="{{ $student->id }}">
                                        @foreach([
                                            ['present', '✓ Ирсэн',    '#10b981', 'rgba(16,185,129,.1)'],
                                            ['late',    '⏰ Хоцорсон', '#f59e0b', 'rgba(245,158,11,.1)'],
                                            ['excused', '📝 Чөлөөтэй', '#6366f1', 'rgba(99,102,241,.1)'],
                                            ['absent',  '✕ Тасалсан', '#ef4444', 'rgba(239,68,68,.1)'],
                                        ] as [$val, $label, $color, $bg])
                                            <label style="cursor:pointer;flex:1;">
                                                <input type="radio" name="marks[{{ $student->id }}][status]"
                                                       value="{{ $val }}" @checked($todayStatus === $val) class="att-radio" style="display:none;">
                                                <div class="att-pill"
                                                     style="font-size:11px;font-weight:700;padding:6px 10px;border-radius:6px;text-align:center;
                                                            background:{{ $todayStatus === $val ? $bg : 'transparent' }};
                                                            color:{{ $todayStatus === $val ? $color : 'var(--text-3)' }};
                                                            border:1px solid {{ $todayStatus === $val ? $color . '40' : 'var(--border)' }};">
                                                    {{ $label }}
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </td>
                                <td style="padding:8px 14px;">
                                    <input type="text" name="marks[{{ $student->id }}][note]" placeholder="—"
                                           class="ey-input" style="font-size:12px;padding:6px 10px;width:100%;">
                                </td>
                                <td style="padding:12px 14px;text-align:center;">
                                    @if($attendancePct !== null)
                                        @php
                                            $c = $attendancePct >= 90 ? '#10b981'
                                                : ($attendancePct >= 70 ? '#f59e0b' : '#ef4444');
                                        @endphp
                                        <div style="font-size:14px;font-weight:800;color:{{ $c }};">{{ $attendancePct }}%</div>
                                        <div style="font-size:10px;color:var(--text-3);">{{ $stat->present }}/{{ $stat->total }}</div>
                                    @else
                                        <span style="color:var(--text-3);">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:14px 20px;border-top:1px solid var(--border-light);display:flex;justify-content:flex-end;gap:10px;">
                <button type="submit" class="ey-btn ey-btn-primary">✓ Ирц хадгалах</button>
            </div>
        </div>
    </form>
</div>

<script>
// Radio button visual styling
function refreshPills() {
    document.querySelectorAll('.att-buttons').forEach(group => {
        group.querySelectorAll('label').forEach(label => {
            const radio = label.querySelector('.att-radio');
            const pill = label.querySelector('.att-pill');
            const val = radio.value;
            const colors = {
                present: ['#10b981', 'rgba(16,185,129,.1)'],
                late:    ['#f59e0b', 'rgba(245,158,11,.1)'],
                excused: ['#6366f1', 'rgba(99,102,241,.1)'],
                absent:  ['#ef4444', 'rgba(239,68,68,.1)'],
            };
            const [color, bg] = colors[val];
            if (radio.checked) {
                pill.style.background = bg;
                pill.style.color = color;
                pill.style.borderColor = color + '40';
            } else {
                pill.style.background = 'transparent';
                pill.style.color = 'var(--text-3)';
                pill.style.borderColor = 'var(--border)';
            }
        });
    });
}
document.querySelectorAll('.att-radio').forEach(r => r.addEventListener('change', refreshPills));

function markAll(status) {
    document.querySelectorAll('.att-buttons').forEach(group => {
        const radio = group.querySelector(`input[value="${status}"]`);
        if (radio) radio.checked = true;
    });
    refreshPills();
}
</script>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const days = @json($recentDays);
if (days.length) {
    new Chart(document.getElementById('attChart'), {
        type: 'bar',
        data: {
            labels: days.map(d => new Date(d.date).toLocaleDateString('mn-MN', {month:'short',day:'numeric'})),
            datasets: [
                { label: 'Ирсэн',    data: days.map(d => d.present), backgroundColor: '#10b981', stack: 's' },
                { label: 'Хоцорсон', data: days.map(d => d.late),    backgroundColor: '#f59e0b', stack: 's' },
                { label: 'Тасалсан', data: days.map(d => d.absent),  backgroundColor: '#ef4444', stack: 's' },
            ],
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom', labels: { color: '#94a3b8', boxWidth: 12 } } },
            scales: {
                x: { stacked: true, grid: { display: false }, ticks: { color: 'rgba(180,170,240,0.35)' } },
                y: { stacked: true, grid: { color: 'rgba(99,102,241,0.06)' }, ticks: { color: 'rgba(180,170,240,0.35)' }, beginAtZero: true },
            },
        },
    });
}
</script>
@endpush
@endsection
