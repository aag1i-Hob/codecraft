@extends('layouts.teacher')
@section('title', '💎 Premium Багш')
@section('page-title', '💎 Premium Багш')
@section('content')

<div style="max-width: 820px; margin: 0 auto;">

    @if($currentSub)
    <div class="ey-alert ey-alert-success ey-mb-lg">
        ✅ Таны Premium эрх <strong>{{ $currentSub->expires_at ? \Carbon\Carbon::parse($currentSub->expires_at)->format('Y.m.d') : 'хязгааргүй' }}</strong> хүртэл идэвхтэй байна.
    </div>
    @endif

    {{-- Hero --}}
    <div style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #1e40af 100%);
                border-radius: 20px; padding: 48px 40px; text-align: center;
                margin-bottom: 28px; position: relative; overflow: hidden;">
        <div style="position:absolute;inset:0;background:url('data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><circle cx=%2220%22 cy=%2220%22 r=%2240%22 fill=%22rgba(255,255,255,.03)%22/><circle cx=%2280%22 cy=%2280%22 r=%2260%22 fill=%22rgba(255,255,255,.02)%22/></svg>');opacity:.6;"></div>
        <div style="position:relative;z-index:1;">
            <div style="font-size: 56px; margin-bottom: 16px;">💎</div>
            <div style="color: #a5b4fc; font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; margin-bottom: 12px;">✨ Багшийн дэвшилтэт хэрэгслүүд</div>
            <h1 style="font-size: 30px; font-weight: 900; color: #fff; margin-bottom: 12px; line-height: 1.2;">
                Premium Багш болж<br>хичээлээ дараагийн түвшинд гарга
            </h1>
            <p style="color: rgba(255,255,255,.55); font-size: 15px; max-width: 480px; margin: 0 auto;">
                AI тайлан, хязгааргүй анги, дэлгэрэнгүй аналитик — бүгд нэг дор.
            </p>
        </div>
    </div>

    {{-- Features grid --}}
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 28px;">
        @foreach([
            ['🤖', 'AI сурагчийн тайлан', 'Хэрэглэгч тус бүрийн гүйцэтгэл, сул тал, хүчтэй талыг AI-аар дүн шинжилгээ хийх'],
            ['✨', 'AI асуулт үүсгэх', 'Хичээл, сэдвээ оруулаад AI-аар автоматаар шалгалтын асуулт үүсгэх'],
            ['📊', 'Дэлгэрэнгүй аналитик', 'Анги, сурагч, хичээл тус бүрийн гүйцэтгэлийн дэлгэрэнгүй статистик'],
            ['🏫', 'Хязгааргүй анги', 'Хичнээн ч анги үүсгэж, сурагчдаа нэгтгэх боломжтой'],
            ['📥', 'CSV асуулт импорт', 'Олон асуултыг CSV файлаар нэг дор оруулж ирэх'],
            ['📝', 'Шалгалт үүсгэх', 'Өөрийн сурагчдад зориулсан тусгай шалгалт бэлдэх'],
        ] as [$icon, $title, $desc])
        <div style="background: var(--surface); border: 1px solid var(--border); border-radius: 14px;
                    padding: 20px; display: flex; gap: 14px; align-items: flex-start;">
            <div style="font-size: 28px; flex-shrink: 0; line-height: 1;">{{ $icon }}</div>
            <div>
                <div style="font-weight: 800; font-size: 14px; color: var(--text); margin-bottom: 4px;">{{ $title }}</div>
                <div style="font-size: 12px; color: var(--text-3); line-height: 1.5;">{{ $desc }}</div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Plans --}}
    @if(!$currentSub)
    <div style="background: var(--surface); border: 1px solid var(--border); border-radius: 20px;
                padding: 32px; margin-bottom: 28px;">
        <div style="text-align: center; margin-bottom: 24px;">
            <div style="font-size: 20px; font-weight: 900; color: var(--text);">Тарифын төлөвлөгөө</div>
            <div style="font-size: 13px; color: var(--text-3); margin-top: 6px;">Өөрт тохирох хугацааг сонго</div>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px;">
            @foreach($plans as $key => $plan)
            @php $popular = $key === 'quarterly'; @endphp
            <div style="border: 2px solid {{ $popular ? '#f59e0b' : 'var(--border)' }};
                        border-radius: 14px; overflow: hidden; text-align: center;
                        background: {{ $popular ? 'linear-gradient(180deg,#fffbeb,var(--surface))' : 'var(--surface-2)' }};">
                @if($popular)
                <div style="background: linear-gradient(135deg,#f59e0b,#d97706); color: #fff;
                            padding: 5px; font-size: 10px; font-weight: 800; letter-spacing:.05em;">⭐ ЭРЭЛТТЭЙ</div>
                @endif
                <div style="padding: 18px 12px;">
                    <div style="font-weight: 800; font-size: 14px; color: var(--text); margin-bottom: 6px;">{{ $plan['label'] }}</div>
                    <div style="font-size: 26px; font-weight: 900; color: #f59e0b; line-height: 1;">₮{{ number_format($plan['price']) }}</div>
                    <div style="font-size: 11px; color: var(--text-3); margin: 6px 0 14px;">{{ $plan['months'] ? $plan['months'] . ' сар' : 'Хязгааргүй' }}</div>
                    <a href="{{ route('premium.checkout', ['plan' => $key]) }}"
                       style="display: block; padding: 8px 0; border-radius: 8px; font-size: 12px;
                              font-weight: 800; text-decoration: none;
                              background: {{ $popular ? 'linear-gradient(135deg,#f59e0b,#d97706)' : 'var(--surface)' }};
                              color: {{ $popular ? '#fff' : 'var(--text-2)' }};
                              border: 1px solid {{ $popular ? 'transparent' : 'var(--border)' }};">
                        Сонгох
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Coupon --}}
    <div style="background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 24px;">
        <div style="font-weight: 800; font-size: 15px; color: var(--text); margin-bottom: 14px;">🎟️ Купон код байна уу?</div>
        <form method="POST" action="{{ route('premium.coupon') }}" style="display: flex; gap: 10px;">
            @csrf
            <input type="text" name="code" class="ey-input" placeholder="Купон код оруулах..."
                   style="flex: 1; text-transform: uppercase;" required>
            <button type="submit" class="ey-btn ey-btn-primary">Ашиглах</button>
        </form>
        @error('code')
        <div class="ey-alert ey-alert-danger" style="margin-top: 10px;">{{ $message }}</div>
        @enderror
    </div>

    @else
    {{-- Already premium - show what's available --}}
    <div style="background: linear-gradient(135deg,#064e3b,#065f46); border-radius: 14px;
                padding: 24px; text-align: center; color: #fff;">
        <div style="font-size: 32px; margin-bottom: 10px;">🎉</div>
        <div style="font-weight: 900; font-size: 18px; margin-bottom: 8px;">Та Premium багш байна!</div>
        <div style="font-size: 13px; opacity: .7; margin-bottom: 20px;">Дээрх бүх боломжууд таны хувьд нээлттэй байна.</div>
        <a href="{{ route('teacher.dashboard') }}"
           style="display: inline-block; background: #fff; color: #065f46; padding: 10px 28px;
                  border-radius: 99px; font-weight: 800; font-size: 14px; text-decoration: none;">
            Самбар руу буцах
        </a>
    </div>
    @endif

</div>
@endsection
