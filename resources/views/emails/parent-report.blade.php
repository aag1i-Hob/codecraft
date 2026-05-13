<!DOCTYPE html>
<html lang="mn">
<head>
<meta charset="UTF-8">
<style>
  body{font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:0;}
  .wrap{max-width:600px;margin:30px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;}
  .header{background:linear-gradient(135deg,#6366f1,#8b5cf6);padding:28px 30px;text-align:center;}
  .header h1{margin:0;color:#fff;font-size:22px;}
  .header p{margin:6px 0 0;color:rgba(255,255,255,.75);font-size:13px;}
  .body{padding:28px 30px;}
  .stat-row{display:flex;gap:12px;margin-bottom:20px;}
  .stat-box{flex:1;background:#f9fafb;border-radius:10px;padding:14px;text-align:center;border:1px solid #e5e7eb;}
  .stat-val{font-size:22px;font-weight:900;color:#6366f1;margin:0;}
  .stat-lbl{font-size:11px;color:#9ca3af;margin:4px 0 0;}
  .section-title{font-size:14px;font-weight:800;color:#111;margin:20px 0 10px;}
  .subject-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f3f4f6;}
  .bar-wrap{flex:1;margin:0 12px;background:#f3f4f6;border-radius:99px;height:6px;}
  .bar{height:6px;border-radius:99px;}
  .weak-item{background:#fef2f2;border-left:3px solid #ef4444;padding:8px 12px;border-radius:4px;margin-bottom:6px;}
  .weak-item span{font-size:12px;color:#374151;}
  .weak-item b{color:#ef4444;}
  .note-box{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:14px;margin-top:16px;}
  .footer{background:#f9fafb;padding:18px 30px;text-align:center;font-size:11px;color:#9ca3af;border-top:1px solid #e5e7eb;}
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>📊 Суралцах явцын тайлан</h1>
    <p>{{ $student->name }} · {{ now()->format('Y.m.d') }}</p>
  </div>
  <div class="body">
    <p style="font-size:14px;color:#374151;margin:0 0 20px;">Таны хүүхэд <strong>{{ $student->name }}</strong>-ийн сүүлийн <strong>{{ $request->period_days }}</strong> хоногийн суралцах явцын тайланг хүргэж байна.</p>

    {{-- Stats --}}
    <div class="stat-row">
      <div class="stat-box">
        <p class="stat-val">{{ $sessions->count() }}</p>
        <p class="stat-lbl">Нийт шалгалт</p>
      </div>
      <div class="stat-box">
        <p class="stat-val" style="color:{{ $sessions->avg('percentage') >= 60 ? '#10b981' : '#ef4444' }};">{{ round($sessions->avg('percentage') ?? 0) }}%</p>
        <p class="stat-lbl">Дундаж оноо</p>
      </div>
      <div class="stat-box">
        <p class="stat-val" style="color:#f59e0b;">Lv.{{ $student->level }}</p>
        <p class="stat-lbl">Түвшин</p>
      </div>
      <div class="stat-box">
        <p class="stat-val" style="color:#8b5cf6;">{{ number_format($student->xp_points) }}</p>
        <p class="stat-lbl">XP оноо</p>
      </div>
    </div>

    {{-- Subject accuracy --}}
    @if($subjectStats->isNotEmpty())
    <div class="section-title">📚 Хичээл тус бүрийн гүйцэтгэл</div>
    @foreach($subjectStats as $s)
    @php $acc = round($s->accuracy); $c = $acc>=70?'#10b981':($acc>=50?'#f59e0b':'#ef4444'); @endphp
    <div class="subject-row">
      <span style="font-size:13px;color:#374151;min-width:120px;">{{ $s->name_mn }}</span>
      <div class="bar-wrap"><div class="bar" style="width:{{ min(100,$acc) }}%;background:{{ $c }};"></div></div>
      <span style="font-size:13px;font-weight:700;color:{{ $c }};min-width:40px;text-align:right;">{{ $acc }}%</span>
    </div>
    @endforeach
    @endif

    {{-- Weak topics --}}
    @if($weakTopics->isNotEmpty())
    <div class="section-title">⚠️ Анхаарал хандуулах сэдвүүд</div>
    @foreach($weakTopics as $wt)
    <div class="weak-item">
      <span>{{ $wt->topic->subject->name_mn ?? '' }} → <strong>{{ $wt->topic->name_mn ?? '—' }}</strong> — <b>{{ round($wt->accuracy_rate) }}% зөвшил</b></span>
    </div>
    @endforeach
    @endif

    {{-- Teacher note --}}
    @if($request->notes)
    <div class="note-box">
      <div style="font-size:12px;font-weight:700;color:#15803d;margin-bottom:6px;">👨‍🏫 Багшийн тэмдэглэл</div>
      <div style="font-size:13px;color:#374151;">{{ $request->notes }}</div>
    </div>
    @endif
  </div>
  <div class="footer">
    Энэхүү тайланг EYESH платформын багш автоматаар үүсгэсэн болно.<br>
    © {{ date('Y') }} EYESH — ЭЕШ бэлтгэх платформ
  </div>
</div>
</body>
</html>
