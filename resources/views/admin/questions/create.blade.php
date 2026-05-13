@extends('layouts.admin')

@section('title', isset($question) ? 'Асуулт засах' : 'Асуулт нэмэх')
@section('page-title', isset($question) ? '✏️ Асуулт засах' : '➕ Шинэ асуулт нэмэх')

@section('content')
<div style="max-width: 780px; margin: 0 auto;">
    <div style="background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-xl); padding: 32px;">

        <form method="POST"
              action="{{ isset($question) ? route('admin.questions.update', $question) : route('admin.questions.store') }}"
              enctype="multipart/form-data"
              style="display: flex; flex-direction: column; gap: 20px;">
            @csrf
            @if(isset($question)) @method('PUT') @endif

            {{-- Subject & Topic --}}
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:700; color:var(--text-2); margin-bottom:6px;">
                        Хичээл <span style="color:var(--red);">*</span>
                    </label>
                    <select name="subject_id" required class="input" id="subject-select" onchange="loadTopics()">
                        <option value="">Сонгох...</option>
                        @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}"
                                data-topics="{{ $subject->topics->toJson() }}"
                                {{ old('subject_id', $question->subject_id ?? '') == $subject->id ? 'selected' : '' }}>
                            {{ $subject->icon }} {{ $subject->name_mn }}
                        </option>
                        @endforeach
                    </select>
                    @error('subject_id')
                        <p style="margin-top:4px; font-size:12px; color:var(--red);">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label style="display:block; font-size:13px; font-weight:700; color:var(--text-2); margin-bottom:6px;">Сэдэв</label>
                    <select name="topic_id" class="input" id="topic-select">
                        <option value="">Сэдэв сонгох (заавал биш)</option>
                        @if(isset($question) && $question->topic)
                        <option value="{{ $question->topic_id }}" selected>{{ $question->topic->name_mn }}</option>
                        @endif
                    </select>
                </div>
            </div>

            {{-- Source + Year --}}
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:700; color:var(--text-2); margin-bottom:6px;">
                        Эх үүсвэр <span style="color:var(--red);">*</span>
                    </label>
                    <div style="display:flex; gap:20px; margin-top:4px;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="radio" name="source" value="practice" id="src_practice"
                                   {{ old('source', $question->source ?? 'practice') === 'practice' ? 'checked' : '' }}
                                   onchange="toggleYear()" style="accent-color:#6366f1; width:16px; height:16px;">
                            <span style="font-size:13px; color:var(--text-2);">📝 Дасгал</span>
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="radio" name="source" value="eyesh_archive" id="src_eyesh"
                                   {{ old('source', $question->source ?? '') === 'eyesh_archive' ? 'checked' : '' }}
                                   onchange="toggleYear()" style="accent-color:#f59e0b; width:16px; height:16px;">
                            <span style="font-size:13px; color:var(--text-2);">🎯 ЭЕШ архив</span>
                        </label>
                    </div>
                    <p style="font-size:11px; color:var(--text-muted); margin-top:6px; line-height:1.5;">
                        ЭЕШ архив → Шалгалтад орно<br>Дасгал → Тестийн санд орно
                    </p>
                </div>
                <div id="year-field" style="display:{{ old('source', $question->source ?? 'practice') === 'eyesh_archive' ? 'block' : 'none' }}">
                    <label style="display:block; font-size:13px; font-weight:700; color:var(--text-2); margin-bottom:6px;">
                        ЭЕШ-ийн жил <span style="color:var(--red);">*</span>
                    </label>
                    <select name="year" class="input" style="max-width:200px;">
                        <option value="">Жил сонгоно уу...</option>
                        @for($y = date('Y'); $y >= 2010; $y--)
                        <option value="{{ $y }}" {{ old('year', $question->year ?? '') == $y ? 'selected' : '' }}>{{ $y }} он</option>
                        @endfor
                    </select>
                </div>
            </div>

            {{-- Difficulty --}}
            <div>
                <label style="display:block; font-size:13px; font-weight:700; color:var(--text-2); margin-bottom:8px;">Хэцүүний түвшин</label>
                <div style="display:flex; gap:20px;">
                    @foreach(['easy' => '🟢 Хялбар', 'medium' => '🟡 Дунд', 'hard' => '🔴 Хэцүү'] as $val => $label)
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="radio" name="difficulty" value="{{ $val }}"
                               {{ old('difficulty', $question->difficulty ?? 'medium') === $val ? 'checked' : '' }}
                               style="accent-color:#4f46e5; width:16px; height:16px;">
                        <span style="font-size:13px; color:var(--text-2);">{{ $label }}</span>
                    </label>
                    @endforeach
                </div>
            </div>

            {{-- Question Body --}}
            <div>
                <label style="display:block; font-size:13px; font-weight:700; color:var(--text-2); margin-bottom:6px;">
                    Асуулт <span style="color:var(--red);">*</span>
                </label>
                <textarea name="body" rows="4" required
                          placeholder="Асуултын текстийг оруулна уу..."
                          class="input @error('body') border-red-500 @enderror"
                          style="resize:vertical;">{{ old('body', $question->body ?? '') }}</textarea>
                @error('body')
                    <p style="margin-top:4px; font-size:12px; color:var(--red);">{{ $message }}</p>
                @enderror
            </div>

            {{-- Медиа хавсралт --}}
            <div style="background:var(--surface-2); border:1px solid var(--border); border-radius:var(--radius-lg); padding:20px;">
                <div style="font-size:13px; font-weight:700; color:var(--text-3); margin-bottom:14px; display:flex; align-items:center; gap:6px;">
                    📎 Медиа хавсралт <span style="font-size:11px; font-weight:400;">(заавал биш)</span>
                </div>

                {{-- Таб сонгогч --}}
                <div style="display:flex; gap:6px; margin-bottom:16px; border-bottom:1px solid var(--border); padding-bottom:12px;">
                    @foreach(['image'=>['icon'=>'🖼','label'=>'Зураг'],'audio'=>['icon'=>'🎧','label'=>'Аудио'],'video'=>['icon'=>'🎬','label'=>'Видео']] as $type => $meta)
                    <button type="button" onclick="switchMediaTab('{{ $type }}')"
                            id="tab-{{ $type }}"
                            style="padding:6px 16px; border-radius:var(--radius-sm); font-size:12px; font-weight:700;
                                   cursor:pointer; transition:all .15s; border:none; font-family:var(--font-body);
                                   {{ ($type === 'image') ? 'background:var(--accent-light);color:var(--accent);' : 'background:transparent;color:var(--text-3);' }}">
                        {{ $meta['icon'] }} {{ $meta['label'] }}
                        @if($type === 'image' && isset($question) && $question->image_path)
                            <span style="background:#10b981;width:6px;height:6px;border-radius:50%;display:inline-block;margin-left:3px;vertical-align:middle;"></span>
                        @elseif($type === 'audio' && isset($question) && $question->audio_path)
                            <span style="background:#10b981;width:6px;height:6px;border-radius:50%;display:inline-block;margin-left:3px;vertical-align:middle;"></span>
                        @elseif($type === 'video' && isset($question) && $question->video_path)
                            <span style="background:#10b981;width:6px;height:6px;border-radius:50%;display:inline-block;margin-left:3px;vertical-align:middle;"></span>
                        @endif
                    </button>
                    @endforeach
                </div>

                {{-- Зураг таб --}}
                <div id="media-image" class="media-tab">
                    <label style="display:block; font-size:13px; color:var(--text-3); margin-bottom:8px;">Зураг оруулах (JPG, PNG, GIF — макс 5MB)</label>
                    <input type="file" name="image" accept="image/*" class="input"
                           style="padding:8px; font-size:13px;"
                           onchange="previewFile(this, 'preview-image')">
                    @if(isset($question) && $question->image_url)
                    <div style="margin-top:10px;">
                        <img id="preview-image" src="{{ $question->image_url }}"
                             style="max-height:160px; border-radius:var(--radius-md); border:1px solid var(--border);" alt="">
                        <label style="display:flex; align-items:center; gap:6px; margin-top:8px; font-size:12px; color:var(--text-3); cursor:pointer;">
                            <input type="checkbox" name="remove_image" value="1"> Зургийг устгах
                        </label>
                    </div>
                    @else
                    <img id="preview-image" src="" style="display:none; margin-top:10px; max-height:160px; border-radius:var(--radius-md); border:1px solid var(--border);" alt="">
                    @endif
                </div>

                {{-- Аудио таб --}}
                <div id="media-audio" class="media-tab" style="display:none;">
                    <label style="display:block; font-size:13px; color:var(--text-3); margin-bottom:8px;">Аудио файл (MP3, WAV, OGG — макс 20MB)</label>
                    <input type="file" name="audio" accept="audio/*" class="input"
                           style="padding:8px; font-size:13px;"
                           onchange="previewFile(this, 'preview-audio')">
                    @if(isset($question) && $question->audio_url)
                    <div style="margin-top:10px;">
                        <audio id="preview-audio" controls src="{{ $question->audio_url }}"
                               style="width:100%; border-radius:var(--radius-md);"></audio>
                        <label style="display:flex; align-items:center; gap:6px; margin-top:8px; font-size:12px; color:var(--text-3); cursor:pointer;">
                            <input type="checkbox" name="remove_audio" value="1"> Аудиог устгах
                        </label>
                    </div>
                    @else
                    <audio id="preview-audio" controls style="display:none; width:100%; margin-top:10px; border-radius:var(--radius-md);"></audio>
                    @endif
                    <p style="font-size:11px; color:var(--text-muted); margin-top:8px;">💡 Англи хэлний сонсгол, дуудлагын дасгалд тохиромжтой</p>
                </div>

                {{-- Видео таб --}}
                <div id="media-video" class="media-tab" style="display:none;">
                    <label style="display:block; font-size:13px; color:var(--text-3); margin-bottom:8px;">YouTube URL эсвэл видео файл (MP4 — макс 50MB)</label>
                    <input type="text" name="video_url" id="video-url-input"
                           placeholder="https://youtube.com/watch?v=... эсвэл https://youtu.be/..."
                           value="{{ isset($question) && $question->video_path && str_starts_with($question->video_path, 'http') ? $question->video_path : '' }}"
                           class="input" style="margin-bottom:10px; font-size:13px;"
                           oninput="previewYoutube(this.value)">
                    <div style="font-size:11px; color:var(--text-muted); text-align:center; margin-bottom:8px;">— эсвэл файл байршуулах —</div>
                    <input type="file" name="video" accept="video/*" class="input"
                           style="padding:8px; font-size:13px;"
                           onchange="previewFile(this, 'preview-video')">
                    @if(isset($question) && $question->video_path)
                        @if($question->youtube_embed)
                        <div style="margin-top:10px;">
                            <iframe id="preview-video-embed" src="{{ $question->youtube_embed }}"
                                    style="width:100%; height:200px; border-radius:var(--radius-md); border:none;" allowfullscreen></iframe>
                        </div>
                        @elseif(!str_starts_with($question->video_path, 'http'))
                        <div style="margin-top:10px;">
                            <video id="preview-video" controls src="{{ $question->video_url }}"
                                   style="width:100%; border-radius:var(--radius-md); max-height:200px;"></video>
                        </div>
                        @endif
                        <label style="display:flex; align-items:center; gap:6px; margin-top:8px; font-size:12px; color:var(--text-3); cursor:pointer;">
                            <input type="checkbox" name="remove_video" value="1"> Видеог устгах
                        </label>
                    @else
                    <div id="yt-preview" style="display:none; margin-top:10px;">
                        <iframe id="yt-iframe" src="" style="width:100%; height:180px; border-radius:var(--radius-md); border:none;" allowfullscreen></iframe>
                    </div>
                    <video id="preview-video" controls style="display:none; width:100%; margin-top:10px; border-radius:var(--radius-md); max-height:180px;"></video>
                    @endif
                </div>
            </div>

            {{-- Хариултууд --}}
            <div>
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
                    <label style="font-size:13px; font-weight:700; color:var(--text-2);">
                        Хариултууд <span style="color:var(--red);">*</span>
                    </label>
                    <span style="font-size:12px; color:var(--text-muted);">Зөв хариултын радио товчийг сонгоно уу</span>
                </div>
                <div style="display:flex; flex-direction:column; gap:10px;" id="answers-container">
                    @php $existingAnswers = isset($question) ? $question->answers : collect(); @endphp
                    @foreach(['A', 'B', 'C', 'D', 'E'] as $i => $label)
                    @php $ans = $existingAnswers->where('label', $label)->first(); @endphp
                    <div style="display:flex; align-items:center; gap:10px;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; flex-shrink:0;">
                            <input type="radio" name="correct_answer" value="{{ $label }}"
                                   {{ old('correct_answer') == $label || ($ans && $ans->is_correct) ? 'checked' : '' }}
                                   style="accent-color:#059669; width:18px; height:18px;" required>
                            <span style="width:34px; height:34px; background:var(--surface-2); border:1.5px solid var(--border);
                                         border-radius:var(--radius-sm); display:flex; align-items:center; justify-content:center;
                                         font-size:13px; font-weight:900; color:var(--text-2); flex-shrink:0;">{{ $label }}</span>
                        </label>
                        <input type="text" name="answers[{{ $i }}][body]"
                               value="{{ old("answers.$i.body", $ans->body ?? '') }}"
                               placeholder="{{ $label }} хариулт..."
                               class="input" style="flex:1; padding:10px 14px; font-size:13px;" required>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Тайлбар --}}
            <div>
                <label style="display:block; font-size:13px; font-weight:700; color:var(--text-2); margin-bottom:6px;">
                    Тайлбар <span style="font-size:11px; font-weight:400; color:var(--text-muted);">(AI-д зориулсан, заавал биш)</span>
                </label>
                <textarea name="explanation" rows="3"
                          placeholder="Зөв хариултын тайлбарыг бичнэ үү..."
                          class="input" style="resize:vertical; font-size:13px;">{{ old('explanation', $question->explanation ?? '') }}</textarea>
            </div>

            {{-- Товчлуурууд --}}
            <div style="display:flex; gap:12px; padding-top:8px; border-top:1px solid var(--border);">
                <button type="submit" class="btn-primary" style="padding:11px 28px; border-radius:var(--radius-md); font-size:14px; font-weight:800; border:none; cursor:pointer;">
                    {{ isset($question) ? '💾 Хадгалах' : '➕ Асуулт нэмэх' }}
                </button>
                <a href="{{ route('admin.questions.index') }}" class="btn-ghost"
                   style="padding:11px 20px; border-radius:var(--radius-md); font-size:14px; font-weight:600; display:inline-flex; align-items:center;">
                    Болих
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleYear() {
    const isEyesh = document.getElementById('src_eyesh').checked;
    const yf = document.getElementById('year-field');
    if (yf) yf.style.display = isEyesh ? 'block' : 'none';
}

function switchMediaTab(type) {
    document.querySelectorAll('.media-tab').forEach(t => t.style.display = 'none');
    document.getElementById('media-' + type).style.display = 'block';
    document.querySelectorAll('[id^="tab-"]').forEach(btn => {
        btn.style.background = 'transparent';
        btn.style.color      = 'var(--text-3)';
    });
    document.getElementById('tab-' + type).style.background = 'var(--accent-light)';
    document.getElementById('tab-' + type).style.color      = 'var(--accent)';
}

function previewFile(input, previewId) {
    const preview = document.getElementById(previewId);
    if (!input.files || !input.files[0] || !preview) return;
    const url = URL.createObjectURL(input.files[0]);
    preview.src = url;
    preview.style.display = 'block';
}

function previewYoutube(url) {
    const match = url.match(/(?:youtu\.be\/|youtube\.com\/watch\?v=)([A-Za-z0-9_\-]{11})/);
    const wrap  = document.getElementById('yt-preview');
    const frame = document.getElementById('yt-iframe');
    if (match && wrap && frame) {
        frame.src          = 'https://www.youtube.com/embed/' + match[1];
        wrap.style.display = 'block';
    } else if (wrap) {
        wrap.style.display = 'none';
    }
    const fileInput = document.querySelector('#media-video input[type=file]');
    if (fileInput) fileInput.disabled = url.length > 0;
}
</script>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    @if(isset($question) && $question->subject_id)
    loadTopics({{ $question->topic_id ?? 'null' }});
    @endif
    @if(isset($question))
        @if($question->audio_path) switchMediaTab('audio');
        @elseif($question->video_path) switchMediaTab('video');
        @endif
    @endif
});

function loadTopics(selectedTopicId = null) {
    const select   = document.getElementById('subject-select');
    const option   = select.options[select.selectedIndex];
    const topics   = JSON.parse(option.dataset.topics || '[]');
    const topicSel = document.getElementById('topic-select');
    topicSel.innerHTML = '<option value="">Сэдэв сонгох (заавал биш)</option>';
    topics.forEach(t => {
        const opt       = document.createElement('option');
        opt.value       = t.id;
        opt.textContent = t.name_mn || t.name;
        if (selectedTopicId && t.id == selectedTopicId) opt.selected = true;
        topicSel.appendChild(opt);
    });
}
</script>
@endpush
