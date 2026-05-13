<!DOCTYPE html>
<html lang="mn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Premium эрх дуусан</title>
<style>
  body { margin:0; padding:0; background:#f5f5f0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
  .wrap { max-width:560px; margin:40px auto; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,.08); }
  .header { background:#f59e0b; padding:32px; text-align:center; }
  .header h1 { margin:0; color:#fff; font-size:24px; font-weight:600; }
  .header p { margin:8px 0 0; color:#fef3c7; font-size:14px; }
  .body { padding:32px; }
  .body p { margin:0 0 16px; color:#374151; font-size:15px; line-height:1.6; }
  .plans { background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:16px 20px; margin:20px 0; }
  .plans h3 { margin:0 0 12px; font-size:14px; color:#92400e; font-weight:600; }
  .plan-row { display:flex; justify-content:space-between; padding:6px 0; font-size:14px; color:#374151; border-bottom:1px solid #fde68a; }
  .plan-row:last-child { border-bottom:none; }
  .price { font-weight:600; color:#d97706; }
  .btn { display:block; width:fit-content; margin:24px auto 0; background:#6366f1; color:#fff; text-decoration:none; padding:12px 32px; border-radius:8px; font-size:15px; font-weight:600; text-align:center; }
  .footer { background:#f9fafb; padding:20px 32px; text-align:center; font-size:12px; color:#9ca3af; border-top:1px solid #e5e7eb; }
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>⏰ Premium эрх дуусан</h1>
    <p>CodeCraft — ЭЕШ бэлтгэх платформ</p>
  </div>
  <div class="body">
    <p>Сайн байна уу, <strong>{{ $user->name }}</strong>!</p>
    <p>Таны Premium гишүүнчлэл <strong>{{ $subscription->expires_at?->format('Y.m.d') }}</strong>-нд дууслаа. Цаашид Premium контент болон AI функцуудад хандах боломжгүй болсон байна.</p>
    <p>Суралцах явцаа тасалдуулахгүйн тулд дахин сунгалт хийхийг санал болгож байна:</p>
    <div class="plans">
      <h3>Сунгалтын сонголтууд</h3>
      <div class="plan-row"><span>1 сар</span><span class="price">9,900₮</span></div>
      <div class="plan-row"><span>3 сар</span><span class="price">24,900₮</span></div>
      <div class="plan-row"><span>6 сар</span><span class="price">44,900₮</span></div>
      <div class="plan-row"><span>1 жил</span><span class="price">79,900₮</span></div>
    </div>
    <a href="{{ url('/premium') }}" class="btn">Дахин сунгах</a>
  </div>
  <div class="footer">
    &copy; {{ date('Y') }} CodeCraft. Асуулт байвал admin@codecraft.mn хаягаар холбогдоно уу.
  </div>
</div>
</body>
</html>
