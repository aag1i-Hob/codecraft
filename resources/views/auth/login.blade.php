<!DOCTYPE html>
<html lang="mn" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Нэвтрэх — EYESH AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Nunito', sans-serif; background: #06040f; color: #fff; min-height: 100vh; }
        .font-display { font-family: 'Syne', sans-serif; }
        .mesh { position: fixed; inset: 0; pointer-events: none; z-index: 0;
            background:
                radial-gradient(ellipse 60% 50% at 10% 20%, rgba(79,70,229,0.2) 0%, transparent 60%),
                radial-gradient(ellipse 50% 40% at 90% 80%, rgba(124,58,237,0.15) 0%, transparent 60%),
                #06040f;
        }
        .grid-bg { position: fixed; inset: 0; pointer-events: none; z-index: 0;
            background-image: linear-gradient(rgba(255,255,255,0.02) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.02) 1px, transparent 1px);
            background-size: 48px 48px;
        }
        .card {
            background: rgba(255,255,255,0.04);
            backdrop-filter: blur(24px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 24px;
        }
        .input-field {
            width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px; padding: 14px 16px; color: #fff; font-size: 15px; font-family: 'Nunito', sans-serif;
            transition: all 0.2s; outline: none;
        }
        .input-field:focus { border-color: rgba(99,102,241,0.6); background: rgba(99,102,241,0.08); box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
        .input-field::placeholder { color: rgba(255,255,255,0.25); }
        .btn-primary {
            width: 100%; background: linear-gradient(135deg, #4f46e5, #7c3aed); color: #fff;
            font-weight: 800; font-size: 16px; padding: 15px; border-radius: 12px;
            border: none; cursor: pointer; transition: all 0.25s; position: relative; overflow: hidden;
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 8px 30px rgba(79,70,229,0.4); }
        .btn-primary:active { transform: translateY(0); }
        .demo-btn {
            background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08);
            border-radius: 10px; padding: 10px 14px; cursor: pointer; transition: all 0.2s;
            text-align: left; width: 100%;
        }
        .demo-btn:hover { background: rgba(255,255,255,0.08); border-color: rgba(99,102,241,0.3); }
        @keyframes fadeUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
        .fade-up { animation: fadeUp 0.6s ease-out both; }
        .fade-up-2 { animation: fadeUp 0.6s 0.1s ease-out both; }
        .fade-up-3 { animation: fadeUp 0.6s 0.2s ease-out both; }
    </style>
</head>
<body>
<div class="mesh"></div>
<div class="grid-bg"></div>

<div style="position:relative;z-index:1;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;">
    <div style="width:100%;max-width:440px;">

        <!-- Logo -->
        <div class="fade-up" style="text-align:center;margin-bottom:32px;">
            <a href="{{ route('home') }}" style="display:inline-flex;align-items:center;gap:12px;text-decoration:none;">
                <div style="width:44px;height:44px;background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:13px;display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-weight:900;font-size:18px;box-shadow:0 8px 24px rgba(79,70,229,0.4);">Э</div>
                <span class="font-display" style="font-size:22px;font-weight:900;">EYESH AI</span>
            </a>
        </div>

        <!-- Session status -->
        @if(session('status'))
        <div style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.3);border-radius:12px;padding:14px;margin-bottom:16px;text-align:center;font-size:14px;color:#34d399;">
            {{ session('status') }}
        </div>
        @endif

        <div class="card fade-up-2" style="padding:36px;">
            <h1 class="font-display" style="font-size:26px;font-weight:900;margin-bottom:6px;">Тавтай морилно уу 👋</h1>
            <p style="color:rgba(255,255,255,0.4);font-size:14px;margin-bottom:28px;">Бүртгэлдээ нэвтэрнэ үү</p>

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:13px;font-weight:700;color:rgba(255,255,255,0.6);margin-bottom:8px;letter-spacing:0.03em;">ИМЭЙЛ</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="example@gmail.com" required autofocus
                           class="input-field {{ $errors->has('email') ? 'border-red-500/60' : '' }}">
                    @error('email')<p style="color:#f87171;font-size:12px;margin-top:6px;">{{ $message }}</p>@enderror
                </div>

                <div style="margin-bottom:20px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <label style="font-size:13px;font-weight:700;color:rgba(255,255,255,0.6);letter-spacing:0.03em;">НУУЦ ҮГ</label>
                        @if(Route::has('password.request'))
                        <a href="{{ route('password.request') }}" style="font-size:12px;color:#818cf8;text-decoration:none;">Мартсан уу?</a>
                        @endif
                    </div>
                    <input type="password" name="password" placeholder="••••••••" required
                           class="input-field {{ $errors->has('password') ? 'border-red-500/60' : '' }}">
                    @error('password')<p style="color:#f87171;font-size:12px;margin-top:6px;">{{ $message }}</p>@enderror
                </div>

                <div style="display:flex;align-items:center;gap:8px;margin-bottom:24px;">
                    <input type="checkbox" name="remember" id="remember" style="width:16px;height:16px;accent-color:#6366f1;cursor:pointer;">
                    <label for="remember" style="font-size:14px;color:rgba(255,255,255,0.5);cursor:pointer;">Намайг сана</label>
                </div>

                <button type="submit" class="btn-primary">Нэвтрэх →</button>

                {{-- ── Google OAuth ─────────────────────────── --}}
                <div style="display:flex;align-items:center;gap:12px;margin-top:18px;margin-bottom:4px;">
                    <div style="flex:1;height:1px;background:rgba(255,255,255,.08);"></div>
                    <span style="font-size:11px;color:rgba(255,255,255,.3);white-space:nowrap;">эсвэл</span>
                    <div style="flex:1;height:1px;background:rgba(255,255,255,.08);"></div>
                </div>
                <a href="{{ route('auth.google') }}"
                   style="display:flex;align-items:center;justify-content:center;gap:10px;width:100%;
                          padding:12px 20px;border-radius:12px;border:1.5px solid rgba(255,255,255,.12);
                          background:rgba(255,255,255,.04);color:rgba(255,255,255,.75);
                          font-size:14px;font-weight:700;text-decoration:none;
                          transition:all .18s;margin-top:8px;"
                   onmouseover="this.style.background='rgba(255,255,255,.09)';this.style.borderColor='rgba(255,255,255,.22)'"
                   onmouseout="this.style.background='rgba(255,255,255,.04)';this.style.borderColor='rgba(255,255,255,.12)'">
                    <svg width="18" height="18" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    Google-ээр нэвтрэх
                </a>
            </form>
        </div>

        <!-- Demo accounts -->
        <div class="fade-up-3 card" style="padding:20px;margin-top:12px;">
            <p style="font-size:11px;font-weight:800;color:rgba(255,255,255,0.3);letter-spacing:0.1em;text-transform:uppercase;margin-bottom:12px;">Туршилтын бүртгэл</p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <button class="demo-btn" onclick="document.querySelector('[name=email]').value='admin@eyesh.mn';document.querySelector('[name=password]').value='password'">
                    <div style="font-size:11px;color:rgba(255,255,255,0.4);">👑 Админ</div>
                    <div style="font-size:12px;font-weight:700;font-family:'JetBrains Mono',monospace;color:#a5b4fc;margin-top:2px;">admin@eyesh.mn</div>
                </button>
                <button class="demo-btn" onclick="document.querySelector('[name=email]').value='student@eyesh.mn';document.querySelector('[name=password]').value='password'">
                    <div style="font-size:11px;color:rgba(255,255,255,0.4);">👤 Суралцагч</div>
                    <div style="font-size:12px;font-weight:700;font-family:'JetBrains Mono',monospace;color:#a5b4fc;margin-top:2px;">student@eyesh.mn</div>
                </button>
            </div>
        </div>

        <p style="text-align:center;font-size:14px;color:rgba(255,255,255,0.35);margin-top:20px;">
            Бүртгэлгүй юу?
            <a href="{{ route('register') }}" style="color:#818cf8;font-weight:700;text-decoration:none;">Бүртгүүлэх</a>
        </p>
    </div>
</div>
</body>
</html>
