@extends('layouts.app')
@section('title','Аналитик')
@section('page-title','📈 Дэлгэрэнгүй аналитик')
@section('page-subtitle','Таны суралцах явцын бүрэн дүн шинжилгээ')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

{{-- ── ЭЕШ Countdown + Нийт статистик ───────────────────────── --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;">

  @if($stats['days_until_exam'] !== null && $stats['days_until_exam'] > 0)
  <div class="ey-card-dark" style="text-align:center;padding:22px 14px;grid-column:span 2;min-width:0;">
    <div style="font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:rgba(255,255,255,.4);margin-bottom:8px;">ЭЕШ хүртэл</div>
    <div style="font-family:var(--font-heading);font-size:42px;font-weight:700;color:#fff;line-height:1;letter-spacing:-.03em;">{{ $stats['days_until_exam'] }}</div>
    <div style="font-size:11px;color:rgba(255,255,255,.45);margin-top:5px;">хоног үлдсэн</div>
  </div>
  @endif

  @foreach([
    ['📝', $stats['total_exams'],              'Нийт тест'],
    ['📊', $stats['average_score'].'%',        'Дундаж'],
    ['🏆', $stats['best_score'].'%',           'Хамгийн өндөр'],
    ['🎯', $stats['total_mock'],               'Mock шалгалт'],
    ['🔥', $stats['streak'],                   'Дараалал'],
    ['⭐', number_format($stats['total_xp']),  'XP'],
  ] as [$icon,$val,$lbl])
  <div class="ey-card" style="text-align:center;padding:18px 10px;">
    <div style="font-size:20px;margin-bottom:6px;">{{ $icon }}</div>
    <div style="font-size:20px;font-weight:900;color:var(--text);line-height:1;">{{ $val }}</div>
    <div style="font-size:11px;color:var(--text-3);margin-top:4px;">{{ $lbl }}</div>
  </div>
  @endforeach
</div>

{{-- ── 800 оноогийн блок ──────────────────────────────────────── --}}
@if($stats['avg_eyesh_800'] > 0 || $stats['best_eyesh_800'] > 0)
<div class="ey-card-dark" style="padding:24px;">
  <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;">
    <div style="width:4px;height:22px;background:linear-gradient(to bottom,#f59e0b,#fbbf24);border-radius:99px;"></div>
    <h2 style="font-size:15px;font-weight:900;color:#fff;margin:0;">🎯 800 оноогийн үнэлгээ</h2>
    <span style="font-size:11px;color:rgba(255,255,255,.4);">Mock шалгалтуудаас тооцоолов</span>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;">

    {{-- Gauge --}}
    <div style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:20px;text-align:center;">
      <div style="font-size:10px;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.06em;margin-bottom:12px;">Дундаж оноо</div>
      <div style="position:relative;width:96px;height:96px;margin:0 auto 10px;">
        <svg viewBox="0 0 100 100" style="transform:rotate(-90deg);">
          <circle cx="50" cy="50" r="40" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="10"/>
          <circle cx="50" cy="50" r="40" fill="none" stroke="#f59e0b" stroke-width="10"
                  stroke-dasharray="{{ round($stats['avg_eyesh_800'] / 800 * 251.2, 1) }} 251.2"
                  stroke-linecap="round"/>
        </svg>
        <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;">
          <span style="font-size:22px;font-weight:900;color:#fff;">{{ round($stats['avg_eyesh_800']) }}</span>
          <span style="font-size:9px;color:rgba(255,255,255,.4);">/800</span>
        </div>
      </div>
      <div style="font-size:11px;color:rgba(255,255,255,.5);">Нийт дундаж</div>
    </div>

    {{-- Best + trend --}}
    <div style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:20px;text-align:center;">
      <div style="font-size:10px;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.06em;margin-bottom:12px;">Хамгийн өндөр</div>
      <div style="font-family:var(--font-heading);font-size:44px;font-weight:700;color:#fbbf24;line-height:1;margin-bottom:4px;">{{ round($stats['best_eyesh_800']) }}</div>
      <div style="font-size:11px;color:rgba(255,255,255,.35);">/ 800 оноо</div>
      <div style="margin-top:12px;font-size:12px;font-weight:700;color:{{ $stats['score_trend'] >= 0 ? '#34d399' : '#f87171' }};">
        {{ $stats['score_trend'] >= 0 ? '↑' : '↓' }} {{ abs(round($stats['score_trend'],1)) }}% нэг сарын өмнөхтэй
      </div>
    </div>

    {{-- Per-subject eyesh breakdown --}}
    @php $subjectsWithEyesh = $subjectStats->where('avg_eyesh','>',0)->sortByDesc('avg_eyesh')->take(4); @endphp
    @if($subjectsWithEyesh->isNotEmpty())
    <div style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:20px;">
      <div style="font-size:10px;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.06em;margin-bottom:12px;">Хичээлээр</div>
      @foreach($subjectsWithEyesh as $s)
      @php $pct = $s->blueprint_weight > 0 ? min(100, round($s->avg_eyesh / $s->blueprint_weight * 100)) : 0; @endphp
      <div style="margin-bottom:8px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
          <span style="font-size:11px;color:rgba(255,255,255,.7);">{{ $s->icon ?? '' }} {{ $s->name_mn }}</span>
          <span style="font-size:11px;font-weight:800;color:{{ $s->color ?? '#818cf8' }};">{{ round($s->avg_eyesh) }}</span>
        </div>
        <div style="height:4px;background:rgba(255,255,255,.06);border-radius:99px;">
          <div style="height:100%;width:{{ $pct }}%;background:{{ $s->color ?? '#6366f1' }};border-radius:99px;"></div>
        </div>
      </div>
      @endforeach
    </div>
    @endif
  </div>
</div>
@endif

{{-- ── Ахицын графикууд ────────────────────────────────────────── --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">

  <div class="ey-card" style="padding:22px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
      <div style="font-size:14px;font-weight:800;color:var(--text);">📅 Сарын ахиц</div>
      <div style="display:flex;gap:10px;font-size:11px;color:var(--text-3);">
        <span style="display:flex;align-items:center;gap:4px;"><span style="width:10px;height:3px;background:#6366f1;display:inline-block;border-radius:2px;"></span>%</span>
        <span style="display:flex;align-items:center;gap:4px;"><span style="width:10px;height:3px;background:#f59e0b;display:inline-block;border-radius:2px;"></span>800оноо</span>
      </div>
    </div>
    <canvas id="trendChart" height="160"></canvas>
    @if($monthlyTrend->isEmpty())
    <div style="text-align:center;padding:32px;font-size:13px;color:var(--text-3);">Өгөгдөл байхгүй</div>
    @endif
  </div>

  <div class="ey-card" style="padding:22px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">📊 Оноогийн тархалт</div>
    <canvas id="distChart" height="160"></canvas>
    @if($scoreDistribution->isEmpty())
    <div style="text-align:center;padding:32px;font-size:13px;color:var(--text-3);">Өгөгдөл байхгүй</div>
    @endif
  </div>
</div>

@if($weeklyProgress->isNotEmpty())
<div class="ey-card" style="padding:22px;">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);">📈 Сүүлийн 28 хоногийн ахиц</div>
    <span style="font-size:11px;color:var(--text-3);">Өдөр тус бүрийн дундаж</span>
  </div>
  <canvas id="weeklyChart" height="110"></canvas>
</div>
@endif

{{-- ── Хичээл тус бүрийн гүйцэтгэл ───────────────────────────── --}}
<div class="ey-card" style="padding:22px;">
  <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">📚 Хичээл тус бүрийн гүйцэтгэл</div>
  @forelse($subjectStats->sortByDesc('avg_score') as $s)
  @php
    $avg   = round($s->avg_score ?? 0);
    $best  = round($s->best_score ?? 0);
    $eyesh = round($s->avg_eyesh ?? 0);
    $w     = $s->blueprint_weight ?? 100;
    $color = $s->color ?? '#6366f1';
  @endphp
  <div style="margin-bottom:16px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;flex-wrap:wrap;gap:6px;">
      <div style="display:flex;align-items:center;gap:8px;">
        <span style="font-size:16px;">{{ $s->icon ?? '📚' }}</span>
        <span style="font-size:13px;font-weight:700;color:var(--text);">{{ $s->name_mn }}</span>
        <span style="font-size:11px;color:var(--text-3);background:var(--surface-2);padding:2px 7px;border-radius:99px;border:1px solid var(--border);">{{ $s->total_exams }} тест</span>
      </div>
      <div style="display:flex;align-items:center;gap:14px;">
        <div style="text-align:right;">
          <div style="font-size:10px;color:var(--text-muted);">Дундаж</div>
          <div style="font-size:15px;font-weight:900;color:{{ $color }};">{{ $avg }}%</div>
        </div>
        @if($eyesh > 0)
        <div style="text-align:right;padding-left:14px;border-left:1px solid var(--border);">
          <div style="font-size:10px;color:var(--text-muted);">800 оноо</div>
          <div style="font-size:15px;font-weight:900;color:#f59e0b;">{{ $eyesh }}<span style="font-size:10px;color:var(--text-muted);">/{{ $w }}</span></div>
        </div>
        @endif
      </div>
    </div>
    <div style="height:7px;background:rgba(99,102,241,.06);border-radius:99px;overflow:hidden;position:relative;">
      <div style="height:100%;border-radius:99px;width:{{ $avg }}%;background:{{ $color }};opacity:.85;transition:width 1s;"></div>
      @if($best > $avg)
      <div style="position:absolute;top:0;left:{{ $best }}%;transform:translateX(-50%);width:2px;height:100%;background:{{ $color }};opacity:.4;"></div>
      @endif
    </div>
    <div style="display:flex;justify-content:space-between;margin-top:3px;font-size:10px;color:var(--text-muted);">
      <span>0%</span>
      @if($best > $avg)<span style="color:{{ $color }};">Хамгийн өндөр: {{ $best }}%</span>@endif
      <span>100%</span>
    </div>
  </div>
  @empty
  <div style="text-align:center;padding:32px;color:var(--text-3);font-size:13px;">Шалгалт өгөөгүй байна</div>
  @endforelse
</div>

{{-- ── Сул + Хүчтэй сэдвүүд ──────────────────────────────────── --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
  <div class="ey-card" style="padding:22px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">⚠️ Сул сэдвүүд <span style="font-size:11px;color:var(--text-3);font-weight:400;">(&lt;60%)</span></div>
    @forelse($weakTopics as $wt)
    @php $acc = round($wt->accuracy_rate ?? 0); @endphp
    <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border-light);">
      <div>
        <div style="font-size:13px;font-weight:600;color:var(--text);">{{ $wt->topic?->name_mn ?? '—' }}</div>
        <div style="font-size:11px;color:var(--text-3);margin-top:2px;">{{ $wt->topic?->subject?->name_mn ?? '' }} · {{ $wt->total_attempts }} оролдлого</div>
      </div>
      <div style="text-align:right;">
        <div style="font-size:16px;font-weight:900;color:{{ $acc < 40 ? '#ef4444' : '#f59e0b' }};">{{ $acc }}%</div>
        <div style="width:56px;height:4px;background:rgba(239,68,68,.1);border-radius:99px;margin-top:3px;">
          <div style="height:100%;width:{{ $acc }}%;background:{{ $acc < 40 ? '#ef4444' : '#f59e0b' }};border-radius:99px;"></div>
        </div>
      </div>
    </div>
    @empty
    <div style="text-align:center;padding:24px;font-size:13px;color:var(--text-3);">🎉 Сул сэдэв алга!</div>
    @endforelse
  </div>

  <div class="ey-card" style="padding:22px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">💪 Хүчтэй сэдвүүд <span style="font-size:11px;color:var(--text-3);font-weight:400;">(&ge;80%)</span></div>
    @forelse($strongTopics as $st)
    @php $acc = round($st->accuracy_rate ?? 0); @endphp
    <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border-light);">
      <div>
        <div style="font-size:13px;font-weight:600;color:var(--text);">{{ $st->topic?->name_mn ?? '—' }}</div>
        <div style="font-size:11px;color:var(--text-3);margin-top:2px;">{{ $st->topic?->subject?->name_mn ?? '' }} · {{ $st->total_attempts }} оролдлого</div>
      </div>
      <div style="text-align:right;">
        <div style="font-size:16px;font-weight:900;color:#10b981;">{{ $acc }}%</div>
        <div style="width:56px;height:4px;background:rgba(16,185,129,.1);border-radius:99px;margin-top:3px;">
          <div style="height:100%;width:{{ $acc }}%;background:#10b981;border-radius:99px;"></div>
        </div>
      </div>
    </div>
    @empty
    <div style="text-align:center;padding:24px;font-size:13px;color:var(--text-3);">Хангалттай өгөгдөл байхгүй</div>
    @endforelse
  </div>
</div>

{{-- ── Идэвхийн хуанли ─────────────────────────────────────────── --}}
<div class="ey-card" style="padding:22px;">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
    <div style="font-size:14px;font-weight:800;color:var(--text);">📅 Идэвхийн хуанли (84 хоног)</div>
    <div style="display:flex;align-items:center;gap:5px;font-size:11px;color:var(--text-3);">
      <span>Бага</span>
      @foreach([0.07,0.2,0.4,0.65,0.9] as $a)
      <div style="width:12px;height:12px;border-radius:3px;background:rgba(99,102,241,{{ $a }});"></div>
      @endforeach
      <span>Их</span>
    </div>
  </div>
  <div id="heatmap" style="display:flex;gap:3px;flex-wrap:wrap;"></div>
</div>

{{-- ── Mock шалгалтын 800 оноо хүснэгт ──────────────────────────── --}}
@if($recentMockScores->isNotEmpty())
<div class="ey-card" style="padding:22px;">
  <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">🎯 Сүүлийн Mock шалгалтын 800 оноо</div>
  <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;">
      <thead>
        <tr>
          @foreach(['Хичээл','Жил','Хувилбар','Зөв','%','800 оноо','Огноо'] as $h)
          <th style="padding:8px 12px;font-size:10.5px;font-weight:700;color:var(--text-3);text-transform:uppercase;text-align:left;background:var(--surface-2);border-bottom:1px solid var(--border);">{{ $h }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @foreach($recentMockScores as $s)
        @php $col = $s->exam->subject?->color ?? '#6366f1'; @endphp
        <tr style="border-bottom:1px solid var(--border-light);">
          <td style="padding:10px 12px;font-size:13px;font-weight:600;color:{{ $col }};">{{ $s->exam->subject?->name_mn ?? '—' }}</td>
          <td style="padding:10px 12px;font-size:12px;color:var(--text-3);">{{ $s->exam->eyesh_year ?? '—' }}</td>
          <td style="padding:10px 12px;font-size:13px;font-weight:800;color:{{ $col }};">{{ $s->variant ?? '—' }}</td>
          <td style="padding:10px 12px;font-size:12px;color:var(--text-2);">{{ $s->score }}/{{ $s->total_questions }}</td>
          <td style="padding:10px 12px;font-size:13px;font-weight:700;color:var(--text);">{{ round($s->percentage) }}%</td>
          <td style="padding:10px 12px;">
            <span style="font-family:var(--font-heading);font-size:16px;font-weight:900;color:#f59e0b;">{{ round($s->eyesh_score ?? 0) }}</span>
            <span style="font-size:10px;color:var(--text-muted);">/{{ round($s->exam->subject?->blueprint_weight ?? 100) }}</span>
          </td>
          <td style="padding:10px 12px;font-size:11px;color:var(--text-3);">{{ \Carbon\Carbon::parse($s->completed_at)->format('Y.m.d') }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
(function(){
  var isDark = document.documentElement.getAttribute('data-theme') === 'dark'
               || window.matchMedia('(prefers-color-scheme:dark)').matches;
  var textColor = isDark ? 'rgba(255,255,255,0.55)' : 'rgba(0,0,0,0.55)';
  var gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
  Chart.defaults.color       = textColor;
  Chart.defaults.font.size   = 11;
  Chart.defaults.font.family = "'Inter',sans-serif";

  // ── Trend chart ──────────────────────────────────────────────
  var trendCtx = document.getElementById('trendChart');
  if (trendCtx) {
    var td = @json($monthlyTrend);
    new Chart(trendCtx, {
      type:'line',
      data:{
        labels: td.map(function(d){return d.month;}),
        datasets:[
          {label:'Дундаж (%)', data:td.map(function(d){return Math.round(d.avg_score*10)/10;}),
           borderColor:'#6366f1',backgroundColor:'rgba(99,102,241,.08)',borderWidth:2.5,
           pointRadius:4,pointBackgroundColor:'#6366f1',tension:.35,fill:true,yAxisID:'y'},
          {label:'800 оноо', data:td.map(function(d){return Math.round((d.avg_eyesh||0)*10)/10;}),
           borderColor:'#f59e0b',backgroundColor:'rgba(245,158,11,.05)',borderWidth:2,
           pointRadius:3,pointBackgroundColor:'#f59e0b',tension:.35,fill:false,yAxisID:'y1'},
        ],
      },
      options:{
        responsive:true, interaction:{mode:'index',intersect:false},
        plugins:{legend:{display:true,position:'top',labels:{boxWidth:12,padding:12}}},
        scales:{
          x:{grid:{color:gridColor}},
          y:{grid:{color:gridColor},min:0,max:100,ticks:{callback:function(v){return v+'%';}}},
          y1:{grid:{display:false},min:0,position:'right',ticks:{callback:function(v){return v;}}},
        },
      },
    });
  }

  // ── Dist chart ───────────────────────────────────────────────
  var distCtx = document.getElementById('distChart');
  if (distCtx) {
    var dd = @json($scoreDistribution);
    var brackets=[0,10,20,30,40,50,60,70,80,90,100];
    var counts=brackets.map(function(b){
      var f=dd.find(function(d){return parseInt(d.bracket)===b;});
      return f?f.count:0;
    });
    var colors=brackets.map(function(b){return b>=80?'#10b981':b>=60?'#f59e0b':'rgba(239,68,68,.65)';});
    new Chart(distCtx,{
      type:'bar',
      data:{labels:brackets.map(function(b){return b+'%';}),datasets:[{label:'Тест',data:counts,backgroundColor:colors,borderRadius:5}]},
      options:{responsive:true,plugins:{legend:{display:false}},
        scales:{x:{grid:{color:gridColor}},y:{grid:{color:gridColor},ticks:{stepSize:1}}}},
    });
  }

  // ── Weekly chart ─────────────────────────────────────────────
  var weekCtx = document.getElementById('weeklyChart');
  if (weekCtx) {
    var wd = @json($weeklyProgress);
    new Chart(weekCtx,{
      type:'line',
      data:{
        labels:wd.map(function(d){return d.date;}),
        datasets:[
          {label:'Дундаж (%)',data:wd.map(function(d){return Math.round(d.avg_score*10)/10;}),
           borderColor:'#6366f1',backgroundColor:'rgba(99,102,241,.05)',borderWidth:2,
           pointRadius:3,tension:.3,fill:true,yAxisID:'y'},
          {label:'Тест тоо',data:wd.map(function(d){return d.count;}),
           borderColor:'#10b981',borderWidth:1.5,pointRadius:2,tension:.3,
           borderDash:[4,3],yAxisID:'y1'},
        ],
      },
      options:{
        responsive:true,interaction:{mode:'index'},
        plugins:{legend:{display:true,position:'top',labels:{boxWidth:10,padding:10}}},
        scales:{
          x:{grid:{color:gridColor}},
          y:{grid:{color:gridColor},min:0,max:100,ticks:{callback:function(v){return v+'%';}}},
          y1:{grid:{display:false},position:'right',min:0},
        },
      },
    });
  }

  // ── Heatmap ───────────────────────────────────────────────────
  var actData = @json($activityData->pluck('count','date'));
  var hmap    = document.getElementById('heatmap');
  if (hmap) {
    for (var i=83;i>=0;i--) {
      var d=new Date(); d.setDate(d.getDate()-i);
      var key=d.toISOString().slice(0,10);
      var cnt=actData[key]||0;
      var alpha=cnt===0?0.05:cnt>=5?0.9:0.1+cnt*0.18;
      var cell=document.createElement('div');
      cell.title=key+': '+cnt+' тест';
      cell.style.cssText='width:13px;height:13px;border-radius:3px;background:rgba(99,102,241,'+alpha+');cursor:default;';
      hmap.appendChild(cell);
    }
  }
})();
</script>
@endpush
