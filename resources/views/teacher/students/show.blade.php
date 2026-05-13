@extends('layouts.teacher')
@section('title', $user->name . ' — дэлгэрэнгүй')
@section('page-title', $user->name)
@section('page-subtitle', 'Сурагчийн гүйцэтгэлийн дэлгэрэнгүй мэдээлэл')

@section('content')
<div style="padding:24px;max-width:1100px;margin:0 auto;">
    <a href="{{ route('teacher.students.index') }}" style="display:inline-flex;align-items:center;gap:6px;color:var(--text-3);font-size:13px;text-decoration:none;margin-bottom:20px;">← Буцах</a>

    <div style="display:grid;grid-template-columns:260px 1fr 1fr;gap:20px;margin-bottom:24px;">
        {{-- Profile --}}
        <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:24px;text-align:center;">
            <img src="{{ $user->avatar_url }}" style="width:72px;height:72px;border-radius:50%;margin:0 auto 12px;display:block;object-fit:cover;">
            <h3 style="font-size:15px;font-weight:600;color:var(--text);margin:0 0 4px;">{{ $user->name }}</h3>
            <p style="font-size:12px;color:var(--text-3);margin:0 0 16px;">{{ $user->email }}</p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div style="background:rgba(99,102,241,.08);border-radius:10px;padding:10px;">
                    <p style="font-size:20px;font-weight:700;color:#6366f1;margin:0;">{{ $user->level }}</p>
                    <p style="font-size:10px;color:#6366f1;margin:2px 0 0;">Level</p>
                </div>
                <div style="background:rgba(139,92,246,.08);border-radius:10px;padding:10px;">
                    <p style="font-size:20px;font-weight:700;color:#8b5cf6;margin:0;">{{ number_format($user->xp_points) }}</p>
                    <p style="font-size:10px;color:#8b5cf6;margin:2px 0 0;">XP</p>
                </div>
                <div style="background:rgba(16,185,129,.08);border-radius:10px;padding:10px;">
                    <p style="font-size:20px;font-weight:700;color:#10b981;margin:0;">{{ $user->average_score }}%</p>
                    <p style="font-size:10px;color:#10b981;margin:2px 0 0;">Дундаж</p>
                </div>
                <div style="background:rgba(245,158,11,.08);border-radius:10px;padding:10px;">
                    <p style="font-size:20px;font-weight:700;color:#f59e0b;margin:0;">{{ $user->completed_exams_count }}</p>
                    <p style="font-size:10px;color:#f59e0b;margin:2px 0 0;">Шалгалт</p>
                </div>
            </div>
        </div>

        {{-- AI Report (premium only) --}}
        @if(auth()->user()->isPremium())
        <div style="background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.2);border-radius:16px;padding:20px;grid-column:span 3;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <p style="margin:0;font-size:14px;font-weight:700;color:var(--text);">✨ AI тайлан үүсгэх</p>
                <p style="margin:4px 0 0;font-size:12px;color:var(--text-3);">Сурагчийн гүйцэтгэлд үндэслэн AI тайлан гаргах</p>
            </div>
            <button onclick="genReport()" style="background:#6366f1;color:#fff;border:none;border-radius:10px;padding:10px 22px;font-size:13px;font-weight:700;cursor:pointer;">AI тайлан</button>
        </div>
        <div id="ai-report-box" style="display:none;background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;grid-column:span 3;">
            <p style="margin:0 0 8px;font-size:13px;font-weight:700;color:var(--text);">📋 AI тайлан</p>
            <p id="ai-report-text" style="margin:0;font-size:13px;color:var(--text-2);line-height:1.7;white-space:pre-wrap;"></p>
        </div>
        <script>
        async function genReport(){
            const btn = event.target; btn.textContent='Үүсгэж байна...'; btn.disabled=true;
            const res = await fetch('{{ route("teacher.ai.student-report", $user) }}', {
                method:'POST', headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'}
            });
            const data = await res.json();
            btn.textContent='AI тайлан'; btn.disabled=false;
            document.getElementById('ai-report-box').style.display='block';
            document.getElementById('ai-report-text').textContent = data.report || data.message;
        }
        </script>
        @endif

    {{-- Weak topics --}}
        <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:24px;">
            <h3 style="font-size:14px;font-weight:600;color:var(--text);margin:0 0 16px;">Сул сэдвүүд</h3>
            @forelse($weakTopics as $wt)
            <div style="margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
                    <span style="color:var(--text-2);">{{ $wt->topic->name_mn ?? '—' }}</span>
                    <span style="font-weight:600;color:{{ $wt->accuracy_rate < 40 ? '#ef4444' : '#f59e0b' }}">{{ $wt->accuracy_rate }}%</span>
                </div>
                <div style="background:var(--border);border-radius:99px;height:5px;">
                    <div style="background:{{ $wt->accuracy_rate < 40 ? '#ef4444' : '#f59e0b' }};height:5px;border-radius:99px;width:{{ $wt->accuracy_rate }}%;"></div>
                </div>
            </div>
            @empty
            <p style="font-size:13px;color:var(--text-3);">Сул сэдэв байхгүй 🎉</p>
            @endforelse
        </div>

        {{-- Subject stats --}}
        <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:24px;">
            <h3 style="font-size:14px;font-weight:600;color:var(--text);margin:0 0 16px;">Хичээлийн дундаж</h3>
            @forelse($subjectStats as $ss)
            <div style="margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
                    <span style="color:var(--text-2);">{{ $ss->name_mn }}</span>
                    <span style="font-weight:600;color:#6366f1;">{{ round($ss->avg_score) }}%</span>
                </div>
                <div style="background:var(--border);border-radius:99px;height:5px;">
                    <div style="background:#6366f1;height:5px;border-radius:99px;width:{{ $ss->avg_score }}%;"></div>
                </div>
                <p style="font-size:10px;color:var(--text-3);margin:2px 0 0;">{{ $ss->total }} шалгалт</p>
            </div>
            @empty
            <p style="font-size:13px;color:var(--text-3);">Мэдээлэл байхгүй.</p>
            @endforelse
        </div>
    </div>

    {{-- Recent exams --}}
    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;">
        <div style="padding:16px 24px;border-bottom:1px solid var(--border);">
            <h3 style="font-size:14px;font-weight:600;color:var(--text);margin:0;">Сүүлийн шалгалтууд</h3>
        </div>
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="border-bottom:1px solid var(--border);">
                    <th style="text-align:left;padding:10px 24px;color:var(--text-3);font-weight:500;">Шалгалт</th>
                    <th style="text-align:left;padding:10px 24px;color:var(--text-3);font-weight:500;">Хичээл</th>
                    <th style="text-align:center;padding:10px 24px;color:var(--text-3);font-weight:500;">Оноо</th>
                    <th style="text-align:right;padding:10px 24px;color:var(--text-3);font-weight:500;">Огноо</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentSessions as $session)
                @php $pct = round($session->percentage); @endphp
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:10px 24px;color:var(--text-2);">{{ $session->exam->title ?? '—' }}</td>
                    <td style="padding:10px 24px;color:var(--text-3);">{{ $session->exam->subject->name_mn ?? '—' }}</td>
                    <td style="padding:10px 24px;text-align:center;">
                        <span style="font-weight:600;color:{{ $pct >= 70 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444') }}">{{ $pct }}%</span>
                    </td>
                    <td style="padding:10px 24px;text-align:right;color:var(--text-3);">{{ $session->created_at->format('Y.m.d') }}</td>
                </tr>
                @empty
                <tr><td colspan="4" style="padding:32px;text-align:center;color:var(--text-3);">Шалгалт байхгүй.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Quick actions --}}
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:4px;">
        <a href="{{ route('teacher.students.progress', $user) }}" class="ey-btn ey-btn-primary ey-btn-sm">📈 Ахиц дэвшлийн тайлан</a>
        <button onclick="document.getElementById('parent-modal').style.display='flex'" class="ey-btn ey-btn-ghost ey-btn-sm">📧 Эцэг эхэд тайлан илгээх</button>
        <a href="{{ route('teacher.students.index') }}" class="ey-btn ey-btn-ghost ey-btn-sm">← Буцах</a>
    </div>
</div>

{{-- Parent report modal --}}
<div id="parent-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;align-items:center;justify-content:center;padding:24px;"
     onclick="if(event.target===this)this.style.display='none'">
    <div style="background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:28px;max-width:460px;width:100%;">
        <div style="font-size:15px;font-weight:800;color:var(--text);margin-bottom:4px;">📧 Эцэг эхэд тайлан илгээх</div>
        <div style="font-size:12px;color:var(--text-3);margin-bottom:18px;">{{ $user->name }}-ийн суралцах явцын тайланг эцэг эхийн и-мэйл рүү илгээнэ</div>
        <form method="POST" action="{{ route('teacher.students.parent-report', $user) }}">
            @csrf
            <div class="ey-stack">
                <div>
                    <label class="ey-label">Эцэг эхийн и-мэйл *</label>
                    <input type="email" name="parent_email" required placeholder="parent@example.com" class="ey-input ey-input-full">
                </div>
                <div>
                    <label class="ey-label">Тайлангийн хугацаа</label>
                    <select name="period_days" class="ey-select ey-input-full">
                        <option value="7">Сүүлийн 7 хоног</option>
                        <option value="30" selected>Сүүлийн 30 хоног</option>
                        <option value="90">Сүүлийн 3 сар</option>
                    </select>
                </div>
                <div>
                    <label class="ey-label">Нэмэлт тайлбар</label>
                    <textarea name="notes" rows="3" placeholder="Эцэг эхэд дамжуулах нэмэлт мэдэгдэл..."
                              style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:10px;color:var(--text);font-size:13px;resize:vertical;box-sizing:border-box;outline:none;font-family:inherit;"></textarea>
                </div>
                <div style="display:flex;gap:10px;">
                    <button type="submit" class="ey-btn ey-btn-primary" style="flex:1;">📧 Илгээх</button>
                    <button type="button" onclick="document.getElementById('parent-modal').style.display='none'" class="ey-btn ey-btn-ghost">Болих</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
