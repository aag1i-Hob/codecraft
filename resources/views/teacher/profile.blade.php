@extends('layouts.teacher')
@section('title','Профайл')
@section('page-title','👤 Профайл')

@section('content')
@php $user = auth()->user(); @endphp

<div style="display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start;max-width:960px;">

  {{-- Left: avatar + info --}}
  <div style="display:flex;flex-direction:column;gap:14px;">

    <div class="card" style="padding:28px;text-align:center;">
      <div style="position:relative;display:inline-block;margin-bottom:16px;">
        <img src="{{ $user->avatar_url }}" style="width:90px;height:90px;border-radius:50%;border:3px solid rgba(16,185,129,.4);" alt="">
        @if($user->isPremium())
        <div style="position:absolute;bottom:0;right:0;background:#f59e0b;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:12px;border:2px solid var(--surface);">💎</div>
        @endif
      </div>
      <div style="font-size:18px;font-weight:900;color:var(--text);margin-bottom:4px;">{{ $user->name }}</div>
      <div style="font-size:12px;color:var(--text-3);">{{ $user->email }}</div>
      @if($user->school)
      <div style="font-size:12px;color:var(--text-3);margin-top:4px;">🏫 {{ $user->school }}</div>
      @endif
      <div style="margin-top:14px;padding:10px;background:rgba(16,185,129,.06);border-radius:10px;border:1px solid rgba(16,185,129,.15);">
        <div style="font-size:12px;font-weight:700;color:#10b981;">
          {{ $user->isPremium() ? '💎 Premium Багш' : '👨‍🏫 Багш' }}
        </div>
        <div style="font-size:11px;color:var(--text-3);margin-top:2px;">{{ $user->created_at->format('Y.m.d') }}-аас эхэлсэн</div>
      </div>
    </div>

    {{-- Stats --}}
    @php
      $myClassroomIds = \App\Models\Classroom::where('teacher_id',$user->id)->pluck('id');
      $myStudentCount = \Illuminate\Support\Facades\DB::table('classroom_students')
        ->whereIn('classroom_id',$myClassroomIds)->where('status','accepted')->count();
      $myQuestionCount = \App\Models\Question::where('created_by',$user->id)->count();
    @endphp
    <div class="card" style="padding:20px;">
      <div style="font-size:12px;font-weight:800;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;margin-bottom:14px;">Статистик</div>
      @foreach([
        ['🏫','Ангиуд',$myClassroomIds->count()],
        ['👨‍🎓','Сурагчид',$myStudentCount],
        ['❓','Нэмсэн асуулт',$myQuestionCount],
      ] as [$icon,$label,$val])
      <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);">
        <span style="font-size:13px;color:var(--text-2);">{{ $icon }} {{ $label }}</span>
        <span style="font-size:14px;font-weight:800;color:var(--text);">{{ $val }}</span>
      </div>
      @endforeach
    </div>

    {{-- Premium --}}
    @if(!$user->isPremium())
    <div class="card" style="padding:20px;border-color:rgba(245,158,11,.25);background:rgba(245,158,11,.04);">
      <div style="font-size:32px;text-align:center;margin-bottom:10px;">💎</div>
      <div style="font-size:13px;font-weight:800;color:#f59e0b;text-align:center;margin-bottom:8px;">Premium авах</div>
      <div style="font-size:11px;color:var(--text-3);text-align:center;margin-bottom:14px;line-height:1.6;">AI тайлан, асуулт үүсгэх болон бусад боломжийг нээнэ үү</div>
      <a href="{{ route('premium.index') }}" class="ey-btn ey-btn-full"
         style="background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;border:none;font-size:13px;justify-content:center;">
        Premium авах →
      </a>
    </div>
    @endif
  </div>

  {{-- Right: edit form --}}
  <div style="display:flex;flex-direction:column;gap:14px;">

    {{-- Personal info --}}
    <div class="card" style="padding:24px;">
      <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">✏️ Мэдээлэл засах</div>
      <form method="POST" action="{{ route('profile.update') }}">
        @csrf @method('PATCH')
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
          <div>
            <label style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px;">Нэр *</label>
            <input type="text" name="name" value="{{ old('name',$user->name) }}" required class="ey-input" style="width:100%;">
            @error('name')<div style="color:#f87171;font-size:11px;margin-top:4px;">{{ $message }}</div>@enderror
          </div>
          <div>
            <label style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px;">Имэйл *</label>
            <input type="email" name="email" value="{{ old('email',$user->email) }}" required class="ey-input" style="width:100%;">
            @error('email')<div style="color:#f87171;font-size:11px;margin-top:4px;">{{ $message }}</div>@enderror
          </div>
          <div>
            <label style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px;">Ажлын газар / Сургууль</label>
            <input type="text" name="school" value="{{ old('school',$user->school) }}" placeholder="Сургуулийн нэр" class="ey-input" style="width:100%;">
          </div>
          <div>
            <label style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px;">Хот / Аймаг</label>
            <input type="text" name="city" value="{{ old('city',$user->city) }}" placeholder="Улаанбаатар" class="ey-input" style="width:100%;">
          </div>
        </div>
        <div style="margin-top:16px;">
          <button type="submit" class="ey-btn ey-btn-primary">Хадгалах</button>
        </div>
      </form>
    </div>

    {{-- Password --}}
    <div class="card" style="padding:24px;">
      <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">🔐 Нууц үг солих</div>
      <form method="POST" action="{{ route('password.update') }}">
        @csrf @method('PUT')
        <div style="display:flex;flex-direction:column;gap:14px;">
          <div>
            <label style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px;">Одоогийн нууц үг</label>
            <input type="password" name="current_password" class="ey-input" style="width:100%;">
            @error('current_password')<div style="color:#f87171;font-size:11px;margin-top:4px;">{{ $message }}</div>@enderror
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div>
              <label style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px;">Шинэ нууц үг</label>
              <input type="password" name="password" class="ey-input" style="width:100%;">
            </div>
            <div>
              <label style="font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px;">Давтах</label>
              <input type="password" name="password_confirmation" class="ey-input" style="width:100%;">
            </div>
          </div>
          @error('password')<div style="color:#f87171;font-size:11px;">{{ $message }}</div>@enderror
        </div>
        <div style="margin-top:16px;">
          <button type="submit" class="ey-btn ey-btn-ghost">Нууц үг солих</button>
        </div>
      </form>
    </div>

    {{-- Settings --}}
    <div class="card" style="padding:24px;">
      <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:18px;">⚙️ Тохиргоо</div>
      <div style="display:flex;flex-direction:column;gap:0;">
        @foreach([
          ['toggle-dark','🌙','Харанхуй горим'],
          ['toggle-notification','🔔','Мэдэгдэл'],
          ['toggle-sound','🔊','Дуу'],
        ] as [$id,$icon,$label])
        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid var(--border);">
          <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:18px;">{{ $icon }}</span>
            <span style="font-size:13px;font-weight:600;color:var(--text);">{{ $label }}</span>
          </div>
          <button id="{{ $id }}" class="ey-toggle off" type="button"></button>
        </div>
        @endforeach
      </div>
    </div>

    {{-- Danger --}}
    <div class="card" style="padding:20px;border-color:rgba(239,68,68,.2);">
      <div style="font-size:13px;font-weight:800;color:rgba(239,68,68,.7);margin-bottom:12px;">⚠️ Аюултай бүс</div>
      <form method="POST" action="{{ route('profile.destroy') }}"
            onsubmit="return confirm('Бүртгэлийг устгах уу? Энэ үйлдлийг буцаах боломжгүй.')">
        @csrf @method('DELETE')
        <div style="margin-bottom:10px;">
          <input type="password" name="password" placeholder="Нууц үгээ оруулна уу" class="ey-input" style="width:100%;">
        </div>
        <button type="submit" class="ey-btn ey-btn-full" style="background:rgba(239,68,68,.1);color:#f87171;border-color:rgba(239,68,68,.25);font-size:13px;">
          Бүртгэл устгах
        </button>
      </form>
    </div>

  </div>
</div>
@endsection

@push('scripts')
<script>
(function(){
  var darkMode     = localStorage.getItem('ey-dark-mode') === '1';
  var soundEnabled = localStorage.getItem('ey-sound') !== '0';
  var notifEnabled = localStorage.getItem('ey-notification') === '1';

  function applyDark(on){
    document.body.classList.toggle('dark-mode',on);
    var b=document.getElementById('toggle-dark'); if(b)b.classList.toggle('off',!on);
    localStorage.setItem('ey-dark-mode',on?'1':'0');
  }
  function applySound(on){
    var b=document.getElementById('toggle-sound'); if(b)b.classList.toggle('off',!on);
    localStorage.setItem('ey-sound',on?'1':'0'); soundEnabled=on;
  }
  function applyNotif(on){
    var b=document.getElementById('toggle-notification'); if(b)b.classList.toggle('off',!on);
    localStorage.setItem('ey-notification',on?'1':'0'); notifEnabled=on;
  }
  function showToast(msg){
    var t=document.createElement('div');
    t.textContent=msg;
    t.style.cssText='position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:rgba(20,20,30,.95);color:#fff;padding:12px 24px;border-radius:99px;font-size:14px;font-weight:600;z-index:9999;border:1px solid rgba(255,255,255,.1);';
    document.body.appendChild(t);
    setTimeout(function(){t.style.opacity='0';setTimeout(function(){t.remove();},300);},2200);
  }
  function playClick(){
    if(!soundEnabled)return;
    try{var c=new(window.AudioContext||window.webkitAudioContext)(),o=c.createOscillator(),g=c.createGain();o.connect(g);g.connect(c.destination);o.frequency.value=880;g.gain.setValueAtTime(.12,c.currentTime);g.gain.exponentialRampToValueAtTime(.001,c.currentTime+.12);o.start();o.stop(c.currentTime+.12);}catch(e){}
  }

  applyDark(darkMode); applySound(soundEnabled);
  if(typeof Notification!=='undefined'&&Notification.permission==='granted')applyNotif(notifEnabled);

  var bd=document.getElementById('toggle-dark');
  var bs=document.getElementById('toggle-sound');
  var bn=document.getElementById('toggle-notification');

  if(bd) bd.addEventListener('click',function(){ darkMode=!darkMode; applyDark(darkMode); playClick(); showToast(darkMode?'🌙 Харанхуй горим асаагдлаа':'☀️ Гэрэл горим'); });
  if(bs) bs.addEventListener('click',function(){ soundEnabled=!soundEnabled; applySound(soundEnabled); if(soundEnabled)playClick(); showToast(soundEnabled?'🔊 Дуу асаагдлаа':'🔇 Дуу унтраагдлаа'); });
  if(bn) bn.addEventListener('click',function(){
    if(!notifEnabled||Notification.permission!=='granted'){
      Notification.requestPermission().then(function(p){
        if(p==='granted'){applyNotif(true);playClick();showToast('🔔 Мэдэгдэл асаагдлаа');}
        else{applyNotif(false);showToast('❌ Зөвшөөрөгдсөнгүй');}
      });
    } else { applyNotif(false); playClick(); showToast('🔕 Мэдэгдэл унтраагдлаа'); }
  });
})();
</script>
@endpush
