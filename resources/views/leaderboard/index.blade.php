@extends('layouts.app')
@section('title', 'Рейтинг')
@section('page-title', '🏆 Рейтинг')

@section('content')

<div style="display:grid;grid-template-columns:1fr 270px;gap:20px;align-items:start;">
<div>
    {{-- Period tabs --}}
    <form method="GET" style="margin-bottom:18px;">
        <div class="ey-tabs">
            @foreach(['weekly'=>'7 хоног','monthly'=>'Сар','all'=>'Нийт'] as $key => $label)
            <button type="submit" name="period" value="{{ $key }}" class="ey-tab {{ $defaultPeriod===$key ? 'active' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
    </form>

    {{-- Podium --}}
    @if($leaders->count() >= 3)
    <div class="ey-card ey-mb-lg">
        <div class="ey-card-body">
            <div style="display:flex;align-items:flex-end;justify-content:center;gap:12px;padding:8px 0 0;">
                @php $podium = [1=>$leaders[1], 0=>$leaders[0], 2=>$leaders[2]]; @endphp
                @foreach($podium as $pos => $leader)
                @php
                    $heights  = [0=>'130px',1=>'96px',2=>'80px'];
                    $bgColors = [0=>'linear-gradient(135deg,#f59e0b,#d97706)',1=>'linear-gradient(135deg,#9ca3af,#6b7280)',2=>'linear-gradient(135deg,#b45309,#92400e)'];
                    $medals   = [0=>'🥇',1=>'🥈',2=>'🥉'];
                    $sizes    = [0=>'60px',1=>'48px',2=>'44px'];
                    $fontSz   = [0=>'20px',1=>'15px',2=>'14px'];
                    $rings    = [0=>'3px solid #fde68a',1=>'2px solid #d1d5db',2=>'2px solid #d97706'];
                @endphp
                <div style="text-align:center;flex:1;">
                    <div style="font-size:22px;margin-bottom:5px;">{{ $medals[$pos] }}</div>
                    <div style="width:{{ $sizes[$pos] }};height:{{ $sizes[$pos] }};border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--purple));display:flex;align-items:center;justify-content:center;font-family:var(--font-heading);font-weight:700;font-size:{{ $fontSz[$pos] }};color:#fff;margin:0 auto 6px;border:{{ $rings[$pos] }};box-shadow:var(--shadow-md);">{{ substr($leader->name, 0, 2) }}</div>
                    <div style="font-size:12.5px;font-weight:700;color:var(--brand);margin-bottom:2px;" class="ey-truncate">{{ explode(' ', $leader->name)[0] }}</div>
                    <div style="font-size:10.5px;color:var(--text-3);">{{ number_format($leader->xp_points) }} XP</div>
                    <div style="height:{{ $heights[$pos] }};background:{{ $bgColors[$pos] }};border-radius:8px 8px 0 0;margin-top:8px;opacity:.8;"></div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- Full list --}}
    <div class="ey-stack">
        @foreach($leaders as $idx => $leader)
        @php $isMe = $leader->id === auth()->id(); @endphp
        <div class="ey-lb-item {{ $isMe ? 'me' : '' }}">
            <div class="ey-lb-rank {{ $idx===0 ? 'gold' : ($idx===1 ? 'silver' : ($idx===2 ? 'bronze' : '')) }}">{{ $idx + 1 }}</div>
            <div class="ey-lb-avatar" style="background:{{ $isMe ? 'var(--accent-light)' : 'var(--border-light)' }};color:{{ $isMe ? 'var(--accent)' : 'var(--text-3)' }};">{{ substr($leader->name, 0, 2) }}</div>
            <div style="flex:1;">
                <div style="font-size:13px;font-weight:{{ $isMe ? '700' : '500' }};color:var(--brand);">{{ $leader->name }} @if($isMe)<span style="font-size:11px;color:var(--accent);">(Та)</span>@endif</div>
                <div style="font-size:11px;color:var(--text-3);">Lv.{{ $leader->level ?? 1 }}</div>
            </div>
            <div class="ey-lb-xp">{{ number_format($leader->xp_points) }} XP</div>
        </div>
        @endforeach
    </div>
</div>

{{-- Sidebar --}}
<div style="position:sticky;top:78px;" class="ey-stack-md">
    @if($myRank)
    <div class="ey-card">
        <div class="ey-card-header"><span class="ey-card-title">Миний байр</span></div>
        <div class="ey-card-body" style="text-align:center;">
            <div style="font-family:var(--font-heading);font-size:52px;font-weight:700;color:var(--accent);line-height:1;letter-spacing:-.03em;">#{{ $myRank }}</div>
            <div style="font-size:12px;color:var(--text-3);margin-bottom:16px;margin-top:4px;">{{ $defaultPeriod === 'weekly' ? '7 хоногийн' : ($defaultPeriod === 'monthly' ? 'Сарын' : 'Нийт') }} рейтинг</div>
            <a href="{{ route('exams.index') }}" class="ey-btn ey-btn-primary ey-btn-full">Дэвших →</a>
        </div>
    </div>
    @endif

    <div class="ey-card">
        <div class="ey-card-header"><span class="ey-card-title">XP авах арга</span></div>
        <div class="ey-card-body ey-stack">
            @foreach([
                ['🎯','Өдрийн сорилт','+50 XP'],
                ['📝','Шалгалт дуусгах','+100 XP'],
                ['📚','Хичээл дуусгах','+5 XP'],
                ['💬','Форум хариулт','+5 XP'],
                ['🔥','7 өдрийн дараалал','+200 XP']
            ] as [$icon,$label,$xp])
            <div style="display:flex;align-items:center;gap:10px;font-size:13px;">
                <span style="font-size:15px;">{{ $icon }}</span>
                <span style="flex:1;color:var(--text-2);">{{ $label }}</span>
                <span style="font-family:var(--font-heading);font-size:12px;font-weight:700;color:var(--accent);">{{ $xp }}</span>
            </div>
            @endforeach
        </div>
    </div>

    <div class="ey-card">
        <div class="ey-card-header"><span class="ey-card-title">Хугацааны тайлбар</span></div>
        <div class="ey-card-body ey-stack">
            @foreach(['weekly'=>['7 хоног','Энэ долоо хоногийн XP'],'monthly'=>['Сар','Энэ сарын XP'],'all'=>['Нийт','Бүх цагийн XP']] as $key=>[$label,$desc])
            <div style="display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:var(--radius-sm);background:{{ $defaultPeriod===$key ? 'var(--accent-light)' : 'transparent' }};border:1px solid {{ $defaultPeriod===$key ? '#c7d2fe' : 'transparent' }};">
                <div style="flex:1;">
                    <div style="font-size:12.5px;font-weight:{{ $defaultPeriod===$key ? '700' : '500' }};color:{{ $defaultPeriod===$key ? 'var(--accent)' : 'var(--text-2)' }};">{{ $label }}</div>
                    <div style="font-size:11px;color:var(--text-3);">{{ $desc }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
</div>

@endsection
