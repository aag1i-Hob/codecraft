@extends('layouts.app')
@section('title','Асуулт импортлох')
@section('page-title','📥 CSV-ээс асуулт импортлох')
@section('page-subtitle','Олон асуулт нэг дор оруулах хамгийн хурдан арга')

@section('content')
<div style="max-width:760px;margin:0 auto;display:flex;flex-direction:column;gap:18px;">

@if(session('success'))
<div style="padding:12px 16px;border-radius:10px;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.25);color:#34d399;font-size:13px;font-weight:700;">
  ✓ {{ session('success') }}
</div>
@endif

@if(session('import_errors') && count(session('import_errors')) > 0)
<div style="padding:14px 16px;border-radius:10px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.2);">
  <div style="font-size:13px;font-weight:700;color:#fbbf24;margin-bottom:8px;">⚠️ {{ count(session('import_errors')) }} мөр алдаатай байна:</div>
  @foreach(array_slice(session('import_errors'), 0, 10) as $err)
  <div style="font-size:12px;color:rgba(251,191,36,.8);margin-top:3px;">• {{ $err }}</div>
  @endforeach
  @if(count(session('import_errors')) > 10)
  <div style="font-size:11px;color:rgba(251,191,36,.5);margin-top:6px;">...болон {{ count(session('import_errors')) - 10 }} нэмэлт алдаа</div>
  @endif
</div>
@endif

{{-- Step 1: Template --}}
<div class="ey-card">
  <div class="ey-card-body">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
      <div style="width:36px;height:36px;background:rgba(99,102,241,.12);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">1️⃣</div>
      <div>
        <div style="font-size:15px;font-weight:800;color:var(--text);">CSV загвар татах</div>
        <div style="font-size:13px;color:var(--text-3);">Загвар файлаа татаж, нөглөөд импортлоно уу</div>
      </div>
    </div>

    {{-- Баганы тайлбар --}}
    <div style="background:var(--surface-2);border-radius:12px;padding:16px;margin-bottom:16px;overflow-x:auto;">
      <div style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.06em;margin-bottom:10px;">CSV баганууд (дараалал чухал!):</div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;">
        @foreach([
          ['1','хичээл','Математик, Физик...','#6366f1'],
          ['2','сэдэв','Тэгшитгэл, Механик...','#8b5cf6'],
          ['3','эх_үүсвэр','practice / eyesh_archive','#3b82f6'],
          ['4','асуулт','Бодлогын текст','#06b6d4'],
          ['5','A_хариулт','1-р сонголт','#10b981'],
          ['6','B_хариулт','2-р сонголт','#10b981'],
          ['7','C_хариулт','3-р сонголт','#10b981'],
          ['8','D_хариулт','4-р сонголт','#10b981'],
          ['9','E_хариулт','5-р сонголт (заавал биш)','#84cc16'],
          ['10','зөв','A, B, C, D эсвэл E','#f59e0b'],
          ['11','тайлбар','AI тайлбар (заавал биш)','#64748b'],
          ['12','хүндрэл','easy / medium / hard','#64748b'],
        ] as [$n,$col,$desc,$color])
        <div style="background:var(--surface-3);border-radius:8px;padding:10px;border-left:3px solid {{ $color }};">
          <div style="font-size:10px;color:var(--text-3);margin-bottom:3px;">{{ $n }}-р багана</div>
          <div style="font-size:12px;font-weight:800;color:var(--text);font-family:'JetBrains Mono',monospace;">{{ $col }}</div>
          <div style="font-size:11px;color:var(--text-3);margin-top:3px;">{{ $desc }}</div>
        </div>
        @endforeach
      </div>
    </div>

    {{-- Жишээ CSV мөр --}}
    <div style="background:var(--surface-3);border-radius:10px;padding:12px 14px;margin-bottom:14px;overflow-x:auto;">
      <div style="font-size:10px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;">Жишээ мөр:</div>
      <code style="font-size:11px;color:#a5b4fc;font-family:'JetBrains Mono',monospace;white-space:nowrap;">
        Математик,Тэгшитгэл,practice,"x+2=5 бол x=?",1,4,3,2,5,C,"x=5-2=3 учраас C зөв",easy
      </code>
    </div>

    <a href="{{ route('teacher.questions.import') }}?download=template"
       style="display:inline-flex;align-items:center;gap:7px;padding:10px 18px;border-radius:10px;border:1.5px solid rgba(99,102,241,.3);background:rgba(99,102,241,.08);color:#818cf8;font-size:13px;font-weight:700;text-decoration:none;">
      📥 Загвар CSV татах
    </a>
  </div>
</div>

{{-- Step 2: Upload --}}
<div class="ey-card">
  <div class="ey-card-body">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
      <div style="width:36px;height:36px;background:rgba(16,185,129,.12);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">2️⃣</div>
      <div>
        <div style="font-size:15px;font-weight:800;color:var(--text);">CSV файл байршуулах</div>
        <div style="font-size:13px;color:var(--text-3);">UTF-8 кодчилолтой .csv файл оруулна уу</div>
      </div>
    </div>

    <form method="POST" action="{{ route('teacher.questions.import.process') }}" enctype="multipart/form-data">
      @csrf

      <div style="margin-bottom:16px;">
        <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:8px;">CSV файл</label>
        <input type="file" name="csv_file" accept=".csv,text/csv" required
               style="width:100%;padding:10px 14px;border-radius:10px;border:2px dashed var(--border);
                      background:var(--surface-2);color:var(--text-2);font-size:13px;cursor:pointer;"
               onchange="showFileName(this)">
        <div id="file-name" style="font-size:11px;color:var(--text-3);margin-top:6px;display:none;"></div>
        @error('csv_file')<p style="color:#f87171;font-size:12px;margin-top:4px;">{{ $message }}</p>@enderror
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
        <div>
          <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;">Хэрэв хичээл олдохгүй бол...</label>
          <select name="on_subject_missing" class="ey-select" style="width:100%;">
            <option value="skip">Мөрийг алгасах</option>
            <option value="create">Шинэ хичээл үүсгэх</option>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:12px;font-weight:700;color:var(--text-3);margin-bottom:6px;">Хэрэв сэдэв олдохгүй бол...</label>
          <select name="on_topic_missing" class="ey-select" style="width:100%;">
            <option value="skip_topic">Сэдэвгүй оруулах</option>
            <option value="create">Шинэ сэдэв үүсгэх</option>
          </select>
        </div>
      </div>

      <button type="submit"
              style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;
                     padding:14px;border-radius:12px;border:none;
                     background:linear-gradient(135deg,#10b981,#059669);color:#fff;
                     font-size:15px;font-weight:800;cursor:pointer;font-family:inherit;
                     box-shadow:0 4px 14px rgba(16,185,129,.3);">
        📤 Импортлох
      </button>
    </form>
  </div>
</div>

{{-- Tips --}}
<div class="ey-card" style="padding:18px 20px;">
  <div style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:10px;">💡 Зөвлөмж</div>
  <ul style="font-size:12px;color:var(--text-3);line-height:1.8;padding-left:16px;margin:0;">
    <li>CSV файл <strong>UTF-8</strong> кодчилолтой байх ёстой (Excel-д "Save As → CSV UTF-8")</li>
    <li>Толгой мөр <strong>шаардлагагүй</strong> — шууд өгөгдлийн мөрөөс эхлэх</li>
    <li>Хариулт <strong>A, B, C, D, E</strong> — том үсгээр</li>
    <li>ЭЕШ архивын асуулт бол <strong>eyesh_archive</strong>, дасгал бол <strong>practice</strong></li>
    <li>Нэг дор <strong>500 мөр</strong> хүртэл импортлох боломжтой</li>
  </ul>
</div>

</div>
@endsection

@push('scripts')
<script>
function showFileName(input) {
  var el = document.getElementById('file-name');
  if (input.files && input.files[0]) {
    el.textContent = '📄 ' + input.files[0].name + ' (' + (input.files[0].size/1024).toFixed(1) + ' KB)';
    el.style.display = 'block';
  }
}
</script>
@endpush
