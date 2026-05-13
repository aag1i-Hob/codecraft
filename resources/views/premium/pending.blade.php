@extends('layouts.app')
@section('title','Хүлээгдэж байна')
@section('page-title','⏳ Төлбөр баталгаажуулалт')

@section('content')
<div style="max-width:480px;margin:0 auto;">
  <div class="card" style="padding:40px;text-align:center;">
    <div style="font-size:56px;margin-bottom:16px;">⏳</div>
    <div style="font-family:'Syne',sans-serif;font-size:22px;font-weight:900;color:var(--text);margin-bottom:8px;">Төлбөр шалгагдаж байна</div>
    <p style="font-size:14px;color:var(--text-2);line-height:1.7;margin-bottom:20px;">Таны мэдээлэл хүлээн авагдлаа. Админ баталгаажуулсны дараа <span style="color:#818cf8;font-weight:700;">1-24 цагийн дотор</span> Premium эрх идэвхжинэ.</p>
    @if($subscription)
    <div style="background:var(--surface-2);border-radius:12px;padding:16px;text-align:left;margin-bottom:20px;font-size:13px;display:flex;flex-direction:column;gap:8px;">
      @foreach([['Төлөвлөгөө',$subscription->plan_label],['Дүн',number_format($subscription->amount).'₮'],['Арга',$subscription->payment_method==='qpay'?'QPay':'Банк'],['Статус','⏳ Хүлээгдэж байна']] as [$k,$v])
      <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-3);">{{ $k }}</span><span style="font-weight:700;color:var(--text);">{{ $v }}</span></div>
      @endforeach
    </div>
    @endif
    <a href="{{ route('dashboard') }}" class="btn btn-primary" style="padding:12px 28px;justify-content:center;">Хянах самбар →</a>
  </div>
</div>
@endsection
