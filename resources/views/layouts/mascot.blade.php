{{-- ═══════════════════════════════════════════════════════════
     EYESH AI — Floating Mascot Component
     Include before </body> in layouts/app.blade.php:
     @include('layouts.mascot')
═══════════════════════════════════════════════════════════ --}}

<div id="mascot-root" style="position:fixed;bottom:24px;right:24px;z-index:9999;user-select:none;transition:all 0.4s cubic-bezier(0.34,1.56,0.64,1);">

  {{-- ── Speech Bubble ─────────────────────────────────────── --}}
  <div id="m-bubble" style="
    position:absolute;bottom:148px;right:10px;
    background:var(--surface);border:1px solid var(--border-2);
    border-radius:16px;padding:10px 14px;
    font-size:13px;font-weight:700;color:var(--text);
    line-height:1.5;max-width:200px;
    box-shadow:0 8px 24px rgba(0,0,0,0.12);
    opacity:0;transform:translateY(6px) scale(0.95);
    transition:all 0.28s cubic-bezier(0.34,1.56,0.64,1);
    pointer-events:none;">
    <span id="m-bubble-text">Сайн байна уу!</span>
    <div style="position:absolute;bottom:-9px;right:22px;
      width:0;height:0;
      border-left:8px solid transparent;
      border-right:8px solid transparent;
      border-top:9px solid var(--border-2);">
    </div>
    <div style="position:absolute;bottom:-7px;right:23px;
      width:0;height:0;
      border-left:7px solid transparent;
      border-right:7px solid transparent;
      border-top:8px solid var(--surface);">
    </div>
  </div>

  {{-- ── Minimize button ──────────────────────────────────── --}}
  <button id="m-toggle" onclick="mascotHide()"
    style="position:absolute;top:-8px;right:-8px;
    width:20px;height:20px;border-radius:50%;
    background:var(--surface-2);border:1px solid var(--border);
    font-size:9px;cursor:pointer;color:var(--text-3);
    display:flex;align-items:center;justify-content:center;
    transition:all 0.15s;z-index:2;padding:0;"
    title="Нуух">✕</button>

  {{-- ── Minimized pill (shown when hidden) ──────────────── --}}
  <button id="m-pill" onclick="mascotShow()"
    style="display:none;
    background:linear-gradient(135deg,#4f46e5,#7c3aed);
    color:#fff;border:none;border-radius:99px;
    padding:8px 16px;font-size:13px;font-weight:700;
    cursor:pointer;box-shadow:0 4px 14px rgba(99,102,241,0.4);
    font-family:'Nunito',sans-serif;transition:all 0.2s;"
    title="Mascot нээх">🐾 EYESH</button>

  {{-- ── Mascot Body ──────────────────────────────────────── --}}
  <div id="m-body" onclick="mascotClick()" style="cursor:pointer;display:block;">
    <svg id="m-svg" width="96" height="128" viewBox="0 0 120 160"
         xmlns="http://www.w3.org/2000/svg">

      {{-- Shadow --}}
      <ellipse cx="60" cy="157" rx="26" ry="5" fill="rgba(0,0,0,0.07)"/>

      {{-- Tail --}}
      <g id="m-tail" style="transform-origin:40px 128px">
        <path d="M40 126 Q22 115 15 105 Q11 97 19 93 Q27 89 33 100 Q39 111 40 121Z"
              fill="#6366f1" opacity="0.75"/>
      </g>

      {{-- Body --}}
      <rect x="26" y="91" width="68" height="57" rx="20" fill="#6366f1"/>

      {{-- Belly sheen --}}
      <ellipse cx="60" cy="118" rx="19" ry="21" fill="#818cf8" opacity="0.45"/>

      {{-- Left arm --}}
      <g id="m-arm-l" style="transform-origin:26px 104px">
        <rect x="11" y="100" width="16" height="28" rx="8" fill="#5b5bd6"/>
      </g>

      {{-- Right arm --}}
      <g id="m-arm-r" style="transform-origin:94px 104px">
        <rect x="93" y="100" width="16" height="28" rx="8" fill="#5b5bd6"/>
      </g>

      {{-- Legs --}}
      <rect x="34" y="138" width="17" height="21" rx="8" fill="#4f46e5"/>
      <rect x="69" y="138" width="17" height="21" rx="8" fill="#4f46e5"/>

      {{-- Head --}}
      <circle cx="60" cy="71" r="38" fill="#818cf8"/>

      {{-- Ears --}}
      <ellipse cx="27" cy="44" rx="11" ry="15" fill="#6366f1"/>
      <ellipse cx="93" cy="44" rx="11" ry="15" fill="#6366f1"/>
      <ellipse cx="27" cy="44" rx="5.5" ry="8.5" fill="#c7d2fe"/>
      <ellipse cx="93" cy="44" rx="5.5" ry="8.5" fill="#c7d2fe"/>

      {{-- Eyes --}}
      <g id="m-eye-group" style="transform-origin:60px 70px">
        <circle cx="47" cy="70" r="11" fill="white"/>
        <circle cx="73" cy="70" r="11" fill="white"/>
        <circle id="m-pl" cx="49" cy="71" r="5.5" fill="#1e1b4b"/>
        <circle id="m-pr" cx="75" cy="71" r="5.5" fill="#1e1b4b"/>
        <circle cx="51" cy="69" r="2.2" fill="white"/>
        <circle cx="77" cy="69" r="2.2" fill="white"/>
      </g>

      {{-- Brows (default neutral) --}}
      <path id="m-brow-l" d="M39 56 Q47 52 53 55" stroke="#4f46e5" stroke-width="2.2"
            fill="none" stroke-linecap="round"/>
      <path id="m-brow-r" d="M67 55 Q73 52 81 56" stroke="#4f46e5" stroke-width="2.2"
            fill="none" stroke-linecap="round"/>

      {{-- Mouth --}}
      <path id="m-mouth" d="M50 84 Q60 91 70 84" stroke="#3730a3" stroke-width="2.5"
            fill="none" stroke-linecap="round"/>

      {{-- Cheeks --}}
      <circle cx="34" cy="79" r="9" fill="#f472b6" opacity="0.28"/>
      <circle cx="86" cy="79" r="9" fill="#f472b6" opacity="0.28"/>

      {{-- Book prop (study state) --}}
      <g id="m-book" opacity="0" style="transition:opacity 0.3s">
        <rect x="70" y="106" width="26" height="20" rx="3" fill="#fbbf24"/>
        <line x1="83" y1="106" x2="83" y2="126" stroke="#d97706" stroke-width="1.5"/>
        <rect x="73" y="110" width="8" height="2" rx="1" fill="#d97706" opacity="0.6"/>
        <rect x="73" y="115" width="8" height="2" rx="1" fill="#d97706" opacity="0.6"/>
        <rect x="73" y="120" width="5" height="2" rx="1" fill="#d97706" opacity="0.6"/>
      </g>

      {{-- Sleep ZZZ (tired state) --}}
      <g id="m-zzz" opacity="0">
        <text x="85" y="52" font-size="11" fill="#a5b4fc" font-weight="700" font-family="sans-serif">z</text>
        <text x="92" y="43" font-size="14" fill="#818cf8" font-weight="700" font-family="sans-serif">Z</text>
        <text x="100" y="32" font-size="17" fill="#6366f1" font-weight="700" font-family="sans-serif">Z</text>
      </g>
    </svg>
  </div>

  {{-- Star particles --}}
  <div id="m-particles" style="position:absolute;inset:0;pointer-events:none;overflow:visible;"></div>
</div>

{{-- ─────────────────────────────────────────────────────────
     MASCOT STYLES
───────────────────────────────────────────────────────── --}}
<style>
@keyframes m-idle    { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-6px)} }
@keyframes m-happy   { 0%{transform:translateY(0) rotate(0)} 20%{transform:translateY(-18px) rotate(-6deg)} 45%{transform:translateY(-20px) rotate(6deg)} 70%{transform:translateY(-8px) rotate(-3deg)} 100%{transform:translateY(0) rotate(0)} }
@keyframes m-sad     { 0%,100%{transform:translateY(0) rotate(0)} 50%{transform:translateY(5px) rotate(4deg)} }
@keyframes m-xp      { 0%,100%{transform:scale(1) rotate(0)} 20%{transform:scale(1.14) rotate(-7deg)} 40%{transform:scale(1.14) rotate(7deg)} 65%{transform:scale(1.08) rotate(-3deg)} 80%{transform:scale(1.08) rotate(3deg)} }
@keyframes m-blink   { 0%,87%,100%{transform:scaleY(1)} 93%{transform:scaleY(0.07)} }
@keyframes m-tail    { 0%,100%{transform:rotate(0)} 35%{transform:rotate(16deg)} 70%{transform:rotate(-10deg)} }
@keyframes m-arm-wave-r { 0%,100%{transform:rotate(0)} 30%{transform:rotate(-28deg)} 70%{transform:rotate(14deg)} }
@keyframes m-arm-wave-l { 0%,100%{transform:rotate(0)} 30%{transform:rotate(28deg)} 70%{transform:rotate(-14deg)} }
@keyframes m-star    { 0%{opacity:1;transform:translate(0,0) scale(1)} 100%{opacity:0;transform:translate(var(--tx),var(--ty)) scale(0.2)} }
@keyframes m-bounce-in { 0%{transform:scale(0) translateY(40px)} 60%{transform:scale(1.1)} 100%{transform:scale(1) translateY(0)} }
@keyframes m-zzz-float { 0%,100%{opacity:0.6;transform:translateY(0)} 50%{opacity:1;transform:translateY(-4px)} }

#m-body { animation: m-idle 2.4s ease-in-out infinite; }
#m-body.is-happy  { animation: m-happy 0.75s ease-out !important; }
#m-body.is-sad    { animation: m-sad   1.1s ease-in-out 2 !important; }
#m-body.is-xp     { animation: m-xp   0.95s ease-out !important; }
#m-eye-group { animation: m-blink 3.8s ease-in-out infinite; transform-origin: 60px 70px; }
#m-tail { animation: m-tail 2s ease-in-out infinite; }

#m-body.is-happy #m-arm-l { animation: m-arm-wave-l 0.6s ease-in-out 2; }
#m-body.is-happy #m-arm-r { animation: m-arm-wave-r 0.6s ease-in-out 2; }

#m-zzz { animation: m-zzz-float 2s ease-in-out infinite; }

#mascot-root.is-entering { animation: m-bounce-in 0.5s cubic-bezier(0.34,1.56,0.64,1); }
</style>

{{-- ─────────────────────────────────────────────────────────
     MASCOT SCRIPT
───────────────────────────────────────────────────────── --}}
<script>
(function () {

  const ROOT    = document.getElementById('mascot-root');
  const BODY    = document.getElementById('m-body');
  const BUBBLE  = document.getElementById('m-bubble');
  const BTEXT   = document.getElementById('m-bubble-text');
  const MOUTH   = document.getElementById('m-mouth');
  const BROWL   = document.getElementById('m-brow-l');
  const BROWR   = document.getElementById('m-brow-r');
  const PL      = document.getElementById('m-pl');
  const PR      = document.getElementById('m-pr');
  const PTCL    = document.getElementById('m-particles');
  const BOOK    = document.getElementById('m-book');
  const ZZZ     = document.getElementById('m-zzz');
  const PILL    = document.getElementById('m-pill');

  let bubbleTimer  = null;
  let idleTimer    = null;
  let sleepTimer   = null;
  let lastActivity = Date.now();
  let isSleeping   = false;
  let visible      = localStorage.getItem('eyesh_mascot') !== 'hidden';

  if (!visible) { ROOT.style.display = 'none'; PILL.style.display = 'block'; }

  // ── Messages ──────────────────────────────────────────────
  const MSGS = {
    greet:   ['Сайн байна уу! 👋', 'Тавтай морил!', 'Өнөөдөр шалгалт өгөх үү? 📚'],
    correct: ['Зөв! Маш сайн! ⭐', 'Гайхалтай байна!', 'Баяр хүргэе! 🎉', 'Чи хамгийн шилдэг!'],
    wrong:   ['Тайвширч дахин бод!', 'Алдаа = суралцах боломж 💪', 'Дахин оролдоорой!'],
    xp:      ['⚡ XP авлаа! Супер!', 'Дэвшиж байна! 🚀', 'Маш сайн хичээллэж байна!'],
    levelup: ['🏆 Түвшин ахилаа! Баяр хүргэе!', '🎉 Шинэ түвшинд хүрлээ!'],
    idle:    ['Асуулт байна уу? 🤔', 'Миний хамт суралц!', 'Математик бод! 📐', 'Бид чадна! 💪', 'Шалгалт өгөх үү?', 'Дасгал хийцгээе! 📝'],
    wake:    ['Бэлтгэлээ үргэлжлүүлцгааь! 📚', 'Сайн амрав уу? Эхэлцгэе!'],
    study:   ['Хичээллэж байна... 📖', 'Математик давтаж байна!', 'AI тусалж байна! 🤖'],
    exam:    ['Шалгалтын цаг ирлээ! 💪', 'Амжилт хүсье! 🍀', 'Чадна, итгэлтэй байгаарай!'],
    results: ['Үр дүнгээ шалгаарай! 📊', 'Чи маш сайн хичээллэсэн!'],
  };

  function rnd(arr) { return arr[Math.floor(Math.random() * arr.length)]; }

  // ── Show bubble ──────────────────────────────────────────
  function showBubble(text, duration = 3200) {
    BTEXT.textContent = text;
    BUBBLE.style.opacity   = '1';
    BUBBLE.style.transform = 'translateY(0) scale(1)';
    clearTimeout(bubbleTimer);
    bubbleTimer = setTimeout(() => {
      BUBBLE.style.opacity   = '0';
      BUBBLE.style.transform = 'translateY(6px) scale(0.95)';
    }, duration);
  }

  // ── Mouth shapes ─────────────────────────────────────────
  const MOUTHS = {
    happy:   'M50 84 Q60 92 70 84',
    sad:     'M50 88 Q60 81 70 88',
    excited: 'M46 82 Q60 97 74 82',
    open:    'M49 84 Q60 96 71 84',
    neutral: 'M50 86 Q60 86 70 86',
    sleep:   'M52 87 Q60 83 68 87',
  };
  function setMouth(type) {
    MOUTH.setAttribute('d', MOUTHS[type] || MOUTHS.neutral);
  }

  // ── Brow shapes ──────────────────────────────────────────
  function setBrows(type) {
    const brows = {
      happy:   ['M39 55 Q47 50 53 53', 'M67 53 Q73 50 81 55'],
      sad:     ['M40 53 Q47 57 53 55', 'M67 55 Q73 57 80 53'],
      angry:   ['M38 55 Q47 61 54 57', 'M66 57 Q73 61 82 55'],
      neutral: ['M39 56 Q47 52 53 55', 'M67 55 Q73 52 81 56'],
      excited: ['M37 53 Q47 48 54 52', 'M66 52 Q73 48 83 53'],
    };
    const b = brows[type] || brows.neutral;
    BROWL.setAttribute('d', b[0]);
    BROWR.setAttribute('d', b[1]);
  }

  // ── Trigger animation ────────────────────────────────────
  function triggerAnim(cls, duration = 750) {
    BODY.classList.remove('is-happy', 'is-sad', 'is-xp');
    void BODY.offsetWidth;
    BODY.classList.add(cls);
    setTimeout(() => BODY.classList.remove(cls), duration);
  }

  // ── Particles ────────────────────────────────────────────
  function spawnStars(count = 5, emojis = ['⭐','✨','💫','⚡','🎉']) {
    for (let i = 0; i < count; i++) {
      const s   = document.createElement('div');
      const em  = emojis[Math.floor(Math.random() * emojis.length)];
      const tx  = (Math.random() - 0.5) * 100;
      const ty  = -(40 + Math.random() * 70);
      const sz  = 12 + Math.random() * 9;
      const del = i * 0.07;
      const dur = 0.55 + Math.random() * 0.4;
      s.style.cssText = `
        position:absolute;font-size:${sz}px;pointer-events:none;
        left:${25 + Math.random() * 55}px;top:${30 + Math.random() * 50}px;
        --tx:${tx}px;--ty:${ty}px;
        animation:m-star ${dur}s ease-out ${del}s forwards;`;
      s.textContent = em;
      PTCL.appendChild(s);
      setTimeout(() => s.remove(), (dur + del + 0.1) * 1000);
    }
  }

  // ── Wake from sleep ──────────────────────────────────────
  function wakeUp() {
    if (!isSleeping) return;
    isSleeping = false;
    ZZZ.style.opacity = '0';
    setMouth('happy');
    setBrows('happy');
    showBubble(rnd(MSGS.wake));
    triggerAnim('is-happy');
  }

  // ── Sleep check ──────────────────────────────────────────
  function checkSleep() {
    const idle = (Date.now() - lastActivity) / 1000;
    if (idle > 120 && !isSleeping) {
      isSleeping = true;
      ZZZ.style.opacity = '1';
      setMouth('sleep');
      setBrows('neutral');
      showBubble('😴 Сэрэмжлүүл!', 2500);
    }
    clearTimeout(sleepTimer);
    sleepTimer = setTimeout(checkSleep, 30000);
  }

  // ── Activity reset ───────────────────────────────────────
  ['mousemove', 'keydown', 'click', 'scroll'].forEach(ev => {
    document.addEventListener(ev, () => {
      lastActivity = Date.now();
      if (isSleeping) wakeUp();
    }, { passive: true });
  });

  // ── Idle messages ─────────────────────────────────────────
  function scheduleIdle() {
    clearTimeout(idleTimer);
    const delay = 20000 + Math.random() * 15000;
    idleTimer = setTimeout(() => {
      if (!isSleeping && visible) {
        showBubble(rnd(MSGS.idle), 3000);
      }
      scheduleIdle();
    }, delay);
  }

  // ── Eye follow cursor ────────────────────────────────────
  document.addEventListener('mousemove', e => {
    if (!visible || isSleeping) return;
    const r   = ROOT.getBoundingClientRect();
    const cx  = r.left + r.width  * 0.5;
    const cy  = r.top  + r.height * 0.6;
    const max = 2.8;
    const ox  = Math.max(-max, Math.min(max, (e.clientX - cx) / 160));
    const oy  = Math.max(-max, Math.min(max, (e.clientY - cy) / 160));
    if (PL) { PL.setAttribute('cx', 49 + ox); PL.setAttribute('cy', 71 + oy); }
    if (PR) { PR.setAttribute('cx', 75 + ox); PR.setAttribute('cy', 71 + oy); }
  }, { passive: true });

  // ── Click (local) ────────────────────────────────────────
  window.mascotClick = function() {
    if (isSleeping) { wakeUp(); return; }
    triggerAnim('is-happy', 750);
    setMouth('excited');
    setBrows('excited');
    spawnStars(3);
    showBubble(rnd(MSGS.greet), 2800);
    setTimeout(() => { setMouth('happy'); setBrows('happy'); }, 800);
  };

  // ── PUBLIC API ───────────────────────────────────────────

  // Call when answer is correct
  window.mascotCorrect = function() {
    if (!visible) return;
    if (isSleeping) wakeUp();
    triggerAnim('is-happy', 750);
    setMouth('excited');
    setBrows('excited');
    spawnStars(5, ['⭐','✨','💫','🎉','👍']);
    showBubble(rnd(MSGS.correct), 3000);
    setTimeout(() => { setMouth('happy'); setBrows('happy'); }, 900);
  };

  // Call when answer is wrong
  window.mascotWrong = function() {
    if (!visible) return;
    if (isSleeping) wakeUp();
    triggerAnim('is-sad', 2000);
    setMouth('sad');
    setBrows('sad');
    showBubble(rnd(MSGS.wrong), 3500);
    setTimeout(() => { setMouth('happy'); setBrows('neutral'); }, 2200);
  };

  // Call when XP gained — mascotXP(100)
  window.mascotXP = function(amount) {
    if (!visible) return;
    if (isSleeping) wakeUp();
    triggerAnim('is-xp', 950);
    setMouth('excited');
    setBrows('excited');
    spawnStars(7, ['⭐','✨','💫','⚡','🌟']);
    showBubble('⚡ +' + (amount || 50) + ' XP! Маш сайн!', 3200);
    setTimeout(() => { setMouth('happy'); setBrows('happy'); }, 1100);
  };

  // Call when level up
  window.mascotLevelUp = function(level) {
    if (!visible) return;
    if (isSleeping) wakeUp();
    triggerAnim('is-xp', 1000);
    setMouth('excited');
    setBrows('excited');
    spawnStars(10, ['🏆','⭐','🎉','✨','🌟','💫']);
    showBubble((level ? 'Lv.' + level + ' ' : '') + rnd(MSGS.levelup), 4000);
    setTimeout(() => { setMouth('happy'); setBrows('happy'); }, 1200);
  };

  // Call when starting exam
  window.mascotExamStart = function() {
    if (!visible) return;
    if (isSleeping) wakeUp();
    triggerAnim('is-happy', 750);
    setMouth('excited');
    setBrows('excited');
    showBubble(rnd(MSGS.exam), 3000);
    setTimeout(() => { setMouth('happy'); setBrows('happy'); }, 900);
  };

  // Call on results page
  window.mascotShowResults = function(pct) {
    if (!visible) return;
    if (isSleeping) wakeUp();
    if (pct >= 80) {
      triggerAnim('is-xp', 950);
      setMouth('excited');
      spawnStars(6);
      showBubble('🏆 ' + pct + '%! Гайхалтай!', 4000);
    } else if (pct >= 60) {
      triggerAnim('is-happy', 750);
      setMouth('happy');
      showBubble('👍 ' + pct + '%! Сайн байна!', 3500);
    } else {
      triggerAnim('is-sad', 1800);
      setMouth('sad');
      setBrows('sad');
      showBubble('💪 ' + pct + '%... Дахин хичээ!', 3500);
      setTimeout(() => { setMouth('happy'); setBrows('neutral'); }, 2000);
    }
  };

  // Custom message
  window.mascotSay = function(text, duration) {
    if (!visible) return;
    if (isSleeping) wakeUp();
    showBubble(text, duration || 3000);
  };

  // Study mode
  window.mascotStudy = function() {
    if (!visible) return;
    if (isSleeping) wakeUp();
    BOOK.style.opacity = '1';
    setMouth('neutral');
    showBubble(rnd(MSGS.study), 3000);
    setTimeout(() => { BOOK.style.opacity = '0'; setMouth('happy'); }, 4000);
  };

  // Show/hide
  window.mascotHide = function() {
    visible = false;
    localStorage.setItem('eyesh_mascot', 'hidden');
    ROOT.style.transition = 'opacity 0.3s, transform 0.3s';
    ROOT.style.opacity    = '0';
    ROOT.style.transform  = 'scale(0.8) translateY(20px)';
    setTimeout(() => {
      ROOT.style.display = 'none';
      PILL.style.display = 'block';
    }, 320);
  };

  window.mascotShow = function() {
    visible = true;
    localStorage.setItem('eyesh_mascot', 'visible');
    PILL.style.display = 'none';
    ROOT.style.display = 'block';
    ROOT.style.opacity = '0';
    ROOT.style.transform = 'scale(0.8) translateY(20px)';
    requestAnimationFrame(() => {
      ROOT.style.transition = 'opacity 0.4s, transform 0.4s cubic-bezier(0.34,1.56,0.64,1)';
      ROOT.style.opacity    = '1';
      ROOT.style.transform  = 'scale(1) translateY(0)';
    });
    setTimeout(() => showBubble(rnd(MSGS.greet), 3000), 400);
  };

  // ── Init ─────────────────────────────────────────────────
  setMouth('happy');
  setBrows('happy');

  // Page-aware greeting
  const path = window.location.pathname;
  let initMsg = rnd(MSGS.greet);
  if (path.includes('/exams'))      initMsg = rnd(MSGS.exam);
  else if (path.includes('/lessons')) initMsg = rnd(MSGS.study);

  if (visible) {
    setTimeout(() => showBubble(initMsg, 3500), 1200);
  }

  checkSleep();
  scheduleIdle();

  // Expose internal for debugging
  window._mascot = { showBubble, triggerAnim, spawnStars };

})();
</script>
