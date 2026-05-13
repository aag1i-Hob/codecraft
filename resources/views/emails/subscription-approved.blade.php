<!DOCTYPE html>
<html lang="mn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Premium эрх идэвхжлээ</title>
<style>
  body { margin:0; padding:0; background:#f5f5f0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
  .wrap { max-width:560px; margin:40px auto; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,.08); }
  .header { background:#6366f1; padding:32px; text-align:center; }
  .header h1 { margin:0; color:#fff; font-size:24px; font-weight:600; }
  .header p { margin:8px 0 0; color:#c7d2fe; font-size:14px; }
  .body { padding:32px; }
  .body p { margin:0 0 16px; color:#374151; font-size:15px; line-height:1.6; }
  .info-box { background:#f0f0ff; border-radius:8px; padding:16px 20px; margin:20px 0; }
  .info-box .row { display:flex; justify-content:space-between; padding:6px 0; font-size:14px; color:#374151; border-bottom:1px solid #e0e0f8; }
  .info-box .row:last-child { border-bottom:none; }
  .info-box .label { color:#6b7280; }
  .info-box .value { font-weight:600; color:#4f46e5; }
  .btn { display:block; width:fit-content; margin:24px auto 0; background:#6366f1; color:#fff; text-decoration:none; padding:12px 32px; border-radius:8px; font-size:15px; font-weight:600; text-align:center; }
  .footer { background:#f9fafb; padding:20px 32px; text-align:center; font-size:12px; color:#9ca3af; border-top:1px solid #e5e7eb; }
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>🎉 Premium эрх идэвхжлээ!</h1>
    <p>CodeCraft — ЭЕШ бэлтгэх платформ</p>
  </div>
  <div class="body">
    <p>Сайн байна уу, <strong>{{ $user->name }}</strong>!</p>
    <p>Таны Premium гишүүнчлэл амжилттай баталгаажлаа. Одоо бүх Premium контент, AI тайлбар, Gap Analysis болон бусад онцлог функцуудыг бүрэн ашиглах боломжтой.</p>
    <div class="info-box">
      <div class="row"><span class="label">Багц</span><span class="value">{{ $subscription->plan_label }}</span></div>
      <div class="row"><span class="label">Эхэлсэн</span><span class="value">{{ $subscription->starts_at?->format('Y.m.d') }}</span></div>
      @if($subscription->expires_at)
      <div class="row"><span class="label">Дуусах хугацаа</span><span class="value">{{ $subscription->expires_at->format('Y.m.d') }}</span></div>
      @else
      <div class="row"><span class="label">Хугацаа</span><span class="value">Бүх цаг</span></div>
      @endif
    </div>
    <p>Асуулт байвал admin@codecraft.mn хаягаар холбогдоно уу.</p>
    <a href="{{ url('/dashboard') }}" class="btn">Дашбоард руу орох</a>
  </div>
  <div class="footer">
    &copy; {{ date('Y') }} CodeCraft. Энэ имэйлийг хүлээж аваагүй бол үл тоомсорлоно уу.
  </div>
</div>
</body>
</html>
