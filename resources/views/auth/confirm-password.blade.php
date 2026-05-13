<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Нууц үг баталгаажуулах — EYESH AI</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>body { font-family: 'Nunito', sans-serif; background: #020617; }</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md">
    <div class="text-center mb-8">
        <div class="w-12 h-12 bg-indigo-600 rounded-2xl flex items-center justify-center font-black text-2xl text-white mx-auto mb-3">Э</div>
        <h1 class="text-2xl font-black text-white">Нууц үг баталгаажуулах</h1>
    </div>

    <div class="bg-slate-900/80 border border-white/8 rounded-3xl p-8">
        <p class="text-slate-300 text-sm mb-6">Үргэлжлүүлэхийн тулд нууц үгээ оруулна уу.</p>

        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-slate-300 mb-1.5">Нууц үг</label>
                <input type="password" name="password" required
                       class="w-full bg-slate-800 border border-white/10 rounded-xl px-4 py-3 text-white focus:border-indigo-500 focus:outline-none
                              @error('password') border-red-500 @enderror">
                @error('password')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <button type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-black py-4 rounded-xl transition-all">
                Баталгаажуулах
            </button>
        </form>
    </div>
</div>
</body>
</html>
