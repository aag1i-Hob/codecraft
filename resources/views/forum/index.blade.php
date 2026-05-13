@extends('layouts.app')
@section('title', 'Хэлэлцүүлэг')
@section('page-title', '💬 Хэлэлцүүлэг')

@section('content')

<div style="display:grid;grid-template-columns:1fr 250px;gap:20px;align-items:start;">
<div>
    {{-- Header --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;gap:12px;">
        <form method="GET" style="flex:1;">
            <div class="ey-input-icon-wrap">
                <span class="ey-input-icon">🔍</span>
                <input type="text" name="q" value="{{ request('q') }}" class="ey-input" placeholder="Хэлэлцүүлэг хайх...">
            </div>
        </form>
        <a href="{{ route('forum.create') }}" class="ey-btn ey-btn-primary" style="flex-shrink:0;">✏️ Нийтлэх</a>
    </div>

    {{-- Posts --}}
    <div class="ey-stack">
        @forelse($posts as $post)
        <a href="{{ route('forum.show', $post) }}" class="ey-forum-item {{ $post->is_pinned ? 'ey-forum-pinned' : '' }}">
            <div style="display:flex;align-items:flex-start;gap:12px;">
                <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));display:flex;align-items:center;justify-content:center;font-family:var(--font-heading);font-weight:700;font-size:13px;color:#fff;flex-shrink:0;">{{ substr($post->user->name, 0, 1) }}</div>
                <div style="flex:1;min-width:0;">
                    <div style="display:flex;align-items:center;gap:7px;margin-bottom:5px;flex-wrap:wrap;">
                        @if($post->is_pinned) <span class="ey-badge ey-badge-gold">📌 Тогтоосон</span> @endif
                        @if($post->subject) <span class="ey-badge ey-badge-accent">{{ $post->subject->name_mn ?? $post->subject->name }}</span> @endif
                        @if($post->is_locked) <span class="ey-badge ey-badge-red">🔒 Хаагдсан</span> @endif
                    </div>
                    <div style="font-family:var(--font-heading);font-size:14px;font-weight:700;color:var(--brand);margin-bottom:4px;" class="ey-truncate">{{ $post->title }}</div>
                    <div style="font-size:12.5px;color:var(--text-3);" class="ey-truncate">{{ Str::limit(strip_tags($post->body), 110) }}</div>
                    <div style="display:flex;align-items:center;gap:12px;margin-top:9px;font-size:11px;color:var(--text-muted);">
                        <span style="font-weight:500;color:var(--text-3);">{{ $post->user->name }}</span>
                        <span>💬 {{ $post->replies->count() }} хариулт</span>
                        <span>👁 {{ $post->views }}</span>
                        <span>{{ $post->created_at->diffForHumans() }}</span>
                    </div>
                </div>
            </div>
        </a>
        @empty
        <div class="ey-card">
            <div class="ey-card-body" style="text-align:center;padding:56px;">
                <div style="font-size:48px;margin-bottom:14px;">💬</div>
                <div style="font-family:var(--font-heading);font-size:18px;color:var(--brand);margin-bottom:8px;">Хэлэлцүүлэг байхгүй байна</div>
                <a href="{{ route('forum.create') }}" class="ey-btn ey-btn-primary" style="margin-top:4px;display:inline-flex;">Анхны хэлэлцүүлэг нийтлэх</a>
            </div>
        </div>
        @endforelse
    </div>

    <div style="display:flex;justify-content:center;margin-top:20px;">{{ $posts->withQueryString()->links() }}</div>
</div>

{{-- Sidebar --}}
<div style="position:sticky;top:78px;" class="ey-stack-md">
    <div class="ey-card">
        <div class="ey-card-header"><span class="ey-card-title">Хичээлээр шүүх</span></div>
        <div style="padding:6px;">
            <a href="{{ route('forum.index') }}"
               style="display:block;padding:8px 12px;font-size:13px;color:{{ !request('subject') ? 'var(--accent)' : 'var(--text-2)' }};text-decoration:none;border-radius:var(--radius-sm);background:{{ !request('subject') ? 'var(--accent-light)' : 'transparent' }};font-weight:{{ !request('subject') ? '700' : '500' }};margin-bottom:2px;">
                Бүгд
            </a>
            @foreach($subjects as $subj)
            <a href="{{ route('forum.index', ['subject' => $subj->id]) }}"
               style="display:block;padding:8px 12px;font-size:13px;color:{{ request('subject') == $subj->id ? 'var(--accent)' : 'var(--text-2)' }};text-decoration:none;border-radius:var(--radius-sm);background:{{ request('subject') == $subj->id ? 'var(--accent-light)' : 'transparent' }};font-weight:{{ request('subject') == $subj->id ? '700' : '500' }};margin-bottom:2px;">
                {{ $subj->name_mn ?? $subj->name }}
            </a>
            @endforeach
        </div>
    </div>

    <div class="ey-card">
        <div class="ey-card-header"><span class="ey-card-title">Форумын дүрэм</span></div>
        <div class="ey-card-body ey-stack-md">
            @foreach([
                ['✅','Зөв мэдээлэл хуваалцах'],
                ['🤝','Бусдыг хүндэтгэх'],
                ['📚','Хичээлтэй холбоотой байх'],
                ['🚫','Спам бүү илгээх'],
            ] as [$icon,$rule])
            <div style="display:flex;align-items:flex-start;gap:9px;font-size:12.5px;color:var(--text-2);">
                <span style="font-size:14px;flex-shrink:0;">{{ $icon }}</span>
                <span>{{ $rule }}</span>
            </div>
            @endforeach
        </div>
    </div>

    <a href="{{ route('forum.create') }}" class="ey-btn ey-btn-primary ey-btn-full">✏️ Шинэ хэлэлцүүлэг</a>
</div>
</div>

@endsection
