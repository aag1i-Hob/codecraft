@extends('layouts.app')
@section('title','Асуулт нийтлэх')
@section('page-title','✏️ Асуулт нийтлэх')

@section('content')
<div style="max-width:680px;margin:0 auto;">
  <div class="card" style="padding:28px;">
    <form method="POST" action="{{ route('forum.store') }}" style="display:flex;flex-direction:column;gap:14px;">
      @csrf
      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Гарчиг *</label>
        <input type="text" name="title" value="{{ old('title') }}" required class="input" placeholder="Асуулт эсвэл хэлэлцэх сэдэв...">
        @error('title')<p style="color:#f87171;font-size:11px;margin-top:4px;">{{ $message }}</p>@enderror
      </div>
      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Хичээл</label>
        <select name="subject_id" class="input">
          <option value="">Сонгоно уу...</option>
          @foreach(\App\Models\Subject::all() as $s)
          <option value="{{ $s->id }}" {{ old('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->icon }} {{ $s->name_mn }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Агуулга *</label>
        <textarea name="body" rows="6" required class="input" placeholder="Дэлгэрэнгүй тайлбарлана уу...">{{ old('body') }}</textarea>
        @error('body')<p style="color:#f87171;font-size:11px;margin-top:4px;">{{ $message }}</p>@enderror
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary" style="padding:12px 24px;">Нийтлэх</button>
        <a href="{{ route('forum.index') }}" class="btn btn-ghost" style="padding:12px 18px;">Буцах</a>
      </div>
    </form>
  </div>
</div>
@endsection
