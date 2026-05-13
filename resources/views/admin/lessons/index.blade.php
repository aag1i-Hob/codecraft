@extends('layouts.admin')
@section('title','Хичээлүүд')
@section('page-title','🎬 Хичээлийн удирдлага')

@section('content')
<div style="display:flex;flex-direction:column;gap:16px;">

  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;">
      <select name="subject_id" onchange="this.form.submit()" class="input" style="width:auto;">
        <option value="">Бүх хичээл</option>
        @foreach($subjects as $s)
        <option value="{{ $s->id }}" {{ request('subject_id')==$s->id?'selected':'' }}>{{ $s->name_mn }}</option>
        @endforeach
      </select>
      <select name="type" onchange="this.form.submit()" class="input" style="width:auto;">
        <option value="">Бүх төрөл</option>
        <option value="video" {{ request('type')==='video'?'selected':'' }}>🎬 Видео</option>
        <option value="pdf" {{ request('type')==='pdf'?'selected':'' }}>📄 PDF</option>
      </select>
    </form>
    <a href="{{ route('admin.lessons.create') }}" class="btn btn-primary">➕ Хичээл нэмэх</a>
  </div>

  <div class="card" style="overflow:hidden;">
    <table style="width:100%;border-collapse:collapse;">
      <thead>
        <tr style="background:var(--surface-2);border-bottom:1px solid var(--border);">
          @foreach(['Гарчиг','Хичээл','Төрөл','Premium','Хандалт','Үйлдэл'] as $h)
          <th style="padding:12px 16px;font-size:11px;font-weight:800;color:var(--text-3);text-transform:uppercase;text-align:left;">{{ $h }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse($lessons as $l)
        <tr class="table-row" style="border-bottom:1px solid var(--border);">
          <td style="padding:13px 16px;">
            <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $l->title_mn ?: $l->title }}</div>
            @if($l->topic)<div style="font-size:11px;color:var(--text-3);margin-top:2px;">{{ $l->topic->name_mn }}</div>@endif
          </td>
          <td style="padding:13px 16px;font-size:13px;color:var(--text-2);">{{ $l->subject->icon }} {{ $l->subject->name_mn }}</td>
          <td style="padding:13px 16px;">
            <span style="font-size:12px;font-weight:700;padding:3px 10px;border-radius:99px;{{ $l->type==='video' ? 'background:rgba(99,102,241,0.1);color:#a5b4fc;' : 'background:rgba(59,130,246,0.1);color:#60a5fa;' }}">
              {{ $l->type==='video' ? '🎬 Видео' : '📄 PDF' }}
            </span>
          </td>
          <td style="padding:13px 16px;">
            <span style="font-size:12px;font-weight:700;{{ $l->is_premium ? 'color:#fbbf24;' : 'color:var(--text-3);' }}">{{ $l->is_premium ? '👑 Тийм' : 'Үгүй' }}</span>
          </td>
          <td style="padding:13px 16px;font-size:13px;color:var(--text-3);">{{ $l->views }}</td>
          <td style="padding:13px 16px;">
            <div style="display:flex;gap:8px;">
              <a href="{{ route('admin.lessons.edit', $l) }}" style="font-size:12px;color:#818cf8;text-decoration:none;font-weight:700;background:rgba(99,102,241,0.08);padding:5px 10px;border-radius:7px;">Засах</a>
              <form method="POST" action="{{ route('admin.lessons.destroy', $l) }}" onsubmit="return confirm('Устгах уу?')">
                @csrf @method('DELETE')
                <button type="submit" style="font-size:12px;color:#f87171;background:rgba(239,68,68,0.08);border:none;padding:5px 10px;border-radius:7px;cursor:pointer;font-family:'Nunito',sans-serif;">Устгах</button>
              </form>
            </div>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="padding:40px;text-align:center;color:var(--text-3);">Хичээл байхгүй байна</td></tr>
        @endforelse
      </tbody>
    </table>
    <div style="padding:14px 16px;border-top:1px solid var(--border);">{{ $lessons->withQueryString()->links() }}</div>
  </div>
</div>
@endsection
