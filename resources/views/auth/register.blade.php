<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Бүртгүүлэх — EYESH AI</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:'Nunito',sans-serif;background:#06040f;color:#fff;min-height:100vh;}
        .mesh{position:fixed;inset:0;pointer-events:none;z-index:0;
            background:radial-gradient(ellipse 60% 50% at 90% 10%,rgba(79,70,229,.2) 0%,transparent 60%),
                       radial-gradient(ellipse 50% 40% at 10% 90%,rgba(124,58,237,.15) 0%,transparent 60%),#06040f;}
        .card{background:rgba(255,255,255,.04);backdrop-filter:blur(24px);border:1px solid rgba(255,255,255,.08);border-radius:24px;}
        .inp{width:100%;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);
            border-radius:12px;padding:13px 16px;color:#fff;font-size:14px;font-family:'Nunito',sans-serif;
            transition:all .2s;outline:none;}
        .inp:focus{border-color:rgba(99,102,241,.6);background:rgba(99,102,241,.08);box-shadow:0 0 0 3px rgba(99,102,241,.1);}
        .inp::placeholder{color:rgba(255,255,255,.25);}
        .inp option{background:#1e1b4b;}
        label.lbl{display:block;font-size:11px;font-weight:700;color:rgba(255,255,255,.45);
            margin-bottom:6px;letter-spacing:.05em;text-transform:uppercase;}
        .fg{margin-bottom:14px;}
        .g2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
        .btn{width:100%;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;
            font-weight:800;font-size:16px;padding:15px;border-radius:12px;border:none;cursor:pointer;transition:all .25s;}
        .btn:hover{transform:translateY(-1px);box-shadow:0 8px 30px rgba(79,70,229,.4);}
        .err{color:#f87171;font-size:11px;margin-top:4px;}
        .role-card{padding:14px 16px;border-radius:12px;border:1.5px solid rgba(255,255,255,.1);
            background:rgba(255,255,255,.03);text-align:center;transition:all .2s;cursor:pointer;}
        .role-card.active{border-color:rgba(99,102,241,.5);background:rgba(99,102,241,.08);}
        .role-card.active .role-name{color:#a5b4fc;}
        .role-name{font-size:13px;font-weight:700;color:rgba(255,255,255,.45);transition:color .2s;}
        .role-sub{font-size:11px;color:rgba(255,255,255,.3);margin-top:3px;}
        .section-title{font-size:11px;font-weight:800;color:rgba(255,255,255,.3);
            text-transform:uppercase;letter-spacing:.06em;margin-bottom:12px;padding-bottom:8px;
            border-bottom:1px solid rgba(255,255,255,.06);}
    </style>
</head>
<body>
<div class="mesh"></div>

<div style="position:relative;z-index:1;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;">
<div style="width:100%;max-width:540px;">

    {{-- Logo --}}
    <div style="text-align:center;margin-bottom:24px;">
        <a href="{{ route('home') }}" style="display:inline-flex;align-items:center;gap:10px;text-decoration:none;">
            <div style="width:40px;height:40px;background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:12px;display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-weight:900;font-size:16px;">Э</div>
            <span style="font-family:'Syne',sans-serif;font-size:20px;font-weight:900;">EYESH AI</span>
        </a>
    </div>

    <div class="card" style="padding:36px;">
        <h1 style="font-family:'Syne',sans-serif;font-size:24px;font-weight:900;margin-bottom:4px;">Бүртгүүлэх</h1>
        <p style="color:rgba(255,255,255,.4);font-size:13px;margin-bottom:28px;">Монгол суралцагчдын платформд тавтай морилно уу</p>

        @if($errors->any())
        <div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);border-radius:10px;padding:12px 16px;margin-bottom:20px;font-size:13px;color:#fca5a5;">
            @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </div>
        @endif

        <form method="POST" action="{{ route('register') }}" id="reg-form">
            @csrf

            {{-- Үндсэн мэдээлэл --}}
            <div class="section-title">Үндсэн мэдээлэл</div>
            <div class="g2">
                <div class="fg">
                    <label class="lbl">Нэр *</label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="Таны нэр" required autofocus class="inp">
                </div>
                <div class="fg">
                    <label class="lbl">Имэйл *</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="example@gmail.com" required class="inp">
                </div>
            </div>
            <div class="g2">
                <div class="fg">
                    <label class="lbl">Нууц үг *</label>
                    <input type="password" name="password" placeholder="••••••••" required class="inp">
                </div>
                <div class="fg">
                    <label class="lbl">Давтах *</label>
                    <input type="password" name="password_confirmation" placeholder="••••••••" required class="inp">
                </div>
            </div>

            {{-- Хэн бэ --}}
            <div class="section-title" style="margin-top:8px;">Би хэн бэ?</div>
            <div class="g2" style="margin-bottom:20px;">
                <label style="margin:0;" onclick="setRole('student')">
                    <input type="radio" name="role" value="student" style="display:none;"
                           {{ old('role','student')==='student'?'checked':'' }}>
                    <div class="role-card {{ old('role','student')==='student'?'active':'' }}" id="card-student">
                        <div style="font-size:24px;margin-bottom:6px;">🎓</div>
                        <div class="role-name">Сурагч</div>
                        <div class="role-sub">ЭЕШ-д бэлтгэх</div>
                    </div>
                </label>
                <label style="margin:0;" onclick="setRole('teacher')">
                    <input type="radio" name="role" value="teacher" style="display:none;"
                           {{ old('role')==='teacher'?'checked':'' }}>
                    <div class="role-card {{ old('role')==='teacher'?'active':'' }}" id="card-teacher">
                        <div style="font-size:24px;margin-bottom:6px;">👨‍🏫</div>
                        <div class="role-name">Багш</div>
                        <div class="role-sub">Сурагчдыг дэмжих</div>
                    </div>
                </label>
            </div>

            {{-- СУРАГЧИЙН мэдээлэл --}}
            <div id="student-fields" style="display:{{ old('role')==='teacher'?'none':'block' }};">
                <div class="section-title">Сурагчийн мэдээлэл</div>
                <div class="g2">
                    <div class="fg">
                        <label class="lbl">Сургууль</label>
                        <input type="text" name="school" value="{{ old('school') }}" placeholder="Сургуулийн нэр" class="inp">
                    </div>
                    <div class="fg">
                        <label class="lbl">Анги</label>
                        <select name="grade" class="inp">
                            <option value="">Сонгох...</option>
                            @foreach([10,11,12] as $g)
                            <option value="{{ $g }}" {{ old('grade')==$g?'selected':'' }}>{{ $g }}-р анги</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="g2">
                    <div class="fg">
                        <label class="lbl">Хот / Аймаг</label>
                        <input type="text" name="city" value="{{ old('city') }}" placeholder="Улаанбаатар" class="inp">
                    </div>
                    <div class="fg">
                        <label class="lbl">ЭЕШ-ийн огноо</label>
                        <input type="date" name="exam_date" value="{{ old('exam_date') }}" class="inp">
                    </div>
                </div>
            </div>

            {{-- БАГШИЙН мэдээлэл --}}
            <div id="teacher-fields" style="display:{{ old('role')==='teacher'?'block':'none' }};">
                <div class="section-title">Багшийн мэдээлэл</div>
                <div class="fg">
                    <label class="lbl">Ажлын газар / Сургууль</label>
                    <input type="text" name="school" value="{{ old('school') }}" placeholder="Сургуулийн нэр" class="inp">
                </div>
                <div class="fg">
                    <label class="lbl">Хот / Аймаг</label>
                    <input type="text" name="city" value="{{ old('city') }}" placeholder="Улаанбаатар" class="inp">
                </div>
            </div>

            <button type="submit" class="btn" style="margin-top:8px;">Бүртгүүлэх →</button>
            <div style="display:flex;align-items:center;gap:12px;margin-top:16px;">
                <div style="flex:1;height:1px;background:rgba(255,255,255,.08);"></div>
                <span style="font-size:11px;color:rgba(255,255,255,.3);">эсвэл</span>
                <div style="flex:1;height:1px;background:rgba(255,255,255,.08);"></div>
            </div>
            <a href="{{ route('auth.google') }}"
               style="display:flex;align-items:center;justify-content:center;gap:10px;width:100%;
                      padding:11px 20px;border-radius:12px;border:1.5px solid rgba(255,255,255,.12);
                      background:rgba(255,255,255,.04);color:rgba(255,255,255,.75);
                      font-size:14px;font-weight:700;text-decoration:none;margin-top:10px;"
               onmouseover="this.style.background='rgba(255,255,255,.09)'"
               onmouseout="this.style.background='rgba(255,255,255,.04)'">
                <svg width="17" height="17" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                Google-ээр бүртгүүлэх
            </a>
        </form>
    </div>

    <p style="text-align:center;font-size:13px;color:rgba(255,255,255,.35);margin-top:20px;">
        Аль хэдийн бүртгэлтэй юу?
        <a href="{{ route('login') }}" style="color:#818cf8;font-weight:700;text-decoration:none;">Нэвтрэх</a>
    </p>
</div>
</div>

<script>
function setRole(role) {
    var isTeacher = role === 'teacher';

    // Radio input шинэчлэх
    document.querySelectorAll('input[name="role"]').forEach(function(r){
        r.checked = r.value === role;
    });

    // Card UI
    document.getElementById('card-student').classList.toggle('active', !isTeacher);
    document.getElementById('card-teacher').classList.toggle('active', isTeacher);

    // Fields харуулах/нуух
    document.getElementById('student-fields').style.display = isTeacher ? 'none' : 'block';
    document.getElementById('teacher-fields').style.display = isTeacher ? 'block' : 'none';

    // Сурагчийн field-уудыг required болгох/болиулах
    var studentInputs = document.querySelectorAll('#student-fields input, #student-fields select');
    var teacherInputs = document.querySelectorAll('#teacher-fields input');

    studentInputs.forEach(function(el){ el.disabled = isTeacher; });
    teacherInputs.forEach(function(el){ el.disabled = !isTeacher; });
}

// Хуудас ачаалахад анхны state тохируулах
(function(){
    var role = document.querySelector('input[name="role"]:checked')?.value || 'student';
    setRole(role);
})();
</script>
</body>
</html>
