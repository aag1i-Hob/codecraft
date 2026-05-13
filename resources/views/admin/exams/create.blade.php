@extends('layouts.admin')
@section('title', isset($exam) ? 'Шалгалт засах' : 'Шалгалт үүсгэх')
@section('page-title', isset($exam) ? '✏️ Шалгалт засах' : '➕ Шалгалт үүсгэх')

@section('content')
<div style="max-width:760px;margin:0 auto;">
<div class="card" style="padding:28px;">
  <form method="POST" action="{{ isset($exam) ? route('admin.exams.update', $exam) : route('admin.exams.store') }}" enctype="multipart/form-data">
    @csrf
    @if(isset($exam)) @method('PATCH') @endif

    {{-- Cover image preview --}}
    <div style="margin-bottom:22px;">
      <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:8px;text-transform:uppercase;letter-spacing:0.04em;">Нүүрийн зураг (заавал биш)</label>
      <div style="display:flex;align-items:center;gap:14px;">
        <div id="cover-preview" style="width:120px;height:80px;border-radius:12px;background:var(--surface-2);border:2px dashed var(--border);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;">
          @if(isset($exam) && $exam->cover_url)
          <img src="{{ $exam->cover_url }}" style="width:100%;height:100%;object-fit:cover;" id="cover-img">
          @else
          <span style="font-size:28px;" id="cover-placeholder">🖼</span>
          @endif
        </div>
        <div>
          <input type="file" name="cover_image" id="cover-input" accept="image/*" style="display:none;" onchange="previewCover(event)">
          <button type="button" onclick="document.getElementById('cover-input').click()" class="btn btn-ghost" style="padding:8px 14px;font-size:13px;">📷 Зураг сонгох</button>
          <div style="font-size:11px;color:var(--text-3);margin-top:6px;">PNG, JPG · Зөвлөмж: 800×500px</div>
        </div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Монгол гарчиг *</label>
        <input type="text" name="title_mn" value="{{ old('title_mn', $exam->title_mn ?? '') }}" required class="input" placeholder="Математикийн Дадлага">
        @error('title_mn')<p style="color:#f87171;font-size:11px;margin-top:4px;">{{ $message }}</p>@enderror
      </div>
      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Англи гарчиг</label>
        <input type="text" name="title" value="{{ old('title', $exam->title ?? '') }}" class="input" placeholder="Math Practice">
      </div>
    </div>

    <div style="margin-bottom:14px;">
      <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Тайлбар</label>
      <textarea name="description" rows="2" class="input" placeholder="Шалгалтын товч тайлбар...">{{ old('description', $exam->description ?? '') }}</textarea>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:14px;">
      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Хичээл</label>
        <select name="subject_id" class="input">
          <option value="">Бүх хичээл</option>
          @foreach($subjects as $s)
          <option value="{{ $s->id }}" {{ old('subject_id', $exam->subject_id ?? '') == $s->id ? 'selected' : '' }}>{{ $s->icon }} {{ $s->name_mn }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Төрөл *</label>
        <select name="type" required class="input">
          <option value="practice" {{ old('type', $exam->type ?? 'practice') === 'practice' ? 'selected' : '' }}>📝 Дасгал</option>
          <option value="mock" {{ old('type', $exam->type ?? '') === 'mock' ? 'selected' : '' }}>🎯 Шалгалт</option>
          <option value="topic" {{ old('type', $exam->type ?? '') === 'topic' ? 'selected' : '' }}>📚 Сэдвийн</option>
          <option value="daily_challenge" {{ old('type', $exam->type ?? '') === 'daily_challenge' ? 'selected' : '' }}>⚡ Өдрийн</option>
        </select>
      </div>
      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Хүндрэл</label>
        <select name="difficulty" class="input">
          <option value="mixed" {{ old('difficulty', $exam->difficulty ?? 'mixed') === 'mixed' ? 'selected' : '' }}>🔵 Холимог</option>
          <option value="easy" {{ old('difficulty', $exam->difficulty ?? '') === 'easy' ? 'selected' : '' }}>🟢 Хялбар</option>
          <option value="medium" {{ old('difficulty', $exam->difficulty ?? '') === 'medium' ? 'selected' : '' }}>🟡 Дунд</option>
          <option value="hard" {{ old('difficulty', $exam->difficulty ?? '') === 'hard' ? 'selected' : '' }}>🔴 Хэцүү</option>
        </select>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:14px;">
    {{-- ══ MOCK ШАЛГАЛТАД ЗОРИУЛСАН ТАЛБАР ══ --}}
    <div id="mock-fields" style="display:{{ old('type', $exam->type ?? 'practice') === 'mock' ? 'block' : 'none' }};margin-bottom:14px;background:rgba(251,191,36,.05);border:1px solid rgba(251,191,36,.2);border-radius:12px;padding:18px;">
      <div style="font-size:12px;font-weight:800;color:#fbbf24;margin-bottom:14px;">🎯 Шалгалт шалгалтын тохиргоо (ЭЕШ архив)</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div>
          <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">ЭЕШ-ийн жил *</label>
          <select name="eyesh_year" class="input" id="eyesh_year_sel">
            <option value="">Жил сонгоно уу...</option>
            @for($y = date('Y'); $y >= 2010; $y--)
            <option value="{{ $y }}" {{ old('eyesh_year', $exam->eyesh_year ?? '') == $y ? 'selected' : '' }}>{{ $y }} он</option>
            @endfor
          </select>
          <div style="font-size:11px;color:var(--text-3);margin-top:4px;">Асуулт дээр ч энэ жил хадгалагдана</div>
        </div>
        <div>
          <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Асуулт сонголтын арга</label>
          <div style="display:flex;flex-direction:column;gap:10px;padding-top:4px;">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="radio" name="use_fixed_questions" value="0"
                     {{ old('use_fixed_questions', ($exam->use_fixed_questions ?? false) ? '1' : '0') == '0' ? 'checked' : '' }}
                     style="accent-color:#6366f1;">
              <span style="font-size:13px;color:var(--text);">🎲 Жил+хичээлийн архиваас random</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="radio" name="use_fixed_questions" value="1"
                     {{ old('use_fixed_questions', ($exam->use_fixed_questions ?? false) ? '1' : '0') == '1' ? 'checked' : '' }}
                     style="accent-color:#6366f1;">
              <span style="font-size:13px;color:var(--text);">📌 Тодорхой асуулт тогтоох</span>
            </label>
          </div>
        </div>
      </div>
      <div style="margin-top:12px;padding:10px 14px;background:rgba(251,191,36,.08);border-radius:8px;font-size:12px;color:#fbbf24;line-height:1.6;">
        ⚠️ Шалгалт зөвхөн <strong>eyesh_archive</strong> source-той асуултыг ашиглана. Хичээл болон жил заавал сонгоно уу.
      </div>
    </div>

      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Хугацаа (мин) *</label>
        <input type="number" name="duration_minutes" value="{{ old('duration_minutes', $exam->duration_minutes ?? 60) }}" required min="5" max="300" class="input">
      </div>
      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Асуулт тоо *</label>
        <input type="number" name="total_questions" value="{{ old('total_questions', $exam->total_questions ?? 30) }}" required min="1" max="100" class="input">
      </div>
      <div>
        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Тэнцэх оноо (%)</label>
        <input type="number" name="passing_score" value="{{ old('passing_score', $exam->passing_score ?? 60) }}" min="0" max="100" class="input">
      </div>
    </div>

    {{-- Tags --}}
    <div style="margin-bottom:18px;">
      <label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Тагнууд (таслалаар тусгаарлах)</label>
      <input type="text" name="tags" value="{{ old('tags', $exam->tags ?? '') }}" class="input" placeholder="ЭЕШ, 2024, бэлтгэл">
      <div style="font-size:11px;color:var(--text-3);margin-top:4px;">Жишээ: ЭЕШ, алгебр, хялбар дасгал</div>
    </div>

    {{-- Access control --}}
    <div style="background:var(--surface-2);border-radius:12px;padding:18px;margin-bottom:20px;">
      <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:14px;">🔐 Хандалтын тохиргоо</div>
      <div style="display:flex;gap:20px;flex-wrap:wrap;">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="is_free" value="1" {{ old('is_free', $exam->is_free ?? true) ? 'checked' : '' }}
                 style="width:16px;height:16px;accent-color:#6366f1;" id="is_free_cb" onchange="toggleFreeOpts()">
          <span style="font-size:14px;color:var(--text-2);font-weight:700;">🆓 Үнэгүй хэрэглэгчид нээлттэй</span>
        </label>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="is_random" value="1" {{ old('is_random', $exam->is_random ?? true) ? 'checked' : '' }}
                 style="width:16px;height:16px;accent-color:#6366f1;">
          <span style="font-size:14px;color:var(--text-2);font-weight:700;">🔀 Асуулт санамсаргүй дараалалтай</span>
        </label>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="show_answers_after" value="1" {{ old('show_answers_after', $exam->show_answers_after ?? true) ? 'checked' : '' }}
                 style="width:16px;height:16px;accent-color:#6366f1;">
          <span style="font-size:14px;color:var(--text-2);font-weight:700;">✅ Дуусгасны дараа хариулт харуулах</span>
        </label>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="is_active" value="1" {{ old('is_active', $exam->is_active ?? true) ? 'checked' : '' }}
                 style="width:16px;height:16px;accent-color:#6366f1;">
          <span style="font-size:14px;color:var(--text-2);font-weight:700;">✅ Идэвхтэй (харагдана)</span>
        </label>
      </div>

      {{-- Free attempt limit (only shown when is_free is checked) --}}
      <div id="free-opts" style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border);display:{{ old('is_free', $exam->is_free ?? true) ? 'block' : 'none' }};">
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
          <label style="font-size:13px;color:var(--text-2);font-weight:600;">Үнэгүй хэрэглэгчид өдөрт хамгийн ихдээ:</label>
          <input type="number" name="free_attempts" value="{{ old('free_attempts', $exam->free_attempts ?? '') }}"
                 placeholder="Хязгааргүй" min="1" max="10" class="input" style="width:120px;">
          <span style="font-size:12px;color:var(--text-3);">оролдлого (хоосон = хязгааргүй)</span>
        </div>
      </div>
    </div>

    <div style="display:flex;gap:10px;">
      <button type="submit" class="btn btn-primary" style="padding:12px 28px;">{{ isset($exam) ? 'Хадгалах' : 'Үүсгэх' }}</button>
      <a href="{{ route('admin.exams.index') }}" class="btn btn-ghost" style="padding:12px 20px;">Буцах</a>
    </div>
  </form>
</div>
</div>
@endsection

@push('scripts')
<script>
function previewCover(e) {
  const file = e.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = ev => {
    const preview = document.getElementById('cover-preview');
    preview.innerHTML = `<img src="${ev.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
  };
  reader.readAsDataURL(file);
}
function toggleFreeOpts() {
  // Mock fields toggle
    const typeSelect = document.querySelector('select[name="type"]');
    function toggleMockFields() {
        const isMock = typeSelect.value === 'mock';
        document.getElementById('mock-fields').style.display = isMock ? 'block' : 'none';
        // Шалгалт (mock) premium байх ёстой
        if (isMock) {
            document.getElementById('is_free_cb').checked = false;
            toggleFreeOpts();
        }
    }
    typeSelect.addEventListener('change', toggleMockFields);

    const cb = document.getElementById('is_free_cb');
  document.getElementById('free-opts').style.display = cb.checked ? 'block' : 'none';
}
</script>
@endpush
