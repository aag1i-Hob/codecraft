@extends('layouts.teacher')
@section('title', 'Хичээлийн дүн шинжилгээ')
@section('page-title', 'Хичээлийн дүн шинжилгээ')
@section('page-subtitle', 'Хичээл тус бүрийн дундаж оноо')

@section('content')
<div style="padding:24px;max-width:900px;margin:0 auto;">
    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="border-bottom:1px solid var(--border);">
                    <th style="text-align:left;padding:12px 24px;color:var(--text-3);font-weight:500;">Хичээл</th>
                    <th style="text-align:center;padding:12px 24px;color:var(--text-3);font-weight:500;">Шалгалтын тоо</th>
                    <th style="text-align:center;padding:12px 24px;color:var(--text-3);font-weight:500;">Дундаж оноо</th>
                    <th style="padding:12px 24px;width:200px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($subjects as $subject)
                @php $color = $subject->avg_score >= 70 ? '#10b981' : ($subject->avg_score >= 50 ? '#f59e0b' : '#ef4444'); @endphp
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:14px 24px;">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <span style="font-size:20px;">{{ $subject->icon ?? '📚' }}</span>
                            <span style="font-weight:500;color:var(--text);">{{ $subject->name_mn }}</span>
                        </div>
                    </td>
                    <td style="padding:14px 24px;text-align:center;color:var(--text-2);">{{ $subject->exam_count }}</td>
                    <td style="padding:14px 24px;text-align:center;">
                        <span style="font-size:18px;font-weight:700;color:{{ $color }}">{{ $subject->avg_score }}%</span>
                    </td>
                    <td style="padding:14px 24px;">
                        <div style="background:var(--border);border-radius:99px;height:8px;">
                            <div style="background:{{ $color }};height:8px;border-radius:99px;width:{{ $subject->avg_score }}%;"></div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" style="padding:40px;text-align:center;color:var(--text-3);">Мэдээлэл байхгүй.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
