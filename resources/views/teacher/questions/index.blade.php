@extends('layouts.teacher')
@section('title', 'Миний асуултууд')
@section('page-title', 'Асуултын сан')
@section('page-subtitle', 'Миний нэмсэн асуултууд')

@section('content')
<div style="padding:24px;max-width:1100px;margin:0 auto;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
        <form method="GET" style="display:flex;gap:10px;flex:1;margin-right:16px;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Асуулт хайх..."
                   style="flex:1;background:var(--card);border:1px solid var(--border);border-radius:10px;padding:9px 14px;color:var(--text);font-size:13px;outline:none;">
            <select name="subject_id" style="background:var(--card);border:1px solid var(--border);border-radius:10px;padding:9px 14px;color:var(--text);font-size:13px;">
                <option value="">Бүх хичээл</option>
                @foreach($subjects as $s)
                <option value="{{ $s->id }}" @selected(request('subject_id') == $s->id)>{{ $s->name_mn }}</option>
                @endforeach
            </select>
            <button type="submit" style="background:#6366f1;color:#fff;border:none;border-radius:10px;padding:9px 20px;font-size:13px;font-weight:600;cursor:pointer;">Хайх</button>
        </form>
        <a href="{{ route('teacher.questions.create') }}" style="background:#10b981;color:#fff;text-decoration:none;border-radius:10px;padding:9px 20px;font-size:13px;font-weight:700;white-space:nowrap;">+ Асуулт нэмэх</a>
    </div>

    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="border-bottom:1px solid var(--border);">
                    <th style="text-align:left;padding:12px 20px;color:var(--text-3);font-weight:500;">Асуулт</th>
                    <th style="text-align:center;padding:12px 20px;color:var(--text-3);font-weight:500;">Хичээл</th>
                    <th style="text-align:center;padding:12px 20px;color:var(--text-3);font-weight:500;">Хүндрэл</th>
                    <th style="padding:12px 20px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($questions as $q)
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:12px 20px;color:var(--text-2);max-width:400px;">
                        <p style="margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $q->body }}</p>
                        @if($q->topic)<p style="margin:2px 0 0;font-size:11px;color:var(--text-3);">{{ $q->topic->name_mn }}</p>@endif
                    </td>
                    <td style="padding:12px 20px;text-align:center;color:var(--text-3);">{{ $q->subject->name_mn ?? '—' }}</td>
                    <td style="padding:12px 20px;text-align:center;">
                        <span style="font-size:11px;padding:2px 8px;border-radius:99px;font-weight:700;
                            {{ $q->difficulty === 'hard' ? 'background:rgba(239,68,68,.1);color:#f87171;' : ($q->difficulty === 'medium' ? 'background:rgba(245,158,11,.1);color:#fbbf24;' : 'background:rgba(16,185,129,.1);color:#34d399;') }}">
                            {{ ['easy'=>'Хялбар','medium'=>'Дунд','hard'=>'Хэцүү'][$q->difficulty] ?? $q->difficulty }}
                        </span>
                    </td>
                    <td style="padding:12px 20px;text-align:right;">
                        <a href="{{ route('teacher.questions.edit', $q) }}" style="color:#6366f1;font-size:12px;font-weight:600;text-decoration:none;margin-right:12px;">Засах</a>
                        <form method="POST" action="{{ route('teacher.questions.destroy', $q) }}" style="display:inline;" onsubmit="return confirm('Устгах уу?')">
                            @csrf @method('DELETE')
                            <button type="submit" style="color:#f87171;font-size:12px;font-weight:600;background:none;border:none;cursor:pointer;">Устгах</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" style="padding:40px;text-align:center;color:var(--text-3);">Асуулт байхгүй байна. <a href="{{ route('teacher.questions.create') }}" style="color:#6366f1;">Нэмэх →</a></td></tr>
                @endforelse
            </tbody>
        </table>
        <div style="padding:14px 20px;border-top:1px solid var(--border);">{{ $questions->withQueryString()->links() }}</div>
    </div>
</div>
@endsection
