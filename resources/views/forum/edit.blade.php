@extends('layouts.app')
@section('title', 'Хэлэлцүүлэг засах')
@section('page-title', 'Хэлэлцүүлэг засах')
@section('page-subtitle', $post->title)

@section('content')
<div style="padding:24px;max-width:800px;margin:0 auto;">
    <div style="background:var(--card);border:1px solid var(--border);border-radius:20px;padding:32px;">
        <form method="POST" action="{{ route('forum.update', $post) }}">
            @csrf
            @method('PATCH')

            <div style="margin-bottom:20px;">
                <label style="display:block;font-size:13px;font-weight:500;color:var(--text-2);margin-bottom:8px;">Гарчиг</label>
                <input type="text" name="title" value="{{ old('title', $post->title) }}" required
                       style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:12px 16px;color:var(--text);font-size:14px;outline:none;box-sizing:border-box;">
                @error('title')<p style="color:#ef4444;font-size:12px;margin:4px 0 0;">{{ $message }}</p>@enderror
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block;font-size:13px;font-weight:500;color:var(--text-2);margin-bottom:8px;">Хичээл (заавал биш)</label>
                <select name="subject_id" style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:12px 16px;color:var(--text);font-size:14px;outline:none;">
                    <option value="">— Сонгох —</option>
                    @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected(old('subject_id', $post->subject_id) == $subject->id)>
                        {{ $subject->icon ?? '' }} {{ $subject->name_mn }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom:24px;">
                <label style="display:block;font-size:13px;font-weight:500;color:var(--text-2);margin-bottom:8px;">Агуулга</label>
                <textarea name="body" rows="8" required
                          style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:12px 16px;color:var(--text);font-size:14px;outline:none;resize:vertical;box-sizing:border-box;">{{ old('body', $post->body) }}</textarea>
                @error('body')<p style="color:#ef4444;font-size:12px;margin:4px 0 0;">{{ $message }}</p>@enderror
            </div>

            <div style="display:flex;align-items:center;gap:12px;">
                <button type="submit" style="background:#6366f1;color:#fff;border:none;border-radius:12px;padding:12px 28px;font-size:14px;font-weight:600;cursor:pointer;">Хадгалах</button>
                <a href="{{ route('forum.show', $post) }}" style="color:var(--text-3);font-size:14px;text-decoration:none;">Цуцлах</a>
            </div>
        </form>
    </div>
</div>
@endsection
