<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Нууц үг шинэчлэх — EYESH AI</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Nunito', sans-serif; background: #020617; }
        .auth-bg {
            background: radial-gradient(ellipse at 30% 50%, rgba(99,102,241,0.2) 0%, transparent 60%), #020617;
        }
    </style>
</head>
<body class="auth-bg min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md">
    <div class="text-center mb-8">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
            <div class="w-12 h-12 bg-indigo-600 rounded-2xl flex items-center justify-center font-black text-2xl text-white">Э</div>
            <span class="text-2xl font-black text-white">EYESH AI</span>
        </a>
    </div>

    <div class="bg-slate-900/80 backdrop-blur-xl border border-white/8 rounded-3xl p-8 shadow-2xl">
        <h1 class="text-2xl font-black text-white mb-6">Шинэ нууц үг тохируулах</h1>

        <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div>
                <label class="block text-sm font-semibold text-slate-300 mb-1.5">Имэйл</label>
                <input type="email" name="email" value="{{ old('email', $request->email) }}" required
                       class="input @error('email') border-red-500 @enderror">
                @error('email')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-300 mb-1.5">Шинэ нууц үг</label>
                <input type="password" name="password" required
                       class="input @error('password') border-red-500 @enderror">
                @error('password')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-300 mb-1.5">Давтах</label>
                <input type="password" name="password_confirmation" required class="input">
            </div>

            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-black py-4 rounded-xl transition-all">
                Нууц үг шинэчлэх
            </button>
        </form>
    </div>
</div>
</body>
</html>
