@extends('layouts.admin')
@section('title', isset($lesson) ? 'Хичээл засах' : 'Хичээл нэмэх')
@section('page-title', isset($lesson) ? '✏️ Хичээл засах' : '➕ Хичээл нэмэх')

@section('content')
<div style="max-width:700px;margin:0 auto;">
<div class="card" style="padding:28px;">
  <form method="POST" action="{{ isset($lesson) ? route('admin.lessons.update', $lesson) : route('admin.lessons.store') }}" enctype="multipart/form-data">
    @csrf
    @if(isset($lesson)) @method('PUT') @endif

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
      <div>
        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Монгол гарчиг *</label>
        <input type="text" name="title_mn" value="{{ old('title_mn', $lesson->title_mn ?? '') }}" required class="input" placeholder="Математик - Тэгшитгэл">
      </div>
      <div>
        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Англи гарчиг</label>
        <input type="text" name="title" value="{{ old('title', $lesson->title ?? '') }}" class="input" placeholder="Mathematics - Equations">
      </div>
    </div>

    <div style="margin-bottom:16px;">
      <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Тайлбар</label>
      <textarea name="description" rows="3" class="input" placeholder="Хичээлийн товч тайлбар...">{{ old('description', $lesson->description ?? '') }}</textarea>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
      <div>
        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Хичээл *</label>
        <select name="subject_id" required class="input">
          <option value="">Сонгоно уу...</option>
          @foreach($subjects as $s)
          <option value="{{ $s->id }}" {{ old('subject_id', $lesson->subject_id ?? '') == $s->id ? 'selected' : '' }}>{{ $s->icon }} {{ $s->name_mn }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Сэдэв</label>
        <select name="topic_id" class="input">
          <option value="">Сонгоно уу...</option>
          @foreach($topics as $t)
          <option value="{{ $t->id }}" {{ old('topic_id', $lesson->topic_id ?? '') == $t->id ? 'selected' : '' }}>{{ $t->name_mn }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
      <div>
        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Төрөл *</label>
        <select name="type" required class="input" id="type-select" onchange="toggleFields()">
          <option value="video" {{ old('type', $lesson->type ?? 'video') === 'video' ? 'selected' : '' }}>🎬 Видео</option>
          <option value="pdf" {{ old('type', $lesson->type ?? '') === 'pdf' ? 'selected' : '' }}>📄 PDF</option>
        </select>
      </div>
      <div>
        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Хугацаа (мин)</label>
        <input type="number" name="duration_minutes" value="{{ old('duration_minutes', $lesson->duration_minutes ?? '') }}" class="input" placeholder="45">
      </div>
    </div>

    {{-- Video URL --}}
    <div id="video-field" style="margin-bottom:16px;">
      <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">YouTube / Видео URL</label>
      <input type="url" name="video_url" value="{{ old('video_url', $lesson->video_url ?? '') }}" class="input" placeholder="https://youtube.com/watch?v=...">
    </div>

    {{-- File upload --}}
    <div id="file-field" style="margin-bottom:16px;display:none;">
      <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">PDF файл</label>
      <input type="file" name="file" accept=".pdf" class="input" style="file:bg-indigo-600 file:text-white file:rounded-lg file:border-0 file:px-3 file:py-1 file:mr-3 file:font-bold file:cursor-pointer">
      @if(isset($lesson) && $lesson->file_path)
      <div style="margin-top:6px;font-size:12px;color:#818cf8;">Одоогийн: {{ basename($lesson->file_path) }}</div>
      @endif
    </div>

    <div style="display:flex;gap:16px;margin-bottom:20px;">
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
        <input type="checkbox" name="is_premium" value="1" {{ old('is_premium', $lesson->is_premium ?? false) ? 'checked' : '' }} style="width:16px;height:16px;accent-color:#6366f1;">
        <span style="font-size:14px;color:var(--text-2);font-weight:600;">👑 Premium хичээл</span>
      </label>
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $lesson->is_active ?? true) ? 'checked' : '' }} style="width:16px;height:16px;accent-color:#6366f1;">
        <span style="font-size:14px;color:var(--text-2);font-weight:600;">✅ Идэвхтэй</span>
      </label>
    </div>

    <div style="display:flex;gap:10px;">
      <button type="submit" class="btn btn-primary" style="padding:12px 28px;">{{ isset($lesson) ? 'Хадгалах' : 'Нэмэх' }}</button>
      <a href="{{ route('admin.lessons.index') }}" class="btn btn-ghost" style="padding:12px 20px;">Буцах</a>
    </div>
  </form>
</div>
</div>
@endsection

@push('scripts')
<script>
function toggleFields() {
  const t = document.getElementById('type-select').value;
  document.getElementById('video-field').style.display = t==='video' ? 'block' : 'none';
  document.getElementById('file-field').style.display = t==='pdf' ? 'block' : 'none';
}
toggleFields();
</script>
@endpush
