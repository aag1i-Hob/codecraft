{{-- ================================================
     premium/index.blade.php
     ================================================ --}}
@extends('layouts.app')
@section('title', 'Premium')
@section('page-title', '⭐ Premium')
@section('content')

<div style="max-width: 800px; margin: 0 auto;">

    @if($currentSub)
    <div class="ey-alert ey-alert-success ey-mb-lg">
        ✅ Таны Premium эрх <strong>{{ $currentSub->expires_at ? \Carbon\Carbon::parse($currentSub->expires_at)->format('Y.m.d') : 'хязгааргүй' }}</strong> хүртэл идэвхтэй.
    </div>
    @endif

    {{-- Hero --}}
    <div class="ey-premium-banner ey-mb-lg">
        <div style="position: relative; z-index: 1;">
            <div style="color: #a5b4fc; font-size: 11px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; margin-bottom: 10px;">✨ Хязгааргүй боломж</div>
            <h1 style="font-family: var(--font-heading); font-size: 32px; font-weight: 800; color: #fff; margin-bottom: 10px;">ЭЕШ-д тэнцэхийн тулд<br>Premium авах цаг!</h1>
            <p style="color: rgba(255,255,255,.55); font-size: 15px; max-width: 500px; margin: 0 auto;">AI-д суурилсан бэлтгэл, хязгааргүй шалгалт, хувийн зөвлөгөө — бүгд нэг дор.</p>
        </div>
    </div>

    {{-- Plans --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px;">
        @foreach($plans as $key => $plan)
        @php $popular = $key === 'quarterly'; @endphp
        <div class="ey-card" style="{{ $popular ? 'border: 2px solid var(--accent);' : '' }}">
            @if($popular)
            <div style="background: var(--accent); color: #fff; text-align: center; padding: 6px; font-size: 11px; font-weight: 700;">⭐ Хамгийн эрэлттэй</div>
            @endif
            <div class="ey-card-body" style="text-align: center;">
                <div style="font-family: var(--font-heading); font-size: 16px; font-weight: 800; color: var(--brand); margin-bottom: 6px;">{{ $plan['label'] }}</div>
                <div style="font-family: var(--font-heading); font-size: 28px; font-weight: 800; color: var(--accent); line-height: 1;">₮{{ number_format($plan['price']) }}</div>
                @if(isset($plan['per_month']))
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">≈ ₮{{ number_format($plan['per_month']) }}/сар</div>
                @endif
                <div style="font-size: 11px; color: var(--text-muted); margin: 8px 0 14px;">{{ $plan['months'] ? $plan['months'] . ' сар' : 'Хязгааргүй' }}</div>
                @if(!$currentSub)
                <a href="{{ route('premium.checkout', ['plan' => $key]) }}" class="ey-btn {{ $popular ? 'ey-btn-primary' : 'ey-btn-outline' }} ey-btn-full ey-btn-sm">Сонгох</a>
                @endif
            </div>
        </div>
        @endforeach
    </div>

    {{-- Features --}}
    <div class="ey-card ey-mb-lg">
        <div class="ey-card-header"><span class="ey-card-title">Premium давуу талууд</span></div>
        <div class="ey-card-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                @foreach(['∞ Хязгааргүй шалгалт өгөх','🤖 AI туслагчтай ярилцах','📅 Хувийн суралцах төлөвлөгөө','🎯 Mock ЭЕШ шалгалтууд','✨ AI асуулт үүсгэх','📸 Зургаас бодлого шийдэх','📊 Дэлгэрэнгүй аналитик','📚 Бүх хичээл, лекц','🏆 Рейтингт оролцох','💬 Форумд хязгааргүй'] as $feat)
                <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--brand);">
                    <span style="color: var(--green); font-weight: 700;">✓</span> {{ $feat }}
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Coupon code --}}
    <div class="ey-card">
        <div class="ey-card-header"><span class="ey-card-title">🎟️ Купон код</span></div>
        <div class="ey-card-body">
            <form method="POST" action="{{ route('premium.coupon') }}" style="display: flex; gap: 10px;">
                @csrf
                <input type="text" name="code" class="ey-input" placeholder="Купон код оруулах..." style="flex: 1; text-transform: uppercase;" required>
                <button type="submit" class="ey-btn ey-btn-primary">Ашиглах</button>
            </form>
            @error('code') <div class="ey-alert ey-alert-danger" style="margin-top: 10px;">{{ $message }}</div> @enderror
        </div>
    </div>

</div>
@endsection

{{-- ================================================
     lessons/index.blade.php
     ================================================ --}}
{{-- Saved as separate file below --}}
