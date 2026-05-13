@extends('layouts.app')
@section('title', $lesson->title_mn ?: $lesson->title)
@section('page-title', $lesson->title_mn ?: $lesson->title)
@section('page-subtitle', $lesson->subject->name_mn . ($lesson->topic ? ' · ' . $lesson->topic->name_mn : ''))

@section('content')
<div style="max-width:900px;margin:0 auto;display:flex;flex-direction:column;gap:20px;">

  {{-- Video player --}}
  @if($lesson->type === 'video')
  <div class="card" style="overflow:hidden;">
    @if($lesson->video_url)
    <div style="position:relative;padding-bottom:56.25%;height:0;background:#000;">
      @if(str_contains($lesson->video_url,'youtube') || str_contains($lesson->video_url,'youtu.be'))
        @php
          preg_match('/(?:v=|youtu\.be\/)([^&\s]+)/', $lesson->video_url, $m);
          $vid = $m[1] ?? '';
        @endphp
        <iframe src="https://www.youtube.com/embed/{{ $vid }}?rel=0" style="position:absolute;inset:0;width:100%;height:100%;border:none;" allowfullscreen></iframe>
      @else
        <video controls style="position:absolute;inset:0;width:100%;height:100%;background:#000;" id="video-player">
          <source src="{{ $lesson->file_url ?? $lesson->video_url }}">
        </video>
      @endif
    </div>
    @else
    <div style="height:300px;display:flex;align-items:center;justify-content:center;background:var(--surface-2);color:var(--text-3);">
      <div style="text-align:center;"><div style="font-size:48px;margin-bottom:10px;">🎬</div>Видео тохируулагдаагүй байна</div>
    </div>
    @endif
  </div>
  @endif

  {{-- PDF viewer --}}
  @if($lesson->type === 'pdf' && $lesson->file_url)
  <div class="card" style="padding:20px;">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <div style="display:flex;align-items:center;gap:12px;">
        <div style="width:48px;height:48px;background:rgba(59,130,246,0.1);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;">📄</div>
        <div>
          <div style="font-size:15px;font-weight:800;color:var(--text);">{{ $lesson->title_mn ?: $lesson->title }}</div>
          <div style="font-size:12px;color:var(--text-3);">PDF материал</div>
        </div>
      </div>
      <a href="{{ $lesson->file_url }}" download target="_blank"
         style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#3b82f6,#2563eb);color:#fff;font-weight:800;padding:11px 20px;border-radius:10px;text-decoration:none;font-size:14px;">
        📥 PDF татах
      </a>
    </div>
    <div style="margin-top:16px;border-radius:12px;overflow:hidden;border:1px solid var(--border);">
      <iframe src="{{ $lesson->file_url }}#toolbar=0" style="width:100%;height:600px;border:none;background:#fff;"></iframe>
    </div>
  </div>
  @endif

  {{-- Info + actions --}}
  <div style="display:grid;grid-template-columns:1fr 280px;gap:16px;">
    <div class="card" style="padding:24px;">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
        <span style="font-size:12px;font-weight:700;color:{{ $lesson->subject->color ?? '#6366f1' }};background:{{ $lesson->subject->color ?? '#6366f1' }}15;padding:4px 10px;border-radius:99px;">{{ $lesson->subject->icon }} {{ $lesson->subject->name_mn }}</span>
        @if($lesson->topic)
        <span style="font-size:12px;color:var(--text-3);background:var(--surface-2);padding:4px 10px;border-radius:99px;border:1px solid var(--border);">{{ $lesson->topic->name_mn }}</span>
        @endif
        @if($lesson->duration_minutes)
        <span style="font-size:12px;color:var(--text-3);">⏱ {{ $lesson->duration_minutes }} мин</span>
        @endif
        <span style="font-size:12px;color:var(--text-3);">👁 {{ $lesson->views }}</span>
      </div>
      <h1 style="font-size:20px;font-weight:900;color:var(--text);margin-bottom:10px;">{{ $lesson->title_mn ?: $lesson->title }}</h1>
      @if($lesson->description)
      <p style="font-size:14px;color:var(--text-2);line-height:1.7;">{{ $lesson->description }}</p>
      @endif
    </div>

    <div style="display:flex;flex-direction:column;gap:12px;">
      {{-- Progress --}}
      <div class="card" style="padding:20px;text-align:center;">
        <div style="font-size:13px;font-weight:700;color:var(--text-2);margin-bottom:12px;">Миний явц</div>
        <div style="font-size:32px;font-weight:900;color:{{ $progress->completed ? '#34d399' : '#6366f1' }};margin-bottom:6px;">
          {{ $progress->completed ? '✅' : $progress->progress_percent . '%' }}
        </div>
        <div style="font-size:12px;color:var(--text-3);margin-bottom:14px;">{{ $progress->completed ? 'Дууссан' : 'Явцад байна' }}</div>
        @if(!$progress->completed)
        <button onclick="markComplete()" id="complete-btn"
                style="width:100%;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-weight:800;padding:11px;border-radius:10px;border:none;cursor:pointer;font-size:14px;">
          ✅ Дуусгасан
        </button>
        @else
        <div style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);border-radius:10px;padding:10px;font-size:13px;color:#34d399;font-weight:700;">
          🎉 +5 XP авсан
        </div>
        @endif
      </div>

      {{-- Prev/Next --}}
      <div class="card" style="padding:16px;display:flex;flex-direction:column;gap:8px;">
        @if($prev)
        <a href="{{ route('lessons.show', $prev) }}" style="display:flex;align-items:center;gap:10px;text-decoration:none;padding:8px;border-radius:8px;transition:background 0.15s;" onmouseover="this.style.background='var(--surface-2)'" onmouseout="this.style.background='transparent'">
          <span style="font-size:18px;color:var(--text-3);">←</span>
          <div style="min-width:0;">
            <div style="font-size:10px;color:var(--text-3);">Өмнөх</div>
            <div style="font-size:12px;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $prev->title_mn ?: $prev->title }}</div>
          </div>
        </a>
        @endif
        @if($next)
        <a href="{{ route('lessons.show', $next) }}" style="display:flex;align-items:center;gap:10px;text-decoration:none;padding:8px;border-radius:8px;transition:background 0.15s;" onmouseover="this.style.background='var(--surface-2)'" onmouseout="this.style.background='transparent'">
          <div style="min-width:0;flex:1;">
            <div style="font-size:10px;color:var(--text-3);text-align:right;">Дараагийн</div>
            <div style="font-size:12px;font-weight:700;color:var(--text);text-align:right;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $next->title_mn ?: $next->title }}</div>
          </div>
          <span style="font-size:18px;color:var(--text-3);">→</span>
        </a>
        @endif
      </div>
    </div>
  </div>

</div>
@endsection

@push('scripts')
<script>
const baseUrl = "{{ url('') }}";
async function markComplete() {
  const btn = document.getElementById('complete-btn');
  btn.textContent = '⏳...'; btn.disabled = true;
  try {
    const res = await fetch(`${baseUrl}/lessons/{{ $lesson->id }}/complete`, {
      method:'POST', headers:{'X-CSRF-TOKEN':window.csrfToken,'Accept':'application/json','Content-Type':'application/json'}
    });
    const data = await res.json();
    if (data.success) location.reload();
  } catch(e) { btn.textContent='✅ Дуусгасан'; btn.disabled=false; }
}
</script>
@endpush
