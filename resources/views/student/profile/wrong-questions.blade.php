@extends('layouts.app')
@section('title','Буруу хийсэн асуултууд')
@section('page-title','🔄 Буруу хийсэн асуултууд')

@section('content')
@include('student.partials.profile-header')
@include('student.partials.profile-tabs', ['active' => 'wrong'])

<div style="display:flex;flex-direction:column;gap:14px;">

    <div style="background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.2);
                border-radius:12px;padding:14px 18px;">
        <div style="font-size:13px;font-weight:700;color:#a5b4fc;margin-bottom:4px;">💡 Зөвлөгөө</div>
        <div style="font-size:12px;color:var(--text-2);line-height:1.6;">
            Эдгээр асуултыг та өмнө буруу хариулсан. Дахин уншиж, ойлгож аваад,
            холбогдох хичээл / сэдвийг дахин судлахыг зөвлөж байна.
        </div>
    </div>

    @if($wrongQuestions->isEmpty())
        <div class="card" style="padding:48px;text-align:center;">
            <div style="font-size:56px;margin-bottom:14px;">🎉</div>
            <div style="font-size:16px;font-weight:700;color:var(--text);margin-bottom:6px;">Гайхалтай байна!</div>
            <div style="font-size:13px;color:var(--text-3);">Буруу хийсэн асуулт байхгүй байна</div>
        </div>
    @else
        @foreach($wrongQuestions as $resp)
            @php
                $q = $resp->question;
                if (!$q) continue;
                $correctAnswer = $q->answers->firstWhere('is_correct', true);
                $selectedAnswer = $resp->selectedAnswer;
            @endphp
            <div class="card" style="padding:20px;">
                {{-- Тагт + сэдэв --}}
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
                    @if($q->subject)
                        <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                     background:{{ $q->subject->color ?? '#6366f1' }}20;
                                     color:{{ $q->subject->color ?? '#6366f1' }};font-weight:700;">
                            {{ $q->subject->icon ?? '📖' }} {{ $q->subject->name_mn ?? '' }}
                        </span>
                    @endif
                    @if($q->topic)
                        <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                     background:rgba(148,163,184,.1);color:#94a3b8;">
                            📂 {{ $q->topic->name_mn ?? '' }}
                        </span>
                    @endif
                    @if($q->difficulty)
                        @php
                            $dc = match($q->difficulty) {
                                'easy'   => ['#10b981', '🟢 Хялбар'],
                                'medium' => ['#f59e0b', '🟡 Дунд'],
                                'hard'   => ['#ef4444', '🔴 Хэцүү'],
                                default  => ['#94a3b8', '—'],
                            };
                        @endphp
                        <span style="font-size:11px;padding:3px 10px;border-radius:99px;
                                     background:{{ $dc[0] }}15;color:{{ $dc[0] }};font-weight:700;">{{ $dc[1] }}</span>
                    @endif
                </div>

                {{-- Асуулт --}}
                <div style="font-size:14px;color:var(--text);line-height:1.7;margin-bottom:14px;font-weight:600;">
                    {{ $q->body }}
                </div>

                {{-- Сонголтууд --}}
                <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;">
                    @foreach($q->answers as $ans)
                        @php
                            $isMine    = $selectedAnswer && $selectedAnswer->id === $ans->id;
                            $isCorrect = $ans->is_correct;
                            $bg     = 'var(--surface-2)';
                            $bord   = 'var(--border)';
                            $col    = 'var(--text)';
                            $marker = '';
                            if ($isCorrect) {
                                $bg = 'rgba(16,185,129,.08)'; $bord = 'rgba(16,185,129,.3)'; $col = '#10b981';
                                $marker = ' ✓';
                            }
                            if ($isMine && !$isCorrect) {
                                $bg = 'rgba(239,68,68,.08)'; $bord = 'rgba(239,68,68,.3)'; $col = '#ef4444';
                                $marker = ' ← Таны хариулт';
                            }
                            if ($isMine && $isCorrect) $marker = ' ← Таны хариулт ✓';
                        @endphp
                        <div style="padding:10px 14px;border:1px solid {{ $bord }};border-radius:8px;
                                    background:{{ $bg }};display:flex;align-items:center;gap:10px;">
                            <span style="font-weight:800;color:{{ $col }};">{{ $ans->label }}.</span>
                            <span style="flex:1;color:{{ $col }};">{{ $ans->body }}</span>
                            @if($marker)
                                <span style="font-size:11px;font-weight:700;color:{{ $col }};">{{ $marker }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Тайлбар --}}
                @if($q->explanation)
                    <div style="padding:12px 14px;background:rgba(99,102,241,.04);
                                border-left:3px solid #6366f1;border-radius:6px;">
                        <div style="font-size:11px;font-weight:700;color:#a5b4fc;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">
                            💡 Тайлбар
                        </div>
                        <div style="font-size:13px;color:var(--text-2);line-height:1.6;">
                            {{ $q->explanation }}
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    @endif
</div>
@endsection
