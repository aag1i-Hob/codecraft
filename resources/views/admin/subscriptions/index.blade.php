@extends('layouts.admin')
@section('title','Захиалгууд')
@section('page-title','💳 Premium захиалгууд')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

  {{-- Pending --}}
  <div class="card" style="overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
      <div style="font-size:14px;font-weight:800;color:var(--text);">⏳ Хүлээгдэж буй төлбөрүүд</div>
      <span style="font-size:12px;font-weight:700;color:#fbbf24;background:rgba(245,158,11,0.1);padding:4px 12px;border-radius:99px;">{{ $pending->count() }}</span>
    </div>
    @forelse($pending as $sub)
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);">
      <div style="display:flex;align-items:flex-start;gap:12px;flex-wrap:wrap;">
        <img src="{{ $sub->user->avatar_url }}" style="width:38px;height:38px;border-radius:9px;flex-shrink:0;" alt="">
        <div style="flex:1;min-width:200px;">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
            <span style="font-size:14px;font-weight:700;color:var(--text);">{{ $sub->user->name }}</span>
            <span style="font-size:11px;color:var(--text-3);">{{ $sub->user->email }}</span>
            <span style="font-size:11px;font-weight:700;color:#a5b4fc;background:rgba(99,102,241,0.1);padding:2px 8px;border-radius:99px;">{{ $sub->plan_label }}</span>
            <span style="font-size:11px;color:var(--text-3);background:var(--surface-2);padding:2px 8px;border-radius:99px;">{{ $sub->payment_method==='qpay'?'QPay':'Банк' }}</span>
          </div>
          <div style="font-size:12px;color:var(--text-3);">{{ number_format($sub->amount) }}₮ · {{ $sub->created_at->diffForHumans() }}</div>
          @if($sub->payment_proof)
          <a href="{{ asset('storage/'.$sub->payment_proof) }}" target="_blank" style="font-size:12px;color:#818cf8;text-decoration:none;font-weight:700;margin-top:4px;display:inline-block;">🖼 Баталгаа харах →</a>
          @endif
        </div>
        <div style="display:flex;gap:8px;flex-shrink:0;">
          <form method="POST" action="{{ route('admin.subscriptions.approve',$sub) }}">
            @csrf
            <button type="submit" style="background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.25);color:#34d399;font-size:12px;font-weight:800;padding:7px 14px;border-radius:8px;cursor:pointer;">✅ Зөвшөөрөх</button>
          </form>
          <form method="POST" action="{{ route('admin.subscriptions.reject',$sub) }}">
            @csrf
            <input type="hidden" name="reason" value="Төлбөр баталгаажаагүй">
            <button type="submit" style="background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2);color:#f87171;font-size:12px;font-weight:800;padding:7px 14px;border-radius:8px;cursor:pointer;">❌ Цуцлах</button>
          </form>
        </div>
      </div>
    </div>
    @empty
    <div style="padding:32px;text-align:center;color:var(--text-3);font-size:13px;">Хүлээгдэж буй захиалга байхгүй</div>
    @endforelse
  </div>

  {{-- Active --}}
  <div class="card" style="overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:14px;font-weight:800;color:var(--text);">✅ Идэвхтэй Premium гишүүд</div>
    <table style="width:100%;border-collapse:collapse;">
      <thead><tr style="background:var(--surface-2);border-bottom:1px solid var(--border);">
        @foreach(['Хэрэглэгч','Төлөвлөгөө','Дүн','Эхэлсэн','Дуусах'] as $h)
        <th style="padding:11px 16px;font-size:11px;font-weight:800;color:var(--text-3);text-transform:uppercase;text-align:left;">{{ $h }}</th>
        @endforeach
      </tr></thead>
      <tbody>
        @forelse($active as $sub)
        <tr class="table-row" style="border-bottom:1px solid var(--border);">
          <td style="padding:12px 16px;">
            <div style="display:flex;align-items:center;gap:9px;">
              <img src="{{ $sub->user->avatar_url }}" style="width:30px;height:30px;border-radius:7px;" alt="">
              <div><div style="font-size:13px;font-weight:700;color:var(--text);">{{ $sub->user->name }}</div><div style="font-size:11px;color:var(--text-3);">{{ $sub->user->email }}</div></div>
            </div>
          </td>
          <td style="padding:12px 16px;"><span style="font-size:12px;font-weight:700;color:#fbbf24;background:rgba(245,158,11,0.1);padding:3px 9px;border-radius:99px;">👑 {{ $sub->plan_label }}</span></td>
          <td style="padding:12px 16px;font-size:13px;font-weight:800;color:var(--text);">{{ number_format($sub->amount) }}₮</td>
          <td style="padding:12px 16px;font-size:12px;color:var(--text-3);">{{ $sub->starts_at?->format('Y.m.d') ?? '—' }}</td>
          <td style="padding:12px 16px;font-size:12px;font-weight:700;color:{{ $sub->expires_at ? ($sub->expires_at->isPast() ? '#f87171' : '#34d399') : '#fbbf24' }};">
            {{ $sub->expires_at ? $sub->expires_at->format('Y.m.d') : '♾️ Lifetime' }}
          </td>
        </tr>
        @empty
        <tr><td colspan="5" style="padding:32px;text-align:center;color:var(--text-3);font-size:13px;">Идэвхтэй гишүүн байхгүй</td></tr>
        @endforelse
      </tbody>
    </table>
    <div style="padding:12px 16px;border-top:1px solid var(--border);">{{ $active->links() }}</div>
  </div>

  {{-- Create coupon --}}
  <div class="card" style="padding:22px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:16px;">🎟️ Купон код үүсгэх</div>
    <form method="POST" action="{{ route('admin.coupons.store') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;align-items:end;">
      @csrf
      <div><label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:5px;text-transform:uppercase;letter-spacing:0.04em;">Код</label>
        <input type="text" name="code" placeholder="EYESH2024" class="input" style="text-transform:uppercase;font-family:'JetBrains Mono',monospace;"></div>
      <div><label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:5px;text-transform:uppercase;letter-spacing:0.04em;">Төлөвлөгөө</label>
        <select name="plan" class="input"><option value="monthly">1 сар</option><option value="quarterly">3 сар</option><option value="biannual">6 сар</option><option value="yearly">1 жил</option><option value="lifetime">Lifetime</option></select></div>
      <div><label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:5px;text-transform:uppercase;letter-spacing:0.04em;">Хэрэглэх тоо</label>
        <input type="number" name="max_uses" value="1" min="1" class="input"></div>
      <div><label style="display:block;font-size:11px;font-weight:700;color:var(--text-3);margin-bottom:5px;text-transform:uppercase;letter-spacing:0.04em;">Дуусах огноо</label>
        <input type="date" name="expires_at" class="input"></div>
      <div><button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:11px;">Үүсгэх</button></div>
    </form>
  </div>
</div>
@endsection
