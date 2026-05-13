@extends('layouts.app')
@section('title','Зургаас бодлого шийдүүлэх')
@section('page-title','📷 Зургаас бодлого шийдүүлэх')

@push('styles')
<style>
#upload-area {
  border:2px dashed var(--border); border-radius:14px; padding:48px 24px;
  text-align:center; cursor:pointer; transition:all .2s; background:var(--surface-2);
}
#upload-area:hover, #upload-area.dragover { border-color:#6366f1; background:rgba(99,102,241,.04); }
</style>
@endpush

@section('content')
<div style="max-width:720px;margin:0 auto;display:flex;flex-direction:column;gap:20px;">

  <div class="card" style="padding:24px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:16px;">📤 Бодлогын зураг оруулах</div>

    <div id="upload-area"
         onclick="document.getElementById('image-input').click()"
         ondragover="event.preventDefault();this.classList.add('dragover')"
         ondragleave="this.classList.remove('dragover')"
         ondrop="handleDrop(event)">
      <div id="upload-placeholder">
        <div style="font-size:48px;margin-bottom:12px;">📷</div>
        <div style="font-size:16px;font-weight:700;color:var(--text);margin-bottom:6px;">Зураг оруулахын тулд дарна уу</div>
        <div style="font-size:13px;color:var(--text-3);">Эсвэл файл чирж оруулна уу · JPG, PNG, WebP · 5MB хүртэл</div>
      </div>
      <img id="preview-image" style="display:none;max-height:240px;margin:0 auto;border-radius:10px;" alt="Preview">
    </div>
    <input type="file" id="image-input" accept="image/*" style="display:none;">

    <button id="solve-btn" disabled
            style="width:100%;margin-top:16px;padding:14px;font-size:15px;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;font-weight:800;border:none;border-radius:12px;cursor:pointer;opacity:.4;transition:all .2s;">
      🤖 AI-аар шийдүүлэх
    </button>
  </div>

  <div id="loading-state" style="display:none;" class="card">
    <div style="text-align:center;padding:48px;">
      <div style="font-size:48px;margin-bottom:12px;">🔍</div>
      <div style="font-size:17px;font-weight:700;color:var(--text);">AI зураг уншиж байна...</div>
      <div style="font-size:13px;color:var(--text-3);margin-top:6px;">Хэдэн секунд хүлээнэ үү</div>
    </div>
  </div>

  <div id="solution-result" style="display:none;background:linear-gradient(135deg,rgba(99,102,241,.08),rgba(124,58,237,.04));border:1.5px solid rgba(99,102,241,.2);border-radius:14px;overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid rgba(99,102,241,.15);display:flex;align-items:center;gap:10px;">
      <span style="font-size:20px;">🤖</span>
      <span style="font-size:15px;font-weight:800;color:var(--text);">AI Шийдэл</span>
    </div>
    <div style="padding:24px;">
      <pre id="solution-text" style="white-space:pre-wrap;font-family:inherit;font-size:14px;color:var(--text);line-height:1.8;"></pre>
    </div>
  </div>

  <div class="card" style="padding:24px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:16px;">Хэрхэн ажилдаг вэ?</div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
      @foreach([['📷','Зураг оруулах','Математик эсвэл физикийн бодлогын зургийг оруулна уу'],['🔍','AI уншина','Claude AI зургийг шууд дүн шинжилгээ хийнэ'],['🤖','Шийдэл гаргана','Алхам алхмаар тайлбарлан шийдэл гаргана']] as [$icon,$title,$desc])
      <div style="text-align:center;padding:16px;background:var(--surface-2);border-radius:10px;">
        <div style="font-size:32px;margin-bottom:8px;">{{ $icon }}</div>
        <div style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:4px;">{{ $title }}</div>
        <div style="font-size:12px;color:var(--text-3);line-height:1.5;">{{ $desc }}</div>
      </div>
      @endforeach
    </div>
  </div>

</div>
@endsection

@push('scripts')
<script>
(function(){
  var BASE = (function(){
    var p = window.location.pathname;
    var idx = p.indexOf('/ai/');
    return idx !== -1 ? window.location.origin + p.substring(0, idx) : window.location.origin;
  })();
  var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  var selectedFile = null;

  function setFile(file){
    if (!file || !file.type.startsWith('image/')) return;
    selectedFile = file;
    var reader = new FileReader();
    reader.onload = function(e){
      document.getElementById('upload-placeholder').style.display = 'none';
      var img = document.getElementById('preview-image');
      img.src = e.target.result;
      img.style.display = 'block';
    };
    reader.readAsDataURL(file);
    var btn = document.getElementById('solve-btn');
    btn.disabled = false;
    btn.style.opacity = '1';
  }

  document.getElementById('image-input').addEventListener('change', function(){
    setFile(this.files[0]);
  });

  window.handleDrop = function(event){
    event.preventDefault();
    document.getElementById('upload-area').classList.remove('dragover');
    setFile(event.dataTransfer.files[0]);
  };

  document.getElementById('solve-btn').addEventListener('click', function(){
    if (!selectedFile) return;
    this.disabled = true;
    document.getElementById('loading-state').style.display = 'block';
    document.getElementById('solution-result').style.display = 'none';

    var formData = new FormData();
    formData.append('image', selectedFile);
    formData.append('_token', CSRF);

    fetch(BASE + '/ai/image-solver/solve', {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN':     CSRF,
        'Accept':           'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: formData,
    })
    .then(function(r){ return r.json(); })
    .then(function(data){
      document.getElementById('loading-state').style.display = 'none';
      document.getElementById('solve-btn').disabled = false;
      document.getElementById('solve-btn').style.opacity = '1';
      if (!data.success) {
        alert('Алдаа: ' + (data.message || 'Боловсруулж чадсангүй.'));
        return;
      }
      document.getElementById('solution-text').textContent = data.solution;
      document.getElementById('solution-result').style.display = 'block';
      document.getElementById('solution-result').scrollIntoView({behavior:'smooth'});
    })
    .catch(function(){
      document.getElementById('loading-state').style.display = 'none';
      document.getElementById('solve-btn').disabled = false;
      document.getElementById('solve-btn').style.opacity = '1';
      alert('Сүлжээний алдаа гарлаа.');
    });
  });
})();
</script>
@endpush
