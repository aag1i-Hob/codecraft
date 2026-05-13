<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Имэйл баталгаажуулах — EYESH AI</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Nunito', sans-serif; background: #020617; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md">
    <div class="text-center mb-8">
        <div class="w-12 h-12 bg-indigo-600 rounded-2xl flex items-center justify-center font-black text-2xl text-white mx-auto mb-3">Э</div>
        <h1 class="text-2xl font-black text-white">Имэйл баталгаажуулах</h1>
    </div>

    <div class="bg-slate-900/80 border border-white/8 rounded-3xl p-8">
        @if (session('status') == 'verification-link-sent')
        <div class="mb-4 p-4 bg-emerald-500/20 border border-emerald-500/30 rounded-xl text-emerald-400 text-sm font-semibold">
            ✅ Баталгаажуулах холбоос имэйл рүү таны илгээгдлээ!
        </div>
        @endif

        <p class="text-slate-300 text-sm leading-relaxed mb-6">
            Бүртгэлийн үед таны имэйл хаяг руу баталгаажуулах холбоос илгээгдсэн.
            Хэрэв хүлээж аваагүй бол доорх товчийг дарна уу.
        </p>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-black py-4 rounded-xl transition-all">
                Дахин илгээх
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="w-full text-slate-400 hover:text-white text-sm py-2 transition-colors">
                Гарах
            </button>
        </form>
    </div>
</div>
</body>
</html>
