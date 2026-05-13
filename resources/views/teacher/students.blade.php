@extends('layouts.teacher')
@section('title', 'Сурагчдын жагсаалт')
@section('page-title', 'Сурагчдын жагсаалт')
@section('page-subtitle', 'Бүх сурагчдын гүйцэтгэлийн мэдээлэл')

@section('content')
<div style="padding:24px;max-width:1100px;margin:0 auto;">

    <form method="GET" style="display:flex;gap:12px;margin-bottom:20px;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Нэр, имэйлээр хайх..."
               style="flex:1;background:var(--card);border:1px solid var(--border);border-radius:12px;padding:10px 16px;color:var(--text);font-size:13px;outline:none;">
        <select name="grade" style="background:var(--card);border:1px solid var(--border);border-radius:12px;padding:10px 16px;color:var(--text);font-size:13px;">
            <option value="">Бүх анги</option>
            @foreach(range(10,12) as $g)
            <option value="{{ $g }}" @selected(request('grade') == $g)>{{ $g }}-р анги</option>
            @endforeach
        </select>
        <button type="submit" style="background:#6366f1;color:#fff;border:none;border-radius:12px;padding:10px 24px;font-size:13px;font-weight:600;cursor:pointer;">Хайх</button>
    </form>

    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="border-bottom:1px solid var(--border);">
                    <th style="text-align:left;padding:12px 20px;color:var(--text-3);font-weight:500;">Сурагч</th>
                    <th style="text-align:left;padding:12px 20px;color:var(--text-3);font-weight:500;">Анги</th>
                    <th style="text-align:center;padding:12px 20px;color:var(--text-3);font-weight:500;">Шалгалт</th>
                    <th style="text-align:center;padding:12px 20px;color:var(--text-3);font-weight:500;">Дундаж</th>
                    <th style="text-align:center;padding:12px 20px;color:var(--text-3);font-weight:500;">XP</th>
                    <th style="padding:12px 20px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $student)
                @php $avg = round($student->avg_score ?? 0, 1); @endphp
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:12px 20px;">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <img src="{{ $student->avatar_url }}" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                            <div>
                                <p style="margin:0;font-weight:500;color:var(--text);">{{ $student->name }}</p>
                                <p style="margin:2px 0 0;font-size:11px;color:var(--text-3);">{{ $student->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td style="padding:12px 20px;color:var(--text-2);">{{ $student->grade ? $student->grade.'-р анги' : '—' }}</td>
                    <td style="padding:12px 20px;text-align:center;color:var(--text-2);">{{ $student->completed_exams ?? 0 }}</td>
                    <td style="padding:12px 20px;text-align:center;">
                        <span style="font-weight:600;color:{{ $avg >= 70 ? '#10b981' : ($avg >= 50 ? '#f59e0b' : '#ef4444') }}">{{ $avg }}%</span>
                    </td>
                    <td style="padding:12px 20px;text-align:center;color:#8b5cf6;font-weight:600;">{{ number_format($student->xp_points) }}</td>
                    <td style="padding:12px 20px;text-align:right;">
                        <div style="display:flex;align-items:center;justify-content:flex-end;gap:6px;">
                            <a href="{{ route('teacher.students.show', $student) }}" style="color:#6366f1;font-size:12px;font-weight:500;text-decoration:none;padding:5px 10px;border:1px solid rgba(99,102,241,.2);border-radius:7px;">Дэлгэрэнгүй</a>
                            <a href="{{ route('teacher.students.progress', $student) }}" style="color:#10b981;font-size:12px;font-weight:500;text-decoration:none;padding:5px 10px;border:1px solid rgba(16,185,129,.2);border-radius:7px;">📈 Тайлан</a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="padding:40px;text-align:center;color:var(--text-3);">Сурагч олдсонгүй.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div style="padding:16px 20px;border-top:1px solid var(--border);">
            {{ $students->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
