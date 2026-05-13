<!DOCTYPE html>
<html lang="mn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Level шагнал</title>
<style>
  body { margin:0; padding:0; background:#f5f5f0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
  .wrap { max-width:560px; margin:40px auto; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,.08); }
  .header { background:linear-gradient(135deg,#7c3aed,#4f46e5); padding:32px; text-align:center; }
  .header h1 { margin:0; color:#fff; font-size:28px; font-weight:700; }
  .header .level { font-size:48px; line-height:1; margin:8px 0; }
  .header p { margin:8px 0 0; color:#c4b5fd; font-size:14px; }
  .body { padding:32px; }
  .body p { margin:0 0 16px; color:#374151; font-size:15px; line-height:1.6; }
  .coupon-box { background:#faf5ff; border:2px dashed #a78bfa; border-radius:12px; padding:24px; text-align:center; margin:20px 0; }
  .coupon-box .label { font-size:12px; color:#7c3aed; font-weight:600; text-transform:uppercase; letter-spacing:.08em; margin-bottom:8px; }
  .coupon-code { font-size:28px; font-weight:700; color:#4f46e5; letter-spacing:.1em; font-family:monospace; }
  .coupon-box .note { font-size:12px; color:#6b7280; margin-top:8px; }
  .btn { display:block; width:fit-content; margin:24px auto 0; background:#6366f1; color:#fff; text-decoration:none; padding:12px 32px; border-radius:8px; font-size:15px; font-weight:600; text-align:center; }
  .footer { background:#f9fafb; padding:20px 32px; text-align:center; font-size:12px; color:#9ca3af; border-top:1px solid #e5e7eb; }
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <div class="level">🏆</div>
    <h1>Level {{ $level }} хүрлээ!</h1>
    <p> ЭЕШ-д бэлтгэх платформ</p>
  </div>
  <div class="body">
    <p>Сайн байна уу, <strong>{{ $user->name }}</strong>!</p>
    <p>Та <strong>Level {{ $level }}</strong>-д хүрлээ — энэ маш том амжилт! Таны хичээл зүтгэлийн шагналд <strong>{{ $plan }} багцын 100% хөнгөлөлттэй купон</strong> танд бэлэглэж байна:</p>
    <div class="coupon-box">
      <div class="label">Таны хувийн купон код</div>
      <div class="coupon-code">{{ $code }}</div>
      <div class="note">30 хоногийн дотор ашиглах хэрэгтэй · Нэг удаа хэрэглэнэ</div>
    </div>
    <p>Купон кодоо Premium хэсэгт оруулан 100% үнэгүй сунгалт хийнэ үү. Суралцах явцаа тасалдуулахгүй!</p>
    <a href="{{ url('/premium') }}" class="btn">Купон ашиглах</a>
  </div>
  <div class="footer">
    &copy; {{ date('Y') }} Эеш. Асуулт байвал admin@codecraft.mn хаягаар холбогдоно уу.
  </div>
</div>
</body>
</html>
