@extends('layouts.app')
@section('title','Хичээлийн төлөвлөгөө')
@section('page-title','📅 AI Хичээлийн төлөвлөгөө')

@section('content')
<div style="max-width:800px;margin:0 auto;display:flex;flex-direction:column;gap:20px;">

  {{-- Generator form --}}
  <div class="card" style="padding:32px;">
    <div style="text-align:center;margin-bottom:28px;">
      <div style="font-size:48px;margin-bottom:12px;">📅</div>
      <h2 style="font-size:20px;font-weight:900;color:var(--text);margin-bottom:8px;">Хувийн хичээлийн төлөвлөгөө үүсгэх</h2>
      <p style="font-size:14px;color:var(--text-3);line-height:1.7;">AI таны сул сэдэв, шалгалтын огноог харгалзан 7 хоногийн дэлгэрэнгүй төлөвлөгөө гаргана.</p>
    </div>
    <div style="display:flex;flex-direction:column;gap:16px;max-width:480px;margin:0 auto;">
      <div>
        <label style="font-size:13px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">📆 ЭЕШ-ийн огноо</label>
        <input type="date" id="exam-date" class="ey-input"
               min="{{ now()->addDay()->format('Y-m-d') }}"
               style="width:100%;">
      </div>
      <div>
        <label style="font-size:13px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">
          ⏰ Өдөрт хичнээн цаг суралцах: <span id="hours-display" style="color:var(--brand);font-weight:900;">3</span> цаг
        </label>
        <input type="range" id="hours-per-day" min="1" max="12" value="3"
               style="width:100%;accent-color:#6366f1;"
               oninput="document.getElementById('hours-display').textContent=this.value">
      </div>
      <div>
        <label style="font-size:13px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">📚 Анхаарах сэдвүүд (заавал биш)</label>
        <input type="text" id="focus-areas" class="ey-input"
               placeholder="жш: Алгебр, Механик, Органик хими..."
               style="width:100%;">
      </div>
      <button id="gen-btn" onclick="generatePlan()"
              class="ey-btn ey-btn-primary ey-btn-full" style="padding:14px;font-size:15px;">
        🤖 AI төлөвлөгөө үүсгэх
      </button>
    </div>
  </div>

  {{-- Loading --}}
  <div id="plan-loading" style="display:none;" class="card">
    <div style="text-align:center;padding:48px;">
      <div style="font-size:48px;margin-bottom:12px;">🤖</div>
      <div style="font-size:17px;font-weight:700;color:var(--text);">AI төлөвлөгөө боловсруулж байна...</div>
      <div style="font-size:13px;color:var(--text-3);margin-top:6px;">10-20 секунд хүлээнэ үү</div>
    </div>
  </div>

  {{-- Result --}}
  <div id="plan-result" style="display:none;" class="card">
    <div style="padding:20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;">
      <span style="font-size:18px;">📋</span>
      <span style="font-size:15px;font-weight:800;color:var(--text);">Таны хичээлийн төлөвлөгөө</span>
    </div>
    <div style="padding:24px;">
      <pre id="plan-content" style="white-space:pre-wrap;font-family:inherit;font-size:14px;color:var(--text);line-height:1.8;"></pre>
    </div>
  </div>

  {{-- Past plans --}}
  @if($plans->isNotEmpty())
  <div class="card">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:14px;font-weight:800;color:var(--text);">📁 Өмнөх төлөвлөгөөнүүд</div>
    <div style="display:flex;flex-direction:column;gap:0;">
      @foreach($plans as $plan)
      <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
        <div>
          <div style="font-size:13px;font-weight:700;color:var(--text);">{{ $plan->title }}</div>
          <div style="font-size:12px;color:var(--text-3);">{{ $plan->created_at->format('Y.m.d') }}</div>
        </div>
        <button onclick="showPlan(this)"
                data-content="{{ e($plan->content) }}"
                class="ey-btn ey-btn-ghost" style="font-size:12px;">Харах</button>
      </div>
      @endforeach
    </div>
  </div>
  @endif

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

  window.generatePlan = function(){
    var examDate   = document.getElementById('exam-date').value;
    var hoursPerDay= document.getElementById('hours-per-day').value;
    var focusAreas = document.getElementById('focus-areas').value;

    if (!examDate)    { alert('ЭЕШ-ийн огноог оруулна уу!'); return; }
    if (!hoursPerDay) { alert('Өдөрт хэдэн цаг суралцахыг оруулна уу!'); return; }

    document.getElementById('gen-btn').disabled = true;
    document.getElementById('plan-loading').style.display = 'block';
    document.getElementById('plan-result').style.display  = 'none';

    fetch(BASE + '/ai/study-plan/generate', {
      method: 'POST',
      headers: {
        'Content-Type':     'application/json',
        'X-CSRF-TOKEN':     CSRF,
        'Accept':           'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        exam_date:     examDate,
        hours_per_day: parseInt(hoursPerDay),
        focus_areas:   focusAreas || null,
      }),
    })
    .then(function(r){ return r.json(); })
    .then(function(data){
      document.getElementById('plan-loading').style.display = 'none';
      document.getElementById('gen-btn').disabled = false;
      if (data.success && data.plan) {
        document.getElementById('plan-content').textContent = data.plan.content;
        document.getElementById('plan-result').style.display = 'block';
        document.getElementById('plan-result').scrollIntoView({behavior:'smooth'});
      } else {
        alert('Алдаа: ' + (data.message || 'Дахин оролдоно уу.'));
      }
    })
    .catch(function(){
      document.getElementById('plan-loading').style.display = 'none';
      document.getElementById('gen-btn').disabled = false;
      alert('Сүлжээний алдаа гарлаа.');
    });
  };

  window.showPlan = function(btn){
    document.getElementById('plan-content').textContent = btn.dataset.content;
    document.getElementById('plan-result').style.display = 'block';
    document.getElementById('plan-result').scrollIntoView({behavior:'smooth'});
  };
})();
</script>
@endpush
