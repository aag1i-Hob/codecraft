@extends('layouts.app')
@section('title', 'Шалгалтын үр дүн')
@section('page-title', 'Үр дүн')

@section('content')

@php
    $pct   = round($session->percentage);
    $pass  = $pct >= ($session->exam->passing_score ?? 60);
    $grade = $pct >= 90 ? 'A' : ($pct >= 80 ? 'B' : ($pct >= 70 ? 'C' : ($pct >= 60 ? 'D' : 'F')));
    $emoji = $pct >= 90 ? '🏆' : ($pct >= 70 ? '✅' : ($pct >= 50 ? '📊' : '💪'));
@endphp

{{-- Result hero --}}
<div class="ey-result-hero ey-mb-lg">
    <div style="position: relative; z-index: 1;">
        <div style="font-size: 48px; margin-bottom: 12px;">{{ $emoji }}</div>
        <div class="ey-result-score {{ $pass ? 'pass' : 'fail' }}">{{ $pct }}%</div>
        <div style="font-family: var(--font-heading); font-size: 20px; font-weight: 700; color: rgba(255,255,255,.85); margin: 8px 0 4px;">
            {{ $pass ? 'Тэнцсэн!' : 'Дахин оролдоорой' }}
        </div>
        <div style="font-size: 14px; color: rgba(255,255,255,.5);">
            {{ $session->exam->title_mn ?? $session->exam->title }}
        </div>
        <div style="display: flex; justify-content: center; gap: 20px; margin-top: 20px;">
            <div style="text-align: center;">
                <div style="font-family: var(--font-heading); font-size: 24px; font-weight: 800; color: var(--green);">{{ $session->score }}</div>
                <div style="font-size: 11px; color: rgba(255,255,255,.4);">Зөв</div>
            </div>
            <div style="text-align: center;">
                <div style="font-family: var(--font-heading); font-size: 24px; font-weight: 800; color: var(--accent2);">{{ $session->total_questions - $session->score }}</div>
                <div style="font-size: 11px; color: rgba(255,255,255,.4);">Буруу</div>
            </div>
            <div style="text-align: center;">
                <div style="font-family: var(--font-heading); font-size: 24px; font-weight: 800; color: #fff;">{{ gmdate('i:s', $session->time_taken ?? 0) }}</div>
                <div style="font-size: 11px; color: rgba(255,255,255,.4);">Хугацаа</div>
            </div>
            <div style="text-align: center;">
                <div style="font-family: var(--font-heading); font-size: 24px; font-weight: 800; color: var(--gold);">{{ $grade }}</div>
                <div style="font-size: 11px; color: rgba(255,255,255,.4);">Үнэлгээ</div>
            </div>
        </div>
        <div style="display: flex; justify-content: center; gap: 10px; margin-top: 20px;">
            <form method="POST" action="{{ route('exams.start', $session->exam) }}" onsubmit="return confirm('Дахин өгөх үү?')">
                @csrf
                <button type="submit" class="ey-btn ey-btn-primary">🔄 Дахин өгөх</button>
            </form>
            <a href="{{ route('exams.index') }}" class="ey-btn" style="background: rgba(255,255,255,.1); color: #fff; border: 1px solid rgba(255,255,255,.15);">← Тестүүд</a>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 300px; gap: 20px; align-items: start;">
<div>

    {{-- Wrong by topic --}}
    @if($wrongByTopic->isNotEmpty())
    <div class="ey-card ey-mb-lg">
        <div class="ey-card-header">
            <span class="ey-card-title">⚠️ Сул сэдвүүд</span>
            <a href="{{ route('ai.chat') }}" class="ey-btn ey-btn-sm" style="background: #ede9fe; color: #7c3aed; border: none;">🤖 AI тусламж</a>
        </div>
        <div class="ey-card-body ey-stack">
            @foreach($wrongByTopic as $topic => $responses)
            <div class="ey-weak-item">
                <div style="flex: 1;">
                    <div style="font-size: 13px; font-weight: 600; color: var(--brand);">{{ $topic }}</div>
                    <div style="font-size: 11px; color: var(--text-muted);">{{ $responses->count() }} буруу хариулт</div>
                </div>
                <div class="ey-weak-pct">{{ $responses->count() }}❌</div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- All questions review --}}
    <div class="ey-card">
        <div class="ey-card-header">
            <span class="ey-card-title">📋 Асуулт бүрийн дүн</span>
        </div>
        <div style="display: flex; flex-direction: column;">
            @foreach($session->responses as $idx => $resp)
            @php $isCorrect = $resp->is_correct; @endphp
            <div style="padding: 16px 20px; border-bottom: .5px solid var(--border-light);">
                <div style="display: flex; align-items: flex-start; gap: 12px; margin-bottom: 10px;">
                    <div style="width: 28px; height: 28px; border-radius: 50%; background: {{ $isCorrect ? '#d1fae5' : '#fee2e2' }}; color: {{ $isCorrect ? 'var(--green)' : 'var(--red)' }}; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; flex-shrink: 0;">
                        {{ $isCorrect ? '✓' : '✗' }}
                    </div>
                    <div style="flex: 1;">
                        <div style="font-size: 13px; color: var(--brand); line-height: 1.5;">{{ $resp->question->body }}</div>
                    </div>
                </div>

                <div style="margin-left: 40px;">
                    @foreach($resp->question->answers as $ans)
                    @php
                        $isSelected = $resp->selected_answer_id == $ans->id;
                        $isRight    = $ans->is_correct;
                        $bg = $isRight ? '#d1fae5' : ($isSelected && !$isRight ? '#fee2e2' : 'var(--border-light)');
                        $color = $isRight ? 'var(--green)' : ($isSelected && !$isRight ? 'var(--red)' : 'var(--text-muted)');
                    @endphp
                    <div style="display: flex; align-items: center; gap: 8px; padding: 7px 10px; border-radius: 8px; background: {{ $bg }}; margin-bottom: 4px;">
                        <span style="font-family: var(--font-heading); font-size: 11px; font-weight: 800; color: {{ $color }}; min-width: 14px;">{{ $ans->label }}</span>
                        <span style="font-size: 12px; color: {{ $isRight ? 'var(--green)' : ($isSelected && !$isRight ? 'var(--red)' : 'var(--text)') }};">{{ $ans->body }}</span>
                        @if($isRight) <span style="margin-left: auto; font-size: 11px; font-weight: 700; color: var(--green);">✓ Зөв</span> @endif
                        @if($isSelected && !$isRight) <span style="margin-left: auto; font-size: 11px; font-weight: 700; color: var(--red);">✗ Таны сонголт</span> @endif
                    </div>
                    @endforeach

                    {{-- Тайлбар --}}
                    @if($resp->question->explanation || $resp->question->ai_explanation)
                    <div style="margin-top:12px;padding:14px 16px;border-radius:10px;background:rgba(99,102,241,0.06);border:1.5px solid rgba(99,102,241,0.15);">
                        <div style="font-size:11px;font-weight:800;color:#818cf8;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:6px;">📖 Тайлбар</div>
                        <div style="font-size:13px;color:var(--text);line-height:1.7;">{{ $resp->question->explanation ?: $resp->question->ai_explanation }}</div>
                    </div>
                    @endif
                    {{-- AI explanation button (тайлбар байхгүй үед) --}}
                    @if(!$isCorrect && !$resp->question->explanation && !$resp->question->ai_explanation)
                    <div style="margin-top: 8px;">
                        <button class="ey-ai-explain-btn ey-btn ey-btn-sm" style="background: #ede9fe; color: #7c3aed; border: none;"
                            data-question-id="{{ $resp->question->id }}"
                            data-selected-answer="{{ $resp->selected_answer_id }}">
                            🤖 AI тайлбар авах
                        </button>
                        <div id="ey-explanation-{{ $resp->question->id }}" class="d-none" style="margin-top: 8px;"></div>
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>

</div>

{{-- Sidebar --}}
<div style="position: sticky; top: 80px;" class="ey-stack-md">
    <div class="ey-card">
        <div class="ey-card-header"><span class="ey-card-title">📈 Дэлгэрэнгүй</span></div>
        <div class="ey-card-body ey-stack">
            <div>
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Нийт асуулт</div>
                <div style="font-family: var(--font-heading); font-size: 18px; font-weight: 800; color: var(--brand);">{{ $session->total_questions }}</div>
            </div>
            <div>
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Зөв хариулт</div>
                <div style="font-family: var(--font-heading); font-size: 18px; font-weight: 800; color: var(--green);">{{ $session->score }}</div>
            </div>
            <div>
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Буруу хариулт</div>
                <div style="font-family: var(--font-heading); font-size: 18px; font-weight: 800; color: var(--red);">{{ $session->total_questions - $session->score }}</div>
            </div>
            <div>
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Зарцуулсан хугацаа</div>
                <div style="font-family: var(--font-heading); font-size: 18px; font-weight: 800; color: var(--accent);">{{ gmdate('i:s', $session->time_taken ?? 0) }}</div>
            </div>
            <div class="ey-divider"></div>
            <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Үнэлгээ</div>
            <div style="font-family: var(--font-heading); font-size: 28px; font-weight: 800; color: {{ $pass ? 'var(--green)' : 'var(--red)' }}; text-align: center;">{{ $grade }}</div>
            <div class="ey-progress">
                <div class="ey-progress-fill {{ $pass ? 'green' : 'red' }}" style="width: {{ $pct }}%;"></div>
            </div>
        </div>
    </div>

    <a href="{{ route('exams.index') }}" class="ey-btn ey-btn-dark ey-btn-full">← Шалгалт руу буцах</a>
    <a href="{{ route('exams.history') }}" class="ey-btn ey-btn-outline ey-btn-full">📋 Бүх түүх</a>
</div>
</div>

@endsection

@push('scripts')
<script>
window.addEventListener('load', function() {
    if (typeof mascotShowResults === 'function') {
        mascotShowResults({{ round($session->percentage) }});
    }
});
</script>
@endpush
