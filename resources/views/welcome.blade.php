<!DOCTYPE html>
<html lang="mn" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EYESH AI — Монгол Элсэлтийн Шалгалт</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=Nunito:wght@400;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --ink: #06040f;
            --paper: #f7f4ef;
            --indigo: #4f46e5;
            --violet: #7c3aed;
            --amber: #f59e0b;
            --emerald: #10b981;
        }
        * { box-sizing: border-box; }
        body { font-family: 'Nunito', sans-serif; background: var(--ink); color: #fff; overflow-x: hidden; }
        .font-display { font-family: 'Syne', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }

        /* Animated mesh background */
        .mesh-bg {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background:
                radial-gradient(ellipse 80% 60% at 20% 10%, rgba(79,70,229,0.18) 0%, transparent 60%),
                radial-gradient(ellipse 60% 50% at 80% 80%, rgba(124,58,237,0.15) 0%, transparent 60%),
                radial-gradient(ellipse 40% 40% at 50% 50%, rgba(245,158,11,0.06) 0%, transparent 70%),
                #06040f;
        }
        .grid-overlay {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background-image:
                linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.025) 1px, transparent 1px);
            background-size: 60px 60px;
        }

        /* Glass card */
        .glass {
            background: rgba(255,255,255,0.04);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255,255,255,0.08);
        }

        /* Noise texture */
        .noise::after {
            content: '';
            position: absolute; inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E");
            pointer-events: none; border-radius: inherit;
        }

        /* Hero text animations */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(40px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to   { opacity: 1; }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-12px) rotate(1deg); }
            66% { transform: translateY(-6px) rotate(-1deg); }
        }
        @keyframes pulse-ring {
            0% { transform: scale(1); opacity: 0.6; }
            100% { transform: scale(2.2); opacity: 0; }
        }
        @keyframes marquee {
            from { transform: translateX(0); }
            to   { transform: translateX(-50%); }
        }
        @keyframes shimmer {
            0% { background-position: -200% center; }
            100% { background-position: 200% center; }
        }

        .anim-1 { animation: fadeUp 0.8s ease-out both; }
        .anim-2 { animation: fadeUp 0.8s 0.15s ease-out both; }
        .anim-3 { animation: fadeUp 0.8s 0.3s ease-out both; }
        .anim-4 { animation: fadeUp 0.8s 0.45s ease-out both; }
        .anim-5 { animation: fadeIn 1s 0.6s ease-out both; }

        .float { animation: float 6s ease-in-out infinite; }

        .shimmer-text {
            background: linear-gradient(90deg, #fff 0%, #a5b4fc 30%, #f59e0b 50%, #a5b4fc 70%, #fff 100%);
            background-size: 200% auto;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: shimmer 4s linear infinite;
        }

        .tag-pill {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(79,70,229,0.15);
            border: 1px solid rgba(79,70,229,0.3);
            color: #a5b4fc;
            padding: 6px 14px; border-radius: 100px;
            font-size: 12px; font-weight: 700; letter-spacing: 0.05em;
        }

        /* Marquee */
        .marquee-track { display: flex; gap: 32px; animation: marquee 25s linear infinite; width: max-content; }
        .marquee-track:hover { animation-play-state: paused; }

        /* Feature cards */
        .feat-card {
            position: relative; overflow: hidden;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 20px; padding: 28px;
            transition: all 0.3s ease;
        }
        .feat-card:hover {
            background: rgba(255,255,255,0.06);
            border-color: rgba(79,70,229,0.4);
            transform: translateY(-4px);
        }
        .feat-card::before {
            content: ''; position: absolute; inset: 0;
            background: radial-gradient(circle at var(--mx,50%) var(--my,50%), rgba(79,70,229,0.12) 0%, transparent 60%);
            opacity: 0; transition: opacity 0.3s;
        }
        .feat-card:hover::before { opacity: 1; }

        /* Stats */
        .stat-num {
            font-family: 'Syne', sans-serif;
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 900; line-height: 1;
        }

        /* Glow button */
        .btn-glow {
            position: relative; overflow: hidden;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #fff; font-weight: 800;
            padding: 16px 36px; border-radius: 14px;
            font-size: 16px; letter-spacing: -0.01em;
            transition: all 0.3s;
            box-shadow: 0 0 0 0 rgba(79,70,229,0.5);
        }
        .btn-glow:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 40px rgba(79,70,229,0.5);
        }
        .btn-glow::after {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.15), transparent);
        }
        .btn-outline {
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.15);
            color: #fff; font-weight: 700;
            padding: 16px 32px; border-radius: 14px;
            font-size: 16px; transition: all 0.3s;
        }
        .btn-outline:hover {
            background: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.3);
        }

        /* Nav */
        nav { position: fixed; top: 0; left: 0; right: 0; z-index: 100; }
        .nav-inner {
            display: flex; align-items: center; justify-content: space-between;
            padding: 16px 40px;
            background: rgba(6,4,15,0.7);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }

        /* Subject badges */
        .subj-badge {
            display: flex; align-items: center; gap: 10px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 14px; padding: 14px 18px;
            transition: all 0.25s;
            cursor: default;
        }
        .subj-badge:hover {
            background: rgba(79,70,229,0.12);
            border-color: rgba(79,70,229,0.3);
            transform: scale(1.03);
        }

        /* Horizontal divider with text */
        .divider { display: flex; align-items: center; gap: 16px; }
        .divider::before, .divider::after {
            content: ''; flex: 1;
            height: 1px; background: rgba(255,255,255,0.08);
        }

        /* Scroll indicator */
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(8px); }
        }
        .scroll-hint { animation: bounce 2s ease-in-out infinite; }

        section { position: relative; z-index: 1; }
    </style>
</head>
<body>

<div class="mesh-bg"></div>
<div class="grid-overlay"></div>

<!-- ── Nav ──────────────────────────────────────────────── -->
<nav>
    <div class="nav-inner">
        <a href="/" class="flex items-center gap-3">
            <div style="width:36px;height:36px;background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:10px;display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-weight:900;font-size:16px;">Э</div>
            <span style="font-family:'Syne',sans-serif;font-weight:800;font-size:18px;">EYESH AI</span>
        </a>
        <div class="flex items-center gap-3">
            <a href="{{ route('login') }}" class="btn-outline" style="padding:10px 22px;font-size:14px;">Нэвтрэх</a>
            <a href="{{ route('register') }}" class="btn-glow" style="padding:10px 22px;font-size:14px;">Үнэгүй эхлэх →</a>
        </div>
    </div>
</nav>

<!-- ── Hero ──────────────────────────────────────────────── -->
<section style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:120px 24px 80px;">
    <div style="max-width:900px;width:100%;text-align:center;">
        <div class="anim-1" style="margin-bottom:24px;">
            <span class="tag-pill">✦ Монголын #1 AI шалгалт бэлтгэл платформ</span>
        </div>

        <h1 class="font-display anim-2" style="font-size:clamp(3rem,8vw,7rem);font-weight:900;line-height:1;letter-spacing:-0.03em;margin-bottom:24px;">
            ЭЕШ-д<br>
            <span class="shimmer-text">AI-аар бэлтгэ</span>
        </h1>

        <p class="anim-3" style="font-size:clamp(1rem,2vw,1.25rem);color:rgba(255,255,255,0.55);max-width:560px;margin:0 auto 40px;line-height:1.7;">
            Дадлага асуулт, AI тайлбар, хувийн хичээлийн төлөвлөгөө.
            Монгол суралцагчдад зориулсан хамгийн ухаалаг платформ.
        </p>

        <div class="anim-4" style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;margin-bottom:56px;">
            <a href="{{ route('register') }}" class="btn-glow">Үнэгүй эхлэх →</a>
            <a href="#features" class="btn-outline">Дэлгэрэнгүй харах</a>
        </div>

        <!-- Stats strip -->
        <div class="anim-5" style="display:flex;gap:40px;justify-content:center;flex-wrap:wrap;">
            @foreach([['10,000+','Асуулт'],['8','Хичээл'],['500+','Суралцагч'],['AI','Тайлбар']] as [$n,$l])
            <div style="text-align:center;">
                <div class="font-display" style="font-size:1.75rem;font-weight:900;color:#a5b4fc;">{{ $n }}</div>
                <div style="font-size:12px;color:rgba(255,255,255,0.4);letter-spacing:0.05em;text-transform:uppercase;margin-top:2px;">{{ $l }}</div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Floating card -->
    <div class="float" style="position:absolute;right:max(5%,20px);top:30%;display:none;" id="float-card">
        <div class="glass" style="border-radius:20px;padding:20px 24px;width:240px;">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
                <div style="width:32px;height:32px;background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;">🤖</div>
                <span style="font-size:13px;font-weight:700;color:#a5b4fc;">AI Тайлбар</span>
            </div>
            <p style="font-size:12px;color:rgba(255,255,255,0.6);line-height:1.6;">
                2x + 6 = 10 тэгшитгэлийг шийдэхэд:<br>
                <span style="color:#34d399;">x = 2 ✓</span>
            </p>
        </div>
    </div>
</section>

<!-- ── Marquee ────────────────────────────────────────────── -->
<div style="overflow:hidden;border-top:1px solid rgba(255,255,255,0.06);border-bottom:1px solid rgba(255,255,255,0.06);padding:16px 0;margin-bottom:100px;">
    <div class="marquee-track">
        @foreach(['📐 Математик','📖 Монгол хэл','🇬🇧 Англи хэл','⚛️ Физик','🧪 Хими','🧬 Биологи','🏛️ Түүх','🌍 Газарзүй','📐 Математик','📖 Монгол хэл','🇬🇧 Англи хэл','⚛️ Физик','🧪 Хими','🧬 Биологи','🏛️ Түүх','🌍 Газарзүй'] as $s)
        <span style="white-space:nowrap;font-size:14px;font-weight:700;color:rgba(255,255,255,0.35);letter-spacing:0.04em;">{{ $s }}</span>
        <span style="color:rgba(255,255,255,0.15);">✦</span>
        @endforeach
    </div>
</div>

<!-- ── Features ──────────────────────────────────────────── -->
<section id="features" style="padding:0 24px 100px;max-width:1200px;margin:0 auto;">
    <div style="text-align:center;margin-bottom:64px;">
        <span class="tag-pill" style="margin-bottom:16px;display:inline-flex;">✦ Боломжууд</span>
        <h2 class="font-display" style="font-size:clamp(2rem,4vw,3.5rem);font-weight:900;letter-spacing:-0.03em;">
            ЭЕШ-д хэрэгтэй бүх зүйл<br><span style="color:#818cf8;">нэг дор</span>
        </h2>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;">
        @foreach([
            ['🤖','AI Тайлбар','Буруу хариулсан үед AI алхам алхмаар тайлбарлана','from-indigo-500/10 to-violet-500/10'],
            ['📊','Дүн шинжилгээ','Таны сул сэдвийг AI илрүүлж, тайлан гаргана','from-blue-500/10 to-cyan-500/10'],
            ['📅','Хичээлийн төлөвлөгөө','AI таны дүн, шалгалтын өдрийг үндэслэн төлөвлөгөө гаргана','from-emerald-500/10 to-teal-500/10'],
            ['📷','OCR Зураг','Бодлогын зурган дээрх текстийг уншиж AI шийдэнэ','from-amber-500/10 to-orange-500/10'],
            ['✨','AI Асуулт','AI дасгал асуулт, тайлбартай хамт үүсгэнэ','from-pink-500/10 to-rose-500/10'],
            ['🏆','Тэргүүлэгчид','7 хоног, сарын тэргүүлэгчдийн самбар','from-violet-500/10 to-purple-500/10'],
            ['⚡','XP & Медал','Шалгалт өгч XP цуглуулж, медал авна','from-yellow-500/10 to-amber-500/10'],
            ['💬','Хэлэлцүүлэг','Суралцагчид хоорондоо асуулт хэлэлцэнэ','from-sky-500/10 to-indigo-500/10'],
            ['📝','Өдрийн даалгавар','Өдөр тутмын нэг асуулт, XP шагнал','from-teal-500/10 to-emerald-500/10'],
        ] as [$icon,$title,$desc,$grad])
        <div class="feat-card" onmousemove="this.style.setProperty('--mx', (event.offsetX/this.offsetWidth*100)+'%'); this.style.setProperty('--my', (event.offsetY/this.offsetHeight*100)+'%')">
            <div style="width:44px;height:44px;background:rgba(255,255,255,0.06);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:16px;">{{ $icon }}</div>
            <h3 style="font-weight:800;font-size:16px;margin-bottom:8px;">{{ $title }}</h3>
            <p style="font-size:14px;color:rgba(255,255,255,0.45);line-height:1.6;">{{ $desc }}</p>
        </div>
        @endforeach
    </div>
</section>

<!-- ── Subjects ───────────────────────────────────────────── -->
<section style="padding:0 24px 100px;max-width:1200px;margin:0 auto;">
    <div style="text-align:center;margin-bottom:64px;">
        <span class="tag-pill" style="margin-bottom:16px;display:inline-flex;">✦ Хичээлүүд</span>
        <h2 class="font-display" style="font-size:clamp(2rem,4vw,3.5rem);font-weight:900;letter-spacing:-0.03em;">
            8 хичээлийг бүрэн хамарна
        </h2>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
        @foreach([
            ['📐','Математик','#6366f1'],
            ['📖','Монгол хэл','#8b5cf6'],
            ['🇬🇧','Англи хэл','#3b82f6'],
            ['⚛️','Физик','#06b6d4'],
            ['🧪','Хими','#10b981'],
            ['🧬','Биологи','#84cc16'],
            ['🏛️','Түүх','#f59e0b'],
            ['🌍','Газарзүй','#f97316'],
        ] as [$icon,$name,$color])
        <div class="subj-badge">
            <span style="font-size:24px;">{{ $icon }}</span>
            <div>
                <div style="font-weight:800;font-size:15px;">{{ $name }}</div>
                <div style="font-size:12px;color:{{ $color }};margin-top:2px;">ЭЕШ</div>
            </div>
            <div style="margin-left:auto;width:8px;height:8px;border-radius:50%;background:{{ $color }};box-shadow:0 0 8px {{ $color }};"></div>
        </div>
        @endforeach
    </div>
</section>

<!-- ── Pricing teaser ─────────────────────────────────────── -->
<section style="padding:0 24px 100px;max-width:900px;margin:0 auto;">
    <div class="glass noise" style="position:relative;border-radius:28px;padding:60px 40px;text-align:center;overflow:hidden;">
        <div style="position:absolute;inset:0;background:radial-gradient(ellipse 80% 60% at 50% 0%, rgba(79,70,229,0.2) 0%, transparent 70%);pointer-events:none;"></div>
        <div style="position:relative;z-index:1;">
            <span class="tag-pill" style="margin-bottom:20px;display:inline-flex;">👑 Premium</span>
            <h2 class="font-display" style="font-size:clamp(2rem,4vw,3rem);font-weight:900;letter-spacing:-0.03em;margin-bottom:16px;">
                AI функцүүдийг бүрэн нээ
            </h2>
            <p style="color:rgba(255,255,255,0.5);font-size:16px;margin-bottom:32px;">
                Сараас 9,900₮. Купон кодоор үнэгүй авна.
            </p>
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="{{ route('register') }}" class="btn-glow">Үнэгүй эхлэх</a>
                <a href="{{ route('login') }}" class="btn-outline">Үнийн мэдээлэл →</a>
            </div>
        </div>
    </div>
</section>

<!-- ── Footer ─────────────────────────────────────────────── -->
<footer style="border-top:1px solid rgba(255,255,255,0.06);padding:32px 40px;display:flex;align-items:center;justify-content:space-between;flex-wrap:gap;position:relative;z-index:1;">
    <div style="display:flex;align-items:center;gap:12px;">
        <div style="width:28px;height:28px;background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:8px;display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-weight:900;font-size:13px;">Э</div>
        <span style="font-size:14px;font-weight:700;">EYESH AI</span>
    </div>
    <p style="font-size:13px;color:rgba(255,255,255,0.3);">© 2026 EYESH AI Platform — Монгол суралцагчдад зориулсан</p>
    <div style="display:flex;gap:16px;">
        <a href="{{ route('login') }}" style="font-size:13px;color:rgba(255,255,255,0.4);text-decoration:none;transition:color 0.2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,0.4)'">Нэвтрэх</a>
        <a href="{{ route('register') }}" style="font-size:13px;color:rgba(255,255,255,0.4);text-decoration:none;transition:color 0.2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,0.4)'">Бүртгүүлэх</a>
    </div>
</footer>

<script>
// Show float card on large screens
if (window.innerWidth > 1200) {
    document.getElementById('float-card').style.display = 'block';
}

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        e.preventDefault();
        document.querySelector(a.getAttribute('href'))?.scrollIntoView({ behavior: 'smooth' });
    });
});
</script>
</body>
</html>
