/* ===================================================
   EYESH.AI — Main JavaScript
   =================================================== */

document.addEventListener('DOMContentLoaded', () => {

    /* ── Mobile sidebar toggle ── */
    const menuBtn = document.getElementById('ey-menu-btn');
    const sidebar = document.querySelector('.ey-sidebar');
    const overlay = document.getElementById('ey-overlay');

    if (menuBtn && sidebar) {
        menuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            if (overlay) overlay.classList.toggle('active');
        });
    }
    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
        });
    }

    /* ── Animate progress bars on load ── */
    document.querySelectorAll('[data-width]').forEach(el => {
        setTimeout(() => { el.style.width = el.dataset.width + '%'; }, 200);
    });

    /* ── XP bar animation ── */
    document.querySelectorAll('.ey-progress-fill').forEach(bar => {
        const target = bar.style.width;
        bar.style.width = '0';
        setTimeout(() => { bar.style.width = target; }, 300);
    });

    /* ── Daily challenge timer ── */
    const timerEl = document.getElementById('ey-challenge-timer');
    if (timerEl) {
        let seconds = parseInt(timerEl.dataset.seconds || 300);
        const tick = () => {
            if (seconds <= 0) { timerEl.textContent = '00:00'; return; }
            const m = Math.floor(seconds / 60).toString().padStart(2, '0');
            const s = (seconds % 60).toString().padStart(2, '0');
            timerEl.textContent = `${m}:${s}`;
            seconds--;
            setTimeout(tick, 1000);
        };
        tick();
    }

    /* ── Daily challenge answer selection ── */
    const challengeForm = document.getElementById('ey-challenge-form');
    if (challengeForm) {
        document.querySelectorAll('.ey-opt').forEach(btn => {
            btn.addEventListener('click', function () {
                if (this.disabled) return;
                const answerId = this.dataset.answerId;
                const challengeId = challengeForm.dataset.challengeId;

                document.querySelectorAll('.ey-opt').forEach(b => b.disabled = true);

                fetch(`/daily-challenge/${challengeId}/submit`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ answer_id: answerId }),
                })
                .then(r => r.json())
                .then(data => {
                    this.classList.add(data.correct ? 'correct' : 'wrong');
                    if (!data.correct) {
                        document.querySelector(`[data-answer-id="${data.correct_id}"]`)?.classList.add('correct');
                    }
                    const xpEl = document.getElementById('ey-challenge-xp');
                    if (xpEl && data.xp_earned > 0) {
                        xpEl.textContent = `+${data.xp_earned} XP олдлоо! 🎉`;
                        xpEl.classList.remove('d-none');
                    }
                })
                .catch(() => { this.classList.remove('wrong','correct'); document.querySelectorAll('.ey-opt').forEach(b => b.disabled = false); });
            });
        });
    }



    /* ── Exam countdown timer ── */
    const examTimer = document.getElementById('ey-exam-timer');
    if (examTimer) {
        let remaining = parseInt(examTimer.dataset.remaining || 0);
        const warningEl = document.getElementById('ey-timer-warning');
        const tick = () => {
            if (remaining <= 0) {
                document.getElementById('ey-submit-form')?.submit();
                return;
            }
            const h = Math.floor(remaining / 3600);
            const m = Math.floor((remaining % 3600) / 60).toString().padStart(2, '0');
            const s = (remaining % 60).toString().padStart(2, '0');
            examTimer.textContent = h > 0 ? `${h}:${m}:${s}` : `${m}:${s}`;
            if (remaining <= 300 && warningEl) warningEl.classList.remove('d-none');
            if (remaining <= 60) examTimer.style.color = 'var(--red)';
            remaining--;
            setTimeout(tick, 1000);
        };
        tick();
    }

    /* ── AI Explain button ── */
    document.querySelectorAll('.ey-ai-explain-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const questionId = this.dataset.questionId;
            const answerId = this.dataset.selectedAnswer;
            const container = document.getElementById(`ey-explanation-${questionId}`);
            if (!container) return;

            this.disabled = true;
            this.textContent = 'Тайлбарлаж байна...';
            container.innerHTML = '<div class="ey-alert ey-alert-info">🤖 AI тайлбарлаж байна...</div>';
            container.classList.remove('d-none');

            fetch(`/ai/explain/${questionId}?selected_answer_id=${answerId}`)
                .then(r => r.json())
                .then(data => {
                    container.innerHTML = `<div class="ey-alert ey-alert-info">${data.explanation.replace(/\n/g, '<br>')}</div>`;
                    this.textContent = 'Тайлбар харуулсан';
                })
                .catch(() => {
                    container.innerHTML = '<div class="ey-alert ey-alert-danger">Тайлбар авахад алдаа гарлаа.</div>';
                    this.disabled = false;
                    this.textContent = '🤖 AI тайлбар';
                });
        });
    });

    /* ── AI Chat ── */
    const chatForm = document.getElementById('ey-chat-form');
    if (chatForm) {
        let history = [];
        const messagesEl = document.getElementById('ey-chat-messages');
        const inputEl = document.getElementById('ey-chat-input');

        chatForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const msg = inputEl.value.trim();
            if (!msg) return;
            inputEl.value = '';

            appendMessage('user', msg);
            history.push({ role: 'user', content: msg });

            const thinkingEl = appendMessage('assistant', '💭 Бодож байна...');

            try {
                const r = await fetch('/ai/chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ message: msg, history: history.slice(-10) }),
                });
                const data = await r.json();
                thinkingEl.innerHTML = data.response?.replace(/\n/g, '<br>') || 'Алдаа гарлаа.';
                if (data.success) history.push({ role: 'assistant', content: data.response });
            } catch {
                thinkingEl.textContent = 'Сүлжээний алдаа гарлаа.';
            }

            messagesEl.scrollTop = messagesEl.scrollHeight;
        });

        function appendMessage(role, text) {
            const div = document.createElement('div');
            div.className = `ey-chat-msg ey-chat-${role}`;
            div.innerHTML = text;
            messagesEl?.appendChild(div);
            messagesEl.scrollTop = messagesEl.scrollHeight;
            return div;
        }
    }

    /* ── Weak topic AI analysis ── */
    const weakBtn = document.getElementById('ey-weak-analyze-btn');
    if (weakBtn) {
        weakBtn.addEventListener('click', function () {
            this.disabled = true;
            this.textContent = 'Шинжилж байна...';
            const container = document.getElementById('ey-weak-analysis');

            fetch('/ai/analyze-weak-topics')
                .then(r => r.json())
                .then(data => {
                    if (data.success && container) {
                        container.innerHTML = `<div class="ey-alert ey-alert-info">${data.analysis.analysis.replace(/\n/g,'<br>')}</div>`;
                        container.classList.remove('d-none');
                    }
                    this.textContent = '✅ Шинжилгээ дууссан';
                })
                .catch(() => { this.disabled = false; this.textContent = '🤖 AI шинжилгээ'; });
        });
    }

    /* ── Question generator ── */
    const genForm = document.getElementById('ey-gen-form');
    if (genForm) {
        genForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = genForm.querySelector('[type=submit]');
            btn.disabled = true; btn.textContent = 'Үүсгэж байна...';
            const container = document.getElementById('ey-generated-questions');

            const formData = new FormData(genForm);
            const r = await fetch('/ai/generate-questions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(Object.fromEntries(formData)),
            });
            const data = await r.json();
            btn.disabled = false; btn.textContent = 'Асуулт үүсгэх';

            if (data.success && container) {
                container.innerHTML = data.questions.map((q, i) => `
                    <div class="ey-card ey-mb-md">
                        <div class="ey-card-body">
                            <p class="ey-bold ey-mb-sm">${i+1}. ${q.question}</p>
                            ${q.options.map(o => `<div class="ey-text-sm ey-muted ey-mb-sm">${o}</div>`).join('')}
                            <div class="ey-badge ey-badge-green">Зөв: ${q.answer}</div>
                            <p class="ey-text-sm ey-muted ey-mt-md">${q.explanation}</p>
                        </div>
                    </div>`).join('');
                container.classList.remove('d-none');
            }
        });
    }

    /* ── Study plan generator ── */
    const planForm = document.getElementById('ey-plan-form');
    if (planForm) {
        planForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = planForm.querySelector('[type=submit]');
            btn.disabled = true; btn.textContent = 'Төлөвлөгөө гарга байна...';
            const container = document.getElementById('ey-plan-result');

            const formData = new FormData(planForm);
            const r = await fetch('/ai/study-plan/generate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(Object.fromEntries(formData)),
            });
            const data = await r.json();
            btn.disabled = false; btn.textContent = '📅 Төлөвлөгөө гаргах';

            if (data.success && container) {
                container.innerHTML = `
                    <div class="ey-card">
                        <div class="ey-card-header"><span class="ey-card-title">📅 ${data.plan.title}</span></div>
                        <div class="ey-card-body">${data.plan.content.replace(/\n/g,'<br>')}</div>
                    </div>`;
                container.classList.remove('d-none');
            }
        });
    }

    /* ── Image solver ── */
    const imgForm = document.getElementById('ey-image-solver-form');
    if (imgForm) {
        imgForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = imgForm.querySelector('[type=submit]');
            btn.disabled = true; btn.textContent = 'Шийдэж байна...';
            const container = document.getElementById('ey-image-result');
            const formData = new FormData(imgForm);

            const r = await fetch('/ai/image-solver/solve', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: formData });
            const data = await r.json();
            btn.disabled = false; btn.textContent = '🔍 Шийдэх';

            if (data.success && container) {
                container.innerHTML = `<div class="ey-alert ey-alert-info">${data.solution.replace(/\n/g,'<br>')}</div>`;
                container.classList.remove('d-none');
            }
        });

        const imgInput = document.getElementById('ey-image-input');
        const preview = document.getElementById('ey-image-preview');
        imgInput?.addEventListener('change', () => {
            const f = imgInput.files[0];
            if (f && preview) { preview.src = URL.createObjectURL(f); preview.classList.remove('d-none'); }
        });
    }

    /* ── Flash message auto-dismiss ── */
    document.querySelectorAll('.ey-flash').forEach(el => {
        setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 400); }, 4000);
    });

    /* ── Active nav highlight ── */
    const path = window.location.pathname;
    document.querySelectorAll('.ey-nav-item').forEach(item => {
        if (item.getAttribute('href') && path.startsWith(item.getAttribute('href')) && item.getAttribute('href') !== '/') {
            item.classList.add('active');
        }
    });

    /* ── Toggle switches ── */
    document.querySelectorAll('.ey-toggle').forEach(btn => {
        btn.addEventListener('click', function () { this.classList.toggle('off'); });
    });

    /* ── Lesson progress update ── */
    const videoEl = document.getElementById('ey-lesson-video');
    if (videoEl) {
        const lessonId = videoEl.dataset.lessonId;
        let reported = false;
        videoEl.addEventListener('timeupdate', () => {
            const pct = Math.round(videoEl.currentTime / videoEl.duration * 100);
            if (pct >= 80 && !reported) {
                reported = true;
                fetch(`/lessons/${lessonId}/complete`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                }).catch(() => {});
            }
        });
    }

});
