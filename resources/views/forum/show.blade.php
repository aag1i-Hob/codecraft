@extends('layouts.app')
@section('title', $post->title)
@section('page-title', $post->title)

@section('content')
<div style="max-width:780px;margin:0 auto;display:flex;flex-direction:column;gap:16px;">

  {{-- Main post --}}
  <div class="card" style="padding:24px;">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
      @if($post->subject)
      <span style="font-size:12px;font-weight:700;padding:3px 10px;border-radius:99px;background:{{ $post->subject->color ?? '#6366f1' }}15;color:{{ $post->subject->color ?? '#6366f1' }};">{{ $post->subject->icon }} {{ $post->subject->name_mn }}</span>
      @endif
      <span style="font-size:12px;color:var(--text-3);">{{ $post->created_at->diffForHumans() }}</span>
    </div>
    <h1 style="font-size:20px;font-weight:900;color:var(--text);margin-bottom:14px;line-height:1.4;">{{ $post->title }}</h1>
    <div style="font-size:14px;color:var(--text-2);line-height:1.75;margin-bottom:16px;">{{ $post->body }}</div>
    <div style="display:flex;align-items:center;gap:10px;padding-top:14px;border-top:1px solid var(--border);">
      <img src="{{ $post->user->avatar_url }}" style="width:32px;height:32px;border-radius:8px;" alt="">
      <div>
        <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $post->user->name }}</div>
        <div style="font-size:11px;color:var(--text-3);">{{ $post->created_at->format('Y.m.d H:i') }}</div>
      </div>
      <span style="margin-left:auto;font-size:12px;color:var(--text-3);">💬 {{ $post->replies->count() }} · 👁 {{ $post->views }}</span>
    </div>
  </div>

  {{-- Replies --}}
  @if($post->replies->isNotEmpty())
  <div style="display:flex;flex-direction:column;gap:10px;">
    @foreach($post->replies as $reply)
    <div class="card" style="padding:18px;{{ $reply->user_id === $post->user_id ? 'border-color:rgba(99,102,241,0.2);background:rgba(99,102,241,0.03);' : '' }}">
      <div style="display:flex;align-items:flex-start;gap:10px;">
        <img src="{{ $reply->user->avatar_url }}" style="width:32px;height:32px;border-radius:8px;flex-shrink:0;" alt="">
        <div style="flex:1;">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
            <span style="font-size:13px;font-weight:700;color:var(--text);">{{ $reply->user->name }}</span>
            @if($reply->user_id === $post->user_id)
            <span style="font-size:10px;font-weight:700;color:#818cf8;background:rgba(99,102,241,0.1);padding:2px 7px;border-radius:99px;">Нийтлэгч</span>
            @endif
            <span style="font-size:11px;color:var(--text-3);">{{ $reply->created_at->diffForHumans() }}</span>
          </div>
          <div style="font-size:13px;color:var(--text-2);line-height:1.65;">{{ $reply->body }}</div>
        </div>
      </div>
    </div>
    @endforeach
  </div>
  @endif

  {{-- Reply form --}}
  @if(!$post->is_locked)
  <div class="card" style="padding:22px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">💬 Хариулт бичих</div>
    <form method="POST" action="{{ route('forum.reply', $post) }}" style="display:flex;flex-direction:column;gap:12px;">
      @csrf
      <textarea name="body" rows="4" required class="input" placeholder="Хариултаа бичнэ үү...">{{ old('body') }}</textarea>
      @error('body')<p style="color:#f87171;font-size:11px;">{{ $message }}</p>@enderror
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary" style="padding:11px 22px;">Нийтлэх</button>
        <a href="{{ route('forum.index') }}" class="btn btn-ghost" style="padding:11px 16px;">← Буцах</a>
      </div>
    </form>
  </div>
  @else
  <div style="text-align:center;padding:20px;background:rgba(239,68,68,0.06);border:1px solid rgba(239,68,68,0.15);border-radius:12px;font-size:13px;color:#f87171;">🔒 Энэ хэлэлцүүлэг хаагдсан байна</div>
  @endif

</div>
@endsection
