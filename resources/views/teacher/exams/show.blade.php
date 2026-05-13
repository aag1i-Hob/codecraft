@extends('layouts.teacher')
@section('title', $exam->title_mn)
@section('page-title', '📋 ' . $exam->title_mn)

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;max-width:1100px;">

    {{-- Header stats --}}
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;">
        @foreach([
            ['📥','Оролдлого',$stats['total'],'#6366f1'],
            ['📊','Дундаж оноо',$stats['avg'].'%','#10b981'],
            ['🏆','Хамгийн өндөр',$stats['best'].'%','#f59e0b'],
            ['✅','Тэнцсэн',$stats['passed'],'#8b5cf6'],
        ] as [$icon,$label,$val,$color])
        <div class="ey-card" style="padding:18px;text-align:center;">
            <div style="font-size:22px;">{{ $icon }}</div>
            <div style="font-size:20px;font-weight:900;color:{{ $color }};margin-top:6px;">{{ $val }}</div>
            <div style="font-size:11px;color:var(--text-3);margin-top:2px;">{{ $label }}</div>
        </div>
        @endforeach
    </div>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;">

        {{-- Student results table --}}
        <div class="ey-card">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
                <div style="font-size:13px;font-weight:800;color:var(--text);">👥 Сурагчдын үр дүн</div>
                <div style="font-size:11px;color:var(--text-3);">{{ $sessions->count() }} оролдлого</div>
            </div>
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="background:var(--surface);border-bottom:1px solid var(--border);">
                            <th style="padding:9px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Сурагч</th>
                            <th style="padding:9px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Оноо</th>
                            <th style="padding:9px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Зөв/Нийт</th>
                            <th style="padding:9px 16px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Огноо</th>
                            <th style="padding:9px 12px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Үнэлгээ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sessions as $s)
                        <tr style="border-bottom:1px solid var(--border-light);">
                            <td style="padding:10px 16px;">
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <img src="{{ $s->user->avatar_url }}" style="width:28px;height:28px;border-radius:50%;flex-shrink:0;" alt="">
                                    <div>
                                        <div style="font-weight:600;color:var(--text);font-size:12px;">{{ $s->user->name }}</div>
                                        <div style="font-size:10px;color:var(--text-3);">{{ $s->user->school ?? '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td style="padding:10px 12px;text-align:center;">
                                <div style="font-size:15px;font-weight:900;color:{{ $s->percentage>=$exam->passing_score?'#10b981':'#ef4444' }};">{{ $s->percentage }}%</div>
                                @if($s->percentage>=$exam->passing_score)
                                    <div style="font-size:10px;color:#10b981;font-weight:700;">ТЭНЦСЭН</div>
                                @else
                                    <div style="font-size:10px;color:#ef4444;">Тэнцээгүй</div>
                                @endif
                            </td>
                            <td style="padding:10px 12px;text-align:center;color:var(--text-3);">{{ $s->score }}/{{ $s->total_questions }}</td>
                            <td style="padding:10px 16px;text-align:right;font-size:11px;color:var(--text-3);">{{ $s->completed_at?->format('m.d H:i') ?? '' }}</td>
                            <td style="padding:10px 12px;text-align:center;">
                                <button type="button" onclick="openGrading({{ $s->id }}, '{{ addslashes($s->user->name) }}', {{ $s->percentage }})"
                                        class="ey-btn ey-btn-sm" style="font-size:11px;background:rgba(99,102,241,.08);color:#a5b4fc;">
                                    ✏️ Засах
                                </button>
                                @if($s->override)
                                    <div style="font-size:10px;color:#f59e0b;margin-top:3px;">↻ Заасан</div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" style="padding:40px;text-align:center;color:var(--text-3);font-size:13px;">Одоогоор сурагч шалгалт өгөөгүй байна</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Question accuracy + Info --}}
        <div style="display:flex;flex-direction:column;gap:16px;">
            <div class="ey-card" style="padding:18px;">
                <div style="font-size:12px;font-weight:800;color:var(--text);margin-bottom:12px;">ℹ️ Шалгалтын мэдээлэл</div>
                @foreach([
                    ['📚 Хичээл',$exam->subject->name_mn ?? '—'],
                    ['🏫 Анги',$exam->classroom->name ?? 'Тусдаа'],
                    ['⏱ Хугацаа',$exam->duration_minutes.' мин'],
                    ['📝 Асуулт',$exam->total_questions],
                    ['✅ Тэнцэх оноо',$exam->passing_score.'%'],
                    ['📅 Үүсгэсэн',$exam->created_at->format('Y.m.d')],
                ] as [$label,$val])
                <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border-light);">
                    <span style="font-size:12px;color:var(--text-3);">{{ $label }}</span>
                    <span style="font-size:12px;font-weight:600;color:var(--text);">{{ $val }}</span>
                </div>
                @endforeach
            </div>

            <div class="ey-card" style="padding:18px;">
                <div style="font-size:12px;font-weight:800;color:var(--text);margin-bottom:12px;">📊 Асуулт бүрийн зөвшил</div>
                @foreach($questionStats as $i => $qs)
                <div style="margin-bottom:10px;">
                    <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
                        <span style="font-size:11px;color:var(--text-3);">{{ $i+1 }}. {{ Str::limit($qs['question']->body, 30) }}</span>
                        <span style="font-size:11px;font-weight:700;color:{{ ($qs['accuracy']??50) >= 50 ? '#10b981' : '#ef4444' }};">
                            {{ $qs['accuracy'] !== null ? $qs['accuracy'].'%' : '—' }}
                        </span>
                    </div>
                    @if($qs['total'] > 0)
                    <div style="height:4px;background:var(--border);border-radius:2px;overflow:hidden;">
                        <div style="width:{{ $qs['accuracy'] }}%;height:100%;background:{{ $qs['accuracy'] >= 50 ? '#10b981' : '#ef4444' }};border-radius:2px;"></div>
                    </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <div style="display:flex;gap:10px;">
        <a href="{{ route('teacher.exams.edit', $exam) }}" class="ey-btn ey-btn-primary">✏️ Засах</a>
        <form method="POST" action="{{ route('teacher.exams.toggle', $exam) }}">
            @csrf
            <button type="submit" class="ey-btn ey-btn-ghost">{{ $exam->is_active ? '⊘ Идэвхгүй болгох' : '✓ Идэвхжүүлэх' }}</button>
        </form>
        <a href="{{ route('teacher.exams.index') }}" class="ey-btn ey-btn-ghost">← Буцах</a>
        @if(!$sessions->count())
        <form method="POST" action="{{ route('teacher.exams.destroy', $exam) }}" style="margin-left:auto;" onsubmit="return confirm('Устгах уу?')">
            @csrf @method('DELETE')
            <button type="submit" class="ey-btn ey-btn-sm" style="background:rgba(239,68,68,.08);color:#ef4444;">🗑 Устгах</button>
        </form>
        @endif
    </div>
</div>

{{-- ═══ GRADING MODAL ═══ --}}
<div id="grading-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:1000;align-items:center;justify-content:center;padding:20px;">
    <div class="ey-card" style="max-width:520px;width:100%;padding:24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:6px;">📝 Гар үнэлгээ хийх</div>
        <div id="grading-student-name" style="font-size:12px;color:var(--text-3);margin-bottom:18px;"></div>

        <form id="grading-form" method="POST">
            @csrf
            <div class="ey-stack">
                <div>
                    <label class="ey-label">Шинэ оноо (%) *</label>
                    <input type="number" name="adjusted_percentage" id="grade-pct" required min="0" max="100"
                           class="ey-input ey-input-full" style="font-size:18px;font-weight:700;text-align:center;">
                    <div style="font-size:11px;color:var(--text-3);margin-top:4px;">
                        Анхны оноо: <span id="grade-original" style="font-weight:700;"></span>%
                    </div>
                </div>
                <div>
                    <label class="ey-label">Шалтгаан</label>
                    <select name="reason" class="ey-select ey-input-full">
                        <option value="">— Сонгох —</option>
                        <option value="partial_credit">Хагас зөв хариулт</option>
                        <option value="extra_credit">Нэмэлт оноо олгох</option>
                        <option value="cheating_penalty">Хууран мэхэлсний шийтгэл</option>
                        <option value="technical_issue">Техникийн алдаа</option>
                        <option value="other">Бусад</option>
                    </select>
                </div>
                <div>
                    <label class="ey-label">Сэтгэгдэл / тайлбар</label>
                    <textarea name="teacher_comment" rows="3" maxlength="1000" class="ey-input ey-input-full"
                              placeholder="Сурагч руу үлдээх тайлбар (optional)..."></textarea>
                </div>
            </div>
            <div style="margin-top:18px;display:flex;gap:10px;">
                <button type="submit" class="ey-btn ey-btn-primary">✓ Хадгалах</button>
                <button type="button" onclick="closeGrading()" class="ey-btn ey-btn-ghost">Болих</button>
            </div>
        </form>
    </div>
</div>

<script>
function openGrading(sessionId, studentName, currentPct) {
    document.getElementById('grading-student-name').textContent = 'Сурагч: ' + studentName;
    document.getElementById('grade-pct').value = currentPct;
    document.getElementById('grade-original').textContent = currentPct;
    document.getElementById('grading-form').action = '/teacher/exams/sessions/' + sessionId + '/grade';
    document.getElementById('grading-modal').style.display = 'flex';
}
function closeGrading() {
    document.getElementById('grading-modal').style.display = 'none';
}
document.getElementById('grading-modal').addEventListener('click', function (e) {
    if (e.target === this) closeGrading();
});
</script>
@endsection
