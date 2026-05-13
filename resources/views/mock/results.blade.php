@extends('layouts.app')
@section('title','Mock шалгалтын дүн')
@section('page-title','📊 Mock шалгалтын дүн')

@section('content')
<div style="max-width:800px;margin:0 auto;display:flex;flex-direction:column;gap:20px;">

@php
$gc=['A'=>['#34d399','rgba(16,185,129,0.1)','rgba(16,185,129,0.3)','🏆','Гайхалтай!'],
     'B'=>['#60a5fa','rgba(59,130,246,0.1)','rgba(59,130,246,0.3)','⭐','Маш сайн!'],
     'C'=>['#fbbf24','rgba(245,158,11,0.1)','rgba(245,158,11,0.3)','👍','Дунд зэрэг'],
     'D'=>['#fb923c','rgba(249,115,22,0.1)','rgba(249,115,22,0.3)','📚','Дахин хичээл'],
     'F'=>['#f87171','rgba(239,68,68,0.1)','rgba(239,68,68,0.3)','💪','Үргэлжлүүлэх']];
$g = $gc[$session->grade] ?? $gc['F'];
@endphp

{{-- Hero --}}
<div style="background:{{ $g[1] }};border:1px solid {{ $g[2] }};border-radius:20px;padding:36px;text-align:center;">
  <div style="font-size:52px;margin-bottom:12px;">{{ $g[3] }}</div>
  <div style="font-family:'Syne',sans-serif;font-size:5rem;font-weight:900;color:{{ $g[0] }};line-height:1;">{{ $session->grade }}</div>
  <div style="font-size:18px;font-weight:800;color:var(--text);margin:8px 0;">{{ $g[4] }}</div>
  <div style="font-family:'Syne',sans-serif;font-size:3rem;font-weight:900;color:var(--text);">{{ $session->percentage }}%</div>
  <div style="display:flex;justify-content:center;gap:32px;margin-top:20px;flex-wrap:wrap;">
    @foreach([['✅',$session->score.'/'.$session->total_questions,'Зөв хариулт'],['⏱',$session->time_taken_formatted,'Хугацаа'],['⚡','+50 XP','Олсон оноо'],['🎯',$session->passed?'Тэнцсэн':'Тэнцээгүй','Үр дүн']] as [$ic,$v,$l])
    <div style="text-align:center;">
      <div style="font-size:18px;margin-bottom:3px;">{{ $ic }}</div>
      <div style="font-size:16px;font-weight:900;color:var(--text);">{{ $v }}</div>
      <div style="font-size:11px;color:var(--text-3);text-transform:uppercase;letter-spacing:0.05em;">{{ $l }}</div>
    </div>
    @endforeach
  </div>
</div>

{{-- ЭЕШ Score estimate --}}
<div class="card" style="padding:20px;">
  <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📈 ЭЕШ-ийн оноогоор тооцвол</div>
  @php
  $eexScore = round($session->percentage * 100 / 100);
  $percentile = $session->percentage >= 90 ? '90+' : ($session->percentage >= 75 ? '70-90' : ($session->percentage >= 60 ? '50-70' : '50-аас доош'));
  @endphp
  <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;text-align:center;">
    <div style="background:var(--surface-2);border-radius:12px;padding:16px;">
      <div style="font-size:24px;font-weight:900;color:#6366f1;">{{ $session->percentage }}%</div>
      <div style="font-size:12px;color:var(--text-3);margin-top:4px;">Таны оноо</div>
    </div>
    <div style="background:var(--surface-2);border-radius:12px;padding:16px;">
      <div style="font-size:24px;font-weight:900;color:#f59e0b;">{{ $percentile }}</div>
      <div style="font-size:12px;color:var(--text-3);margin-top:4px;">Перцентиль</div>
    </div>
    <div style="background:var(--surface-2);border-radius:12px;padding:16px;">
      <div style="font-size:24px;font-weight:900;color:{{ $session->passed ? '#34d399' : '#f87171' }};">{{ $session->passed ? '✅' : '❌' }}</div>
      <div style="font-size:12px;color:var(--text-3);margin-top:4px;">60% босго</div>
    </div>
  </div>
</div>

{{-- Wrong by topic --}}
@if($wrongByTopic->isNotEmpty())
<div class="card" style="padding:20px;">
  <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">🎯 Сайжруулах шаардлагатай сэдвүүд</div>
  <div style="display:flex;flex-wrap:wrap;gap:8px;">
    @foreach($wrongByTopic as $topic => $responses)
    <div style="background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2);border-radius:10px;padding:8px 14px;font-size:13px;font-weight:700;color:#fca5a5;">
      {{ $topic }} · {{ $responses->count() }} алдаа
    </div>
    @endforeach
  </div>
</div>
@endif

{{-- Difficulty breakdown --}}
<div class="card" style="padding:20px;">
  <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">📊 Хүндрэлийн түвшингээр</div>
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
    @foreach(['easy'=>['Хялбар','#34d399'],'medium'=>['Дунд','#fbbf24'],'hard'=>['Хэцүү','#f87171']] as $diff=>[$label,$color])
    @php
    $group = $byDifficulty->get($diff, collect());
    $correct = $group->where('is_correct',true)->count();
    $total_d = $group->count();
    $pct = $total_d > 0 ? round($correct/$total_d*100) : 0;
    @endphp
    <div style="background:var(--surface-2);border-radius:12px;padding:16px;text-align:center;">
      <div style="font-size:20px;font-weight:900;color:{{ $color }};">{{ $pct }}%</div>
      <div style="font-size:12px;font-weight:700;color:var(--text);margin:4px 0;">{{ $label }}</div>
      <div style="font-size:11px;color:var(--text-3);">{{ $correct }}/{{ $total_d }}</div>
    </div>
    @endforeach
  </div>
</div>


{{-- Алдсан бодлогуудын дэлгэрэнгүй analyze --}}
@php $wrongResponses = $session->responses->where('is_correct', false); @endphp
@if($wrongResponses->isNotEmpty())
<div class="card" style="padding:20px;">
  <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:4px;">❌ Алдсан бодлогууд</div>
  <div style="font-size:12px;color:var(--text-3);margin-bottom:16px;">{{ $wrongResponses->count() }} бодлогод алдсан байна</div>
  <div style="display:flex;flex-direction:column;gap:16px;">
    @foreach($wrongResponses as $resp)
    @php
      $correctAns = $resp->question->answers->firstWhere('is_correct', true);
      $selectedAns = $resp->selected_answer_id
        ? $resp->question->answers->firstWhere('id', $resp->selected_answer_id)
        : null;
    @endphp
    <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:18px;">
      {{-- Topic --}}
      @if($resp->question->topic)
      <div style="font-size:11px;font-weight:700;color:#a5b4fc;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:8px;">
        {{ $resp->question->topic->name_mn }}
      </div>
      @endif
      {{-- Question --}}
      <div style="font-size:14px;font-weight:600;color:var(--text);line-height:1.6;margin-bottom:14px;">
        {{ $resp->question->body }}
      </div>
      {{-- Selected (буруу) --}}
      @if($selectedAns)
      <div style="display:flex;align-items:center;gap:10px;padding:10px 14px;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.25);border-radius:8px;margin-bottom:8px;">
        <span style="width:26px;height:26px;flex-shrink:0;border-radius:6px;background:#ef4444;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;color:#fff;">{{ $selectedAns->label }}</span>
        <span style="font-size:13px;color:#fca5a5;">{{ $selectedAns->body }}</span>
        <span style="margin-left:auto;font-size:11px;color:#f87171;font-weight:700;">Таны хариулт</span>
      </div>
      @endif
      {{-- Correct --}}
      @if($correctAns)
      <div style="display:flex;align-items:center;gap:10px;padding:10px 14px;background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.25);border-radius:8px;">
        <span style="width:26px;height:26px;flex-shrink:0;border-radius:6px;background:#10b981;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;color:#fff;">{{ $correctAns->label }}</span>
        <span style="font-size:13px;color:#6ee7b7;">{{ $correctAns->body }}</span>
        <span style="margin-left:auto;font-size:11px;color:#34d399;font-weight:700;">Зөв хариулт</span>
      </div>
      @endif
      {{-- Explanation --}}
      @if($resp->question->explanation || $resp->question->ai_explanation)
      <div style="margin-top:12px;padding:12px 14px;background:rgba(99,102,241,0.06);border-left:3px solid #6366f1;border-radius:0 8px 8px 0;">
        <div style="font-size:11px;font-weight:800;color:#818cf8;margin-bottom:4px;">📖 ТАЙЛБАР</div>
        <div style="font-size:13px;color:var(--text-2);line-height:1.7;">{{ $resp->question->explanation ?: $resp->question->ai_explanation }}</div>
      </div>
      @endif
    </div>
    @endforeach
  </div>
</div>
@endif

{{-- Actions --}}
<div style="display:flex;gap:12px;flex-wrap:wrap;">
  <a href="{{ route('mock.index') }}" class="btn btn-primary" style="flex:1;justify-content:center;padding:14px;">🔄 Дахин шалгалт өгөх</a>
  <a href="{{ route('dashboard') }}" class="btn btn-ghost" style="flex:1;justify-content:center;padding:14px;">🏠 Хянах самбар</a>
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
