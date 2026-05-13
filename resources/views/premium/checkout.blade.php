@extends('layouts.app')
@section('title','Төлбөр хийх')
@section('page-title','💳 Төлбөр хийх')

@section('content')
<div style="max-width:580px;margin:0 auto;display:flex;flex-direction:column;gap:16px;">
  <div style="background:linear-gradient(135deg,rgba(79,70,229,0.12),rgba(124,58,237,0.08));border:1px solid rgba(99,102,241,0.2);border-radius:16px;padding:22px;display:flex;align-items:center;justify-content:space-between;">
    <div>
      <div style="font-size:12px;color:var(--text-3);">Сонгосон төлөвлөгөө</div>
      <div style="font-family:'Syne',sans-serif;font-size:20px;font-weight:900;color:var(--text);margin-top:4px;">{{ $planInfo['label'] }}</div>
    </div>
    <div style="text-align:right;">
      <div style="font-family:'Syne',sans-serif;font-size:28px;font-weight:900;color:var(--text);">{{ number_format($planInfo['price']) }}₮</div>
      @if(isset($planInfo['months']))<div style="font-size:11px;color:var(--text-3);">{{ number_format($planInfo['price']/$planInfo['months']) }}₮/сар</div>@endif
    </div>
  </div>

  <div class="card" style="overflow:hidden;">
    <div style="display:flex;border-bottom:1px solid var(--border);">
      <button onclick="showTab('qpay')" id="tab-qpay" style="flex:1;padding:14px;font-size:13px;font-weight:800;background:rgba(99,102,241,0.1);color:#a5b4fc;border:none;cursor:pointer;border-bottom:2px solid #6366f1;">📱 QPay</button>
      <button onclick="showTab('bank')" id="tab-bank" style="flex:1;padding:14px;font-size:13px;font-weight:800;background:transparent;color:var(--text-3);border:none;cursor:pointer;border-bottom:2px solid transparent;">🏦 Банк шилжүүлэг</button>
    </div>

    <div id="panel-qpay" style="padding:24px;">
      <div style="text-align:center;margin-bottom:20px;">
        @if($qpayInfo['qr_url'])
        <img src="{{ $qpayInfo['qr_url'] }}" style="width:180px;height:180px;border-radius:16px;border:3px solid rgba(99,102,241,0.2);" alt="QPay QR">
        @else
        <div style="width:180px;height:180px;background:var(--surface-2);border-radius:16px;border:2px dashed var(--border);display:flex;align-items:center;justify-content:center;margin:0 auto;flex-direction:column;gap:8px;">
          <span style="font-size:36px;">📱</span>
          <span style="font-size:12px;color:var(--text-3);">QR код байхгүй</span>
        </div>
        @endif
        <div style="font-size:13px;color:var(--text-3);margin-top:10px;">Дүн: <strong style="color:var(--text);">{{ number_format($planInfo['price']) }}₮</strong></div>
      </div>
      <form method="POST" action="{{ route('premium.payment') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px;">
        @csrf
        <input type="hidden" name="plan" value="{{ request('plan') }}">
        <input type="hidden" name="payment_method" value="qpay">
        <div><label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Гүйлгээний дугаар</label>
          <input type="text" name="transaction_id" class="input" placeholder="QPay гүйлгээний дугаар"></div>
        <div><label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Баталгааны зураг *</label>
          <input type="file" name="payment_proof" accept="image/*" required class="input"></div>
        <button type="submit" class="btn btn-primary" style="padding:13px;justify-content:center;font-size:15px;">Илгээх →</button>
      </form>
    </div>

    <div id="panel-bank" style="padding:24px;display:none;">
      <div style="background:var(--surface-2);border-radius:12px;padding:18px;margin-bottom:18px;">
        <div style="font-size:13px;font-weight:800;color:var(--text);margin-bottom:12px;">Банкны мэдээлэл</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px;">
          @foreach([['Банк',$qpayInfo['bank_name']],['Данс',$qpayInfo['account']],['Хүлээн авагч',$qpayInfo['account_name']],['Дүн',number_format($planInfo['price']).'₮']] as [$k,$v])
          <div><div style="font-size:11px;color:var(--text-3);">{{ $k }}</div><div style="font-weight:800;color:var(--text);margin-top:2px;">{{ $v }}</div></div>
          @endforeach
        </div>
        <div style="margin-top:12px;background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.15);border-radius:8px;padding:10px;font-size:12px;color:rgba(245,158,11,0.8);">
          ⚠️ Гүйлгээний утгад: <strong>{{ auth()->user()->email }}</strong>
        </div>
      </div>
      <form method="POST" action="{{ route('premium.payment') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px;">
        @csrf
        <input type="hidden" name="plan" value="{{ request('plan') }}">
        <input type="hidden" name="payment_method" value="bank_transfer">
        <div><label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Гүйлгээний дугаар</label>
          <input type="text" name="transaction_id" class="input" placeholder="Дугаар"></div>
        <div><label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:6px;text-transform:uppercase;letter-spacing:0.04em;">Баталгааны зураг *</label>
          <input type="file" name="payment_proof" accept="image/*" required class="input"></div>
        <button type="submit" class="btn btn-primary" style="padding:13px;justify-content:center;font-size:15px;">Илгээх →</button>
      </form>
    </div>
  </div>
  <a href="{{ route('premium.index') }}" style="text-align:center;font-size:13px;color:var(--text-3);text-decoration:none;">← Буцах</a>
</div>
@endsection
@push('scripts')
<script>
function showTab(tab) {
  ['qpay','bank'].forEach(t => {
    document.getElementById('panel-'+t).style.display = t===tab ? 'block' : 'none';
    const btn = document.getElementById('tab-'+t);
    btn.style.background = t===tab ? 'rgba(99,102,241,0.1)' : 'transparent';
    btn.style.color = t===tab ? '#a5b4fc' : 'var(--text-3)';
    btn.style.borderBottom = t===tab ? '2px solid #6366f1' : '2px solid transparent';
  });
}
</script>
@endpush
