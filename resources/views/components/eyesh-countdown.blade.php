{{--
  ЭЕШ хүртэл үлдсэн хугацааны component
  Usage: <x-eyesh-countdown />
         <x-eyesh-countdown :compact="true" />
         <x-eyesh-countdown :dark="true" />
--}}
@php
  $eyeshDateStr = \Illuminate\Support\Facades\DB::table('app_settings')
      ->where('key','eyesh_date')->value('value');
  $eyeshDate = $eyeshDateStr ? \Carbon\Carbon::parse($eyeshDateStr) : null;
  $now       = \Carbon\Carbon::now();

  if (!$eyeshDate) {
    // Fallback: дараагийн 5-р сарын 15
    $eyeshDate = \Carbon\Carbon::createFromDate($now->year, 5, 15);
    if ($now->gt($eyeshDate)) $eyeshDate->addYear();
  }

  $isPast   = $now->gt($eyeshDate);
  $days     = $isPast ? 0 : (int) $now->diffInDays($eyeshDate);
  $hours    = $isPast ? 0 : (int) $now->copy()->addDays($days)->diffInHours($eyeshDate);
  $weeks    = (int) ($days / 7);
  $remDays  = $days % 7;

  // Urgency color
  $urgencyColor = match(true) {
    $days <= 7  => '#ef4444',
    $days <= 30 => '#f59e0b',
    default     => '#6366f1',
  };
  $darkBg = $dark ?? false;
  $compactMode = $compact ?? false;
@endphp

@if(!$isPast)

@if($compactMode)
{{-- ── Compact mode: dashboard widget-д ───────── --}}
<div style="display:flex;align-items:center;gap:8px;padding:10px 14px;
            background:{{ $darkBg ? 'rgba(255,255,255,.06)' : 'var(--surface-2)' }};
            border:1px solid {{ $darkBg ? 'rgba(255,255,255,.1)' : 'var(--border)' }};
            border-radius:12px;">
  <div style="width:8px;height:8px;border-radius:50%;background:{{ $urgencyColor }};flex-shrink:0;"
       class="{{ $days <= 30 ? 'ey-pulse' : '' }}"></div>
  <div>
    <div style="font-size:10px;text-transform:uppercase;letter-spacing:.06em;
                color:{{ $darkBg ? 'rgba(255,255,255,.4)' : 'var(--text-3)' }};">ЭЕШ хүртэл</div>
    <div style="font-family:var(--font-heading);font-size:18px;font-weight:700;
                color:{{ $darkBg ? '#fff' : 'var(--text)' }};line-height:1.1;">
      <span style="color:{{ $urgencyColor }};">{{ $days }}</span>
      <span style="font-size:11px;font-weight:500;color:{{ $darkBg ? 'rgba(255,255,255,.5)' : 'var(--text-3)' }};">хоног</span>
    </div>
  </div>
  @if($days <= 60)
  <div style="margin-left:auto;font-size:11px;color:{{ $darkBg ? 'rgba(255,255,255,.35)' : 'var(--text-muted)' }};">
    {{ $eyeshDate->format('Y.m.d') }}
  </div>
  @endif
</div>

@else
{{-- ── Full mode: дэлгэрэнгүй карт ─────────────── --}}
<div style="background:{{ $darkBg ? 'rgba(255,255,255,.05)' : 'var(--surface-2)' }};
            border:1px solid {{ $darkBg ? 'rgba(255,255,255,.1)' : 'var(--border)' }};
            border-radius:16px;padding:20px;text-align:center;">

  <div style="font-size:10px;text-transform:uppercase;letter-spacing:.08em;
              color:{{ $darkBg ? 'rgba(255,255,255,.4)' : 'var(--text-3)' }};margin-bottom:12px;">
    ЭЕШ хүртэл үлдсэн
  </div>

  <div style="display:flex;align-items:flex-end;justify-content:center;gap:6px;margin-bottom:10px;">
    {{-- Weeks --}}
    @if($weeks > 0)
    <div style="text-align:center;">
      <div style="font-family:var(--font-heading);font-size:32px;font-weight:700;color:{{ $urgencyColor }};line-height:1;">{{ $weeks }}</div>
      <div style="font-size:9px;color:{{ $darkBg ? 'rgba(255,255,255,.4)' : 'var(--text-3)' }};text-transform:uppercase;letter-spacing:.04em;margin-top:2px;">долоо хоног</div>
    </div>
    <div style="font-size:20px;font-weight:300;color:{{ $darkBg ? 'rgba(255,255,255,.2)' : 'var(--border)' }};margin-bottom:12px;">+</div>
    @endif
    {{-- Days --}}
    <div style="text-align:center;">
      <div style="font-family:var(--font-heading);font-size:{{ $weeks > 0 ? '32' : '44' }}px;font-weight:700;color:{{ $urgencyColor }};line-height:1;"
           {{ $days <= 7 ? 'class=ey-pulse' : '' }}>{{ $weeks > 0 ? $remDays : $days }}</div>
      <div style="font-size:9px;color:{{ $darkBg ? 'rgba(255,255,255,.4)' : 'var(--text-3)' }};text-transform:uppercase;letter-spacing:.04em;margin-top:2px;">хоног</div>
    </div>
    {{-- Hours (last 2 days) --}}
    @if($days <= 2 && $hours > 0)
    <div style="font-size:20px;font-weight:300;color:{{ $darkBg ? 'rgba(255,255,255,.2)' : 'var(--border)' }};margin-bottom:12px;">:</div>
    <div style="text-align:center;">
      <div style="font-family:var(--font-heading);font-size:28px;font-weight:700;color:#ef4444;line-height:1;">{{ $hours }}</div>
      <div style="font-size:9px;color:{{ $darkBg ? 'rgba(255,255,255,.4)' : 'var(--text-3)' }};text-transform:uppercase;letter-spacing:.04em;margin-top:2px;">цаг</div>
    </div>
    @endif
  </div>

  <div style="font-size:11px;color:{{ $darkBg ? 'rgba(255,255,255,.35)' : 'var(--text-muted)' }};margin-top:4px;">
    {{ $eyeshDate->format('Y оны m-р сарын d') }}
  </div>

  {{-- Urgency message --}}
  @if($days <= 7)
  <div style="margin-top:10px;font-size:12px;font-weight:700;color:#ef4444;animation:pulse-red 1s infinite;">
    🚨 Шалгалт маш ойрхон байна!
  </div>
  @elseif($days <= 14)
  <div style="margin-top:10px;font-size:12px;font-weight:700;color:#f59e0b;">⚡ 2 долоо хоног үлдлээ!</div>
  @elseif($days <= 30)
  <div style="margin-top:10px;font-size:12px;color:#f59e0b;">Сэрэмжлүүлэг: 1 сар үлдлээ</div>
  @endif
</div>
@endif

@else
{{-- ЭЕШ өнгөрсөн --}}
@if(!$compactMode)
<div style="background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:16px;text-align:center;">
  <div style="font-size:11px;color:var(--text-3);">ЭЕШ {{ $eyeshDate->format('Y.m.d') }}-нд болсон</div>
</div>
@endif
@endif
