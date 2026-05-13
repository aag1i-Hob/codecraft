@extends('layouts.admin')
@section('title','Асуулт импортлох')
@section('page-title','📥 Асуулт импортлох')
@section('page-subtitle','CSV файлаас олон асуулт нэг дор оруулах')
 
@section('content')
<div style="max-width:760px;margin:0 auto;display:flex;flex-direction:column;gap:20px;">
 
  {{-- Step 1: Download template --}}
  <div class="card" style="padding:24px;">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
      <div style="width:36px;height:36px;background:rgba(99,102,241,0.15);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">1️⃣</div>
      <div>
        <div style="font-size:15px;font-weight:800;color:var(--text);">CSV загвар татах</div>
        <div style="font-size:13px;color:var(--text-3);">Загваруудыг нөглөж асуултаа оруулна уу</div>
      </div>
    </div>
 
    <div style="background:var(--surface-2);border-radius:12px;padding:16px;margin-bottom:16px;overflow-x:auto;">
      <div style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:0.06em;margin-bottom:10px;">CSV баганууд (дараалал чухал!):</div>
      <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:8px;min-width:600px;">
        @foreach([
          ['1','хичээл','Математик, Физик...','#6366f1'],
          ['2','сэдэв','Тэгшитгэл, Механик...','#8b5cf6'],
          ['3','асуулт','Бодлогын текст','#3b82f6'],
          ['4','A_хариулт','1-р сонголт','#10b981'],
          ['5','B_хариулт','2-р сонголт','#10b981'],
          ['6','C_хариулт','3-р сонголт','#10b981'],
          ['7','D_хариулт','4-р сонголт','#10b981'],
          ['8','E хариулт','5-р хариулт (заавал биш)','#6366f1'],
          ['9','зөв','A, B, C, D, эсвэл E','#f59e0b'],
          ['9','тайлбар','AI тайлбар (заавал биш)','#64748b'],
          ['10','хүндрэл','easy / medium / hard','#64748b'],
        ] as [$n,$col,$desc,$color])
        <div style="background:var(--surface-3);border-radius:8px;padding:10px;border-left:3px solid {{ $color }};">
          <div style="font-size:10px;color:var(--text-3);margin-bottom:3px;">{{ $n }}-р багана</div>
          <div style="font-size:12px;font-weight:800;color:var(--text);font-family:'JetBrains Mono',monospace;">{{ $col }}</div>
          <div style="font-size:11px;color:var(--text-3);margin-top:3px;">{{ $desc }}</div>
        </div>
        @endforeach
      </div>
    </div>
 
    {{-- Sample data --}}
    <div style="background:var(--surface-3);border-radius:10px;padding:14px;margin-bottom:16px;overflow-x:auto;">
      <div style="font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:8px;text-transform:uppercase;letter-spacing:0.05em;">Жишээ мөрүүд:</div>
      <table style="width:100%;border-collapse:collapse;min-width:600px;">
        <thead>
          <tr style="border-bottom:1px solid var(--border);">
            @foreach(['хичээл','сэдэв','асуулт','A','B','C','D','E','зөв','тайлбар','хүндрэл'] as $h)
            <th style="padding:5px 8px;font-size:10px;font-weight:800;color:var(--text-3);text-align:left;white-space:nowrap;">{{ $h }}</th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          <tr style="border-bottom:1px solid var(--border);">
            <td style="padding:5px 8px;font-size:11px;color:#a5b4fc;white-space:nowrap;">Математик</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-2);white-space:nowrap;">Тэгшитгэл</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text);">2x+6=10 бол x=?</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-2);">1</td>
            <td style="padding:5px 8px;font-size:11px;color:#34d399;font-weight:700;">2</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-2);">3</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-2);">4</td>
            <td style="padding:5px 8px;font-size:11px;color:#fbbf24;font-weight:800;">B</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-3);">2x=4</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-3);">easy</td>
          </tr>
          <tr>
            <td style="padding:5px 8px;font-size:11px;color:#a5b4fc;white-space:nowrap;">Физик</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-2);white-space:nowrap;">Механик</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text);">g=?</td>
            <td style="padding:5px 8px;font-size:11px;color:#34d399;font-weight:700;">9.8</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-2);">10</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-2);">8.9</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-2);">11</td>
            <td style="padding:5px 8px;font-size:11px;color:#fbbf24;font-weight:800;">A</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-3);">g≈9.8</td>
            <td style="padding:5px 8px;font-size:11px;color:var(--text-3);">easy</td>
          </tr>
        </tbody>
      </table>
    </div>
 
    <a href="{{ route('admin.questions.template') }}"
       style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-weight:800;padding:11px 20px;border-radius:10px;text-decoration:none;font-size:14px;">
      📥 CSV загвар татах (.csv)
    </a>
  </div>
 
  {{-- Step 2: Upload --}}
  <div class="card" style="padding:24px;">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;">
      <div style="width:36px;height:36px;background:rgba(99,102,241,0.15);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">2️⃣</div>
      <div>
        <div style="font-size:15px;font-weight:800;color:var(--text);">CSV файл оруулах</div>
        <div style="font-size:13px;color:var(--text-3);">UTF-8 кодтой .csv файл</div>
      </div>
    </div>
 
    <form method="POST" action="{{ route('admin.questions.import') }}" enctype="multipart/form-data">
      @csrf
 
      {{-- SOURCE FIELD - ЗААВАЛ БАЙХ ЁСТОЙ --}}
      <div style="margin-bottom:16px;">
        <label style="display:block;font-size:13px;font-weight:700;color:var(--text-2);margin-bottom:8px;">
          Эх үүсвэр <span style="color:#f87171;">*</span>
        </label>
        <select name="source" required
          style="width:100%;background:var(--surface-2);border:1px solid rgba(99,102,241,0.2);border-radius:10px;padding:11px 14px;font-size:14px;color:var(--text);outline:none;cursor:pointer;">
          <option value="">-- Сонгоно уу --</option>
          <option value="eyesh_archive" {{ old('source','eyesh_archive') == 'eyesh_archive' ? 'selected' : '' }}>
            ЭЕШ архив (eyesh_archive)
          </option>
          <option value="practice" {{ old('source') == 'practice' ? 'selected' : '' }}>
            Дасгал (practice)
          </option>
        </select>
        @error('source')
          <p style="color:#f87171;font-size:12px;margin-top:4px;">{{ $message }}</p>
        @enderror
      </div>
 
      {{-- Drop zone --}}
      <div id="drop-zone"
           style="border:2px dashed rgba(99,102,241,0.3);border-radius:14px;padding:36px;text-align:center;cursor:pointer;transition:all 0.2s;margin-bottom:16px;"
           onclick="document.getElementById('csv-file').click()"
           ondragover="event.preventDefault();this.style.borderColor='#6366f1';this.style.background='rgba(99,102,241,0.06)'"
           ondragleave="this.style.borderColor='rgba(99,102,241,0.3)';this.style.background=''"
           ondrop="handleDrop(event)">
        <div id="drop-icon" style="font-size:40px;margin-bottom:10px;">📂</div>
        <div id="drop-text" style="font-size:14px;font-weight:700;color:var(--text);">CSV файл чирж оруулах эсвэл дарж сонгох</div>
        <div style="font-size:12px;color:var(--text-3);margin-top:5px;">Зөвхөн .csv өргөтгөлтэй файл · Максимум 10MB</div>
      </div>
      <input type="file" id="csv-file" name="file" accept=".csv,.txt" style="display:none;" onchange="showFile(this)">
      @error('file')<p style="color:#f87171;font-size:13px;margin-bottom:12px;">{{ $message }}</p>@enderror
 
      {{-- Options --}}
      <div style="background:var(--surface-2);border-radius:10px;padding:14px;margin-bottom:16px;">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px;color:var(--text-2);">
          <input type="checkbox" name="skip_duplicates" value="1" checked style="width:16px;height:16px;accent-color:#6366f1;">
          <span>Давхардсан асуулт алгасах (ижил текст байвал)</span>
        </label>
      </div>
 
      <button type="submit" id="import-btn" disabled
              style="width:100%;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;font-weight:800;padding:13px;border-radius:12px;border:none;cursor:pointer;font-size:15px;opacity:0.4;transition:all 0.2s;">
        📤 Импортлох
      </button>
    </form>
  </div>
 
  {{-- Step 3: Rules --}}
  <div style="background:rgba(245,158,11,0.05);border:1px solid rgba(245,158,11,0.15);border-radius:14px;padding:20px;">
    <div style="font-size:14px;font-weight:800;color:#fbbf24;margin-bottom:12px;">⚠️ Анхаарах зүйлс</div>
    <div style="display:flex;flex-direction:column;gap:8px;font-size:13px;color:var(--text-2);">
      @foreach([
        'Файлыг UTF-8 кодлолтоор хадгалах (Excel: "CSV UTF-8" гэж хадгалах)',
        '"хичээл" баганад системд байгаа хичээлийн нэртэй яг таарах ёстой',
        '"E" багана заавал биш — хоосон орхиж болно',
        '"зөв" баганад зөвхөн A, B, C, D, E гэсэн том үсэг бичих',
        '"хүндрэл" баганад: easy / medium / hard (ангиар бичих)',
        'Тайлбар, хүндрэл баганыг хоосон орхиж болно',
        'Асуултын текстэд таслал байвал хашилтанд "2x, 6y = 10" гэж оруулах',
        'Эхний мөр header байх ёстой (устгаж болохгүй)',
      ] as $rule)
      <div style="display:flex;align-items:flex-start;gap:8px;">
        <span style="color:#fbbf24;flex-shrink:0;">▸</span>{{ $rule }}
      </div>
      @endforeach
    </div>
  </div>
 
  {{-- Supported subjects list --}}
  <div class="card" style="padding:20px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📚 Системд бүртгэлтэй хичээлүүд</div>
    <div style="display:flex;flex-wrap:wrap;gap:8px;">
      @foreach(\App\Models\Subject::all() as $s)
      <div style="background:rgba(99,102,241,0.08);border:1px solid rgba(99,102,241,0.15);border-radius:8px;padding:6px 12px;font-size:12px;font-weight:700;color:#a5b4fc;font-family:'JetBrains Mono',monospace;">
        {{ $s->icon }} {{ $s->name_mn }}
      </div>
      @endforeach
    </div>
    <div style="font-size:12px;color:var(--text-3);margin-top:10px;">CSV-д яг эдгээр нэрийг ашиглана уу</div>
  </div>
 
</div>
@endsection
 
@push('scripts')
<script>
function showFile(input) {
  const file = input.files[0];
  if (!file) return;
  document.getElementById('drop-icon').textContent = '✅';
  document.getElementById('drop-text').textContent = file.name + ' (' + (file.size/1024).toFixed(1) + ' KB)';
  document.getElementById('drop-zone').style.borderColor = '#34d399';
  document.getElementById('drop-zone').style.background = 'rgba(16,185,129,0.05)';
  const btn = document.getElementById('import-btn');
  btn.disabled = false; btn.style.opacity = '1';
}
 
function handleDrop(e) {
  e.preventDefault();
  document.getElementById('drop-zone').style.borderColor = 'rgba(99,102,241,0.3)';
  document.getElementById('drop-zone').style.background = '';
  const file = e.dataTransfer.files[0];
  if (file && (file.name.endsWith('.csv') || file.name.endsWith('.txt'))) {
    const dt = new DataTransfer();
    dt.items.add(file);
    document.getElementById('csv-file').files = dt.files;
    showFile(document.getElementById('csv-file'));
  } else {
    alert('Зөвхөн .csv файл оруулна уу');
  }
}
</script>
@endpush
 