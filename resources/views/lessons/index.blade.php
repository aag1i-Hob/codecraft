@extends('layouts.app')
@section('title', 'Хичээлүүд')
@section('page-title', 'Хичээлүүд')

@section('content')

<div style="display:grid;grid-template-columns:220px 1fr;gap:20px;align-items:start;">

    {{-- Subject sidebar --}}
    <div style="position:sticky;top:78px;">
        <div class="ey-card">
            <div class="ey-card-header"><span class="ey-card-title">Хичээлүүд</span></div>
            <div style="display:flex;flex-direction:column;padding:6px;">
                <a href="{{ route('lessons.index') }}"
                   style="padding:9px 12px;font-size:13px;font-weight:{{ !request('subject_id') ? '700' : '500' }};color:{{ !request('subject_id') ? 'var(--accent)' : 'var(--text-2)' }};text-decoration:none;border-radius:var(--radius-sm);background:{{ !request('subject_id') ? 'var(--accent-light)' : 'transparent' }};margin-bottom:2px;transition:all var(--t);">
                    Бүгд
                </a>
                @foreach($subjects as $subj)
                <a href="{{ route('lessons.index', ['subject_id' => $subj->id]) }}"
                   style="padding:9px 12px;font-size:13px;font-weight:{{ request('subject_id') == $subj->id ? '700' : '500' }};color:{{ request('subject_id') == $subj->id ? 'var(--accent)' : 'var(--text-2)' }};text-decoration:none;border-radius:var(--radius-sm);background:{{ request('subject_id') == $subj->id ? 'var(--accent-light)' : 'transparent' }};margin-bottom:2px;display:flex;align-items:center;justify-content:space-between;transition:all var(--t);">
                    {{ $subj->name_mn ?? $subj->name }}
                    <span style="font-size:10px;color:var(--text-muted);font-weight:500;">{{ $subj->lessons_count }}</span>
                </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Lessons --}}
    <div>
        <div style="display:flex;flex-direction:column;gap:8px;">
            @forelse($lessons as $lesson)
            @php $isPremLocked = $lesson->is_premium && !auth()->user()->isPremium(); @endphp
            <a href="{{ $isPremLocked ? route('premium.index') : route('lessons.show', $lesson) }}"
               class="ey-card ey-card-hover"
               style="text-decoration:none;display:block;{{ $isPremLocked ? 'opacity:.72;' : '' }}">
                <div class="ey-card-body" style="display:flex;align-items:center;gap:14px;">
                    <div style="width:48px;height:48px;border-radius:var(--radius-md);background:{{ $lesson->subject->color ?? 'var(--accent)' }}18;display:flex;align-items:center;justify-content:center;font-size:21px;flex-shrink:0;border:1px solid {{ $lesson->subject->color ?? 'var(--accent)' }}22;">
                        {{ $lesson->subject->icon ?? '📖' }}
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">
                            <div style="font-family:var(--font-heading);font-size:14px;font-weight:700;color:var(--brand);" class="ey-truncate">{{ $lesson->title_mn ?? $lesson->title }}</div>
                            @if($lesson->is_premium) <span class="ey-badge ey-badge-premium">⭐ PRO</span> @endif
                            @if($lesson->type === 'video') <span class="ey-badge ey-badge-accent">▶ Видео</span> @endif
                        </div>
                        <div style="font-size:12px;color:var(--text-3);">{{ $lesson->subject->name_mn ?? '' }} @if($lesson->topic) · {{ $lesson->topic->name_mn }} @endif</div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:3px;">👁 {{ $lesson->views ?? 0 }} үзсэн</div>
                    </div>
                    <div style="flex-shrink:0;color:var(--text-muted);font-size:13px;">→</div>
                </div>
            </a>
            @empty
            <div class="ey-card">
                <div class="ey-card-body" style="text-align:center;padding:56px;">
                    <div style="font-size:48px;margin-bottom:14px;">📭</div>
                    <div style="font-family:var(--font-heading);font-size:18px;color:var(--brand);">Хичээл байхгүй байна</div>
                </div>
            </div>
            @endforelse
        </div>
        <div style="display:flex;justify-content:center;margin-top:20px;">{{ $lessons->withQueryString()->links() }}</div>
    </div>
</div>

@endsection
