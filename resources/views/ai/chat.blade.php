{{-- ai/chat.blade.php — Chat area (left) + Chat History sidebar (right) --}}
@extends('layouts.app')
@section('title', 'AI Туслагч')
@section('page-title', 'AI Туслагч')

@push('styles')
<style>
/* ════════════════════════════════════════
   Үндсэн container: chat | history sidebar
   ════════════════════════════════════════ */
#chat-root {
    display: grid;
    grid-template-columns: 1fr 272px;
    gap: 0;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    overflow: hidden;
    height: calc(100vh - 130px);
    min-height: 540px;
    background: var(--card);
}

/* ── Зүүн: Chat area ── */
#chat-main {
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border-right: 1px solid var(--border);
}
#chat-main-header {
    display: flex; align-items: center; gap: 10px;
    padding: 12px 16px;
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
}
#ey-chat-messages {
    flex: 1; overflow-y: auto;
    display: flex; flex-direction: column; gap: 10px;
    padding: 16px;
}
.ey-chat-msg {
    max-width: 78%; padding: 10px 14px;
    border-radius: 16px; font-size: 13.5px; line-height: 1.65;
}
.ey-chat-user {
    align-self: flex-end;
    background: var(--accent, #6366f1); color: #fff;
    border-bottom-right-radius: 4px;
}
.ey-chat-assistant {
    align-self: flex-start;
    background: var(--surface, #f9fafb);
    border: 1px solid var(--border); color: var(--text);
    border-bottom-left-radius: 4px;
}
#chat-footer {
    border-top: 1px solid var(--border);
    padding: 10px 14px; flex-shrink: 0;
}
#ey-chat-form { display: flex; gap: 8px; }
.ey-quick-btns { display: flex; gap: 5px; margin-top: 7px; flex-wrap: wrap; }

/* ── Баруун: Chat History sidebar ── */
#chat-sidebar {
    display: flex; flex-direction: column;
    background: var(--surface, #f9fafb);
    overflow: hidden;
}
#chat-sidebar-header {
    padding: 12px 12px 8px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
    flex-shrink: 0;
}
#chat-history-list { flex: 1; overflow-y: auto; padding: 4px 0; }

.chat-history-item {
    display: flex; align-items: center; gap: 7px;
    padding: 7px 10px; cursor: pointer;
    border-left: 3px solid transparent;
    transition: background .1s;
    min-height: 46px;
}
.chat-history-item:hover { background: rgba(0,0,0,.04); }
.chat-history-item.active {
    background: rgba(99,102,241,.08);
    border-left-color: #6366f1;
}
.chi-icon {
    width: 26px; height: 26px; flex-shrink: 0;
    border-radius: 7px; background: rgba(99,102,241,.12);
    display: flex; align-items: center; justify-content: center;
    font-size: 12px;
}
.chi-body { flex: 1; overflow: hidden; }
.chi-title {
    font-size: 11.5px; font-weight: 600; color: var(--text);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.chi-date { font-size: 10px; color: var(--text-muted); margin-top: 1px; }
.chi-del {
    opacity: 0; width: 18px; height: 18px; flex-shrink: 0;
    background: none; border: none; cursor: pointer;
    color: var(--text-muted); border-radius: 4px; font-size: 11px;
    display: flex; align-items: center; justify-content: center;
    transition: opacity .1s, background .1s;
}
.chat-history-item:hover .chi-del { opacity: 1; }
.chi-del:hover { background: rgba(239,68,68,.12); color: #ef4444; }
.chi-empty {
    padding: 28px 14px; text-align: center;
    color: var(--text-muted); font-size: 11.5px; line-height: 1.8;
}
.chi-empty-icon { font-size: 28px; margin-bottom: 8px; opacity: .5; }
.chi-group {
    font-size: 9.5px; font-weight: 700; color: var(--text-muted);
    text-transform: uppercase; letter-spacing: .07em;
    padding: 8px 12px 3px;
}

@keyframes blink { 0%,80%,100%{opacity:.2} 40%{opacity:1} }

@media (max-width: 860px) {
    #chat-root { grid-template-columns: 1fr; grid-template-rows: 1fr auto; }
    #chat-main { border-right: none; border-bottom: 1px solid var(--border); min-height: 400px; }
    #chat-sidebar { height: 220px; }
}
</style>
@endpush

@section('content')
<div id="chat-root">

    {{-- ── Зүүн: Chat area ── --}}
    <div id="chat-main">
        <div id="chat-main-header">
            <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#a855f7);display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;">🤖</div>
            <div style="flex:1;overflow:hidden;">
                <div id="chat-title" style="font-size:13px;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    {{ $activeSession ? $activeSession->title : 'AI Туслагч' }}
                </div>
                <div style="font-size:10px;color:var(--green,#10b981);">● Онлайн</div>
            </div>
        </div>

        <div id="ey-chat-messages">
            @if(!$activeSession || $sessionMessages->isEmpty())
            <div class="ey-chat-msg ey-chat-assistant">
                Сайн уу! Би таны ЭЕШ бэлтгэлийн AI туслагч. Математик, физик, хими болон бусад хичээлийн асуулт тавиарай. Монгол хэлээр товч тодорхой хариулах болно! 📚
            </div>
            @else
                @foreach($sessionMessages as $msg)
                <div class="ey-chat-msg {{ $msg->role==='user' ? 'ey-chat-user' : 'ey-chat-assistant' }}"
                     style="white-space:pre-wrap;">{{ $msg->content }}</div>
                @endforeach
            @endif
        </div>

        <div id="chat-footer">
            <form id="ey-chat-form">
                <input type="text" id="ey-chat-input" class="ey-input"
                       placeholder="Асуулт тавих..." style="flex:1;" autocomplete="off">
                <button type="submit" class="ey-btn ey-btn-primary">Илгээх ↗</button>
            </form>
            <div class="ey-quick-btns">
                @foreach(['Интегралыг тайлбарла','Ньютоны хуулиуд','Органик хими гэж юу вэ?','ЭЕШ-д хэрхэн бэлдэх вэ?'] as $q)
                <button data-q="{{ $q }}" class="ey-quick-btn ey-btn ey-btn-ghost ey-btn-sm"
                        style="font-size:11px;">{{ $q }}</button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── Баруун: Chat History sidebar ── --}}
    <div id="chat-sidebar">
        <div id="chat-sidebar-header">
            <span style="font-size:12px;font-weight:700;color:var(--brand);">💬 Чатын түүх</span>
            <button id="new-chat-btn" class="ey-btn ey-btn-primary ey-btn-sm"
                    style="font-size:11px;padding:4px 10px;">+ Шинэ</button>
        </div>

        <div id="chat-history-list">
            @if($sessions->isEmpty())
                <div class="chi-empty">
                    <div class="chi-empty-icon">💬</div>
                    Чат байхгүй байна.<br>Шинэ чат эхлүүлнэ үү.
                </div>
            @else
                @php
                    $today     = now()->toDateString();
                    $yesterday = now()->subDay()->toDateString();
                    $groups    = $sessions->groupBy(function($s) use ($today, $yesterday) {
                        $d = optional($s->last_message_at)->toDateString()
                           ?? $s->created_at->toDateString();
                        if ($d === $today)     return 'Өнөөдөр';
                        if ($d === $yesterday) return 'Өчигдөр';
                        return optional($s->last_message_at)->format('Y.m.d')
                            ?? $s->created_at->format('Y.m.d');
                    });
                @endphp
                @foreach($groups as $label => $group)
                    <div class="chi-group">{{ $label }}</div>
                    @foreach($group as $sess)
                    <div class="chat-history-item {{ $activeSession && $activeSession->id == $sess->id ? 'active' : '' }}"
                         data-id="{{ $sess->id }}">
                        <div class="chi-icon">💬</div>
                        <div class="chi-body">
                            <div class="chi-title">{{ $sess->title }}</div>
                            <div class="chi-date">
                                {{ $sess->messages_count }} мессеж
                                · {{ optional($sess->last_message_at)->diffForHumans() ?? '' }}
                            </div>
                        </div>
                        <button class="chi-del" data-id="{{ $sess->id }}" title="Устгах">✕</button>
                    </div>
                    @endforeach
                @endforeach
            @endif
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
(function(){
    var BASE = (function(){
        var p = window.location.pathname;
        var idx = p.indexOf('/ai/chat');
        return idx !== -1 ? window.location.origin + p.substring(0, idx) : window.location.origin;
    })();
    var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    var messagesEl = document.getElementById('ey-chat-messages');
    var inputEl    = document.getElementById('ey-chat-input');
    var formEl     = document.getElementById('ey-chat-form');
    var titleEl    = document.getElementById('chat-title');

    var currentSessionId = {{ $activeSession ? $activeSession->id : 'null' }};

    /* ── Helpers ── */
    function scrollBottom() { messagesEl.scrollTop = messagesEl.scrollHeight; }
    scrollBottom();

    function addMsg(role, text) {
        var div = document.createElement('div');
        div.className = 'ey-chat-msg ' + (role === 'user' ? 'ey-chat-user' : 'ey-chat-assistant');
        div.style.whiteSpace = 'pre-wrap';
        div.textContent = text;
        messagesEl.appendChild(div);
        scrollBottom();
    }

    function addTyping() {
        var div = document.createElement('div');
        div.className = 'ey-chat-msg ey-chat-assistant';
        div.id = 'ey-typing';
        div.innerHTML = '<span style="display:inline-flex;gap:4px;align-items:center;">'
            + '<span style="width:6px;height:6px;border-radius:50%;background:var(--text-muted);animation:blink 1s infinite 0s"></span>'
            + '<span style="width:6px;height:6px;border-radius:50%;background:var(--text-muted);animation:blink 1s infinite .2s"></span>'
            + '<span style="width:6px;height:6px;border-radius:50%;background:var(--text-muted);animation:blink 1s infinite .4s"></span>'
            + '</span>';
        messagesEl.appendChild(div);
        scrollBottom();
    }
    function removeTyping() { var t = document.getElementById('ey-typing'); if (t) t.remove(); }

    /* ── Send message ── */
    function sendMessage(message) {
        if (!message.trim()) return;
        inputEl.value = '';
        inputEl.disabled = true;
        formEl.querySelector('button[type="submit"]').disabled = true;
        addMsg('user', message);
        addTyping();

        fetch(BASE + '/ai/chat', {
            method: 'POST',
            headers: {
                'Content-Type':     'application/json',
                'X-CSRF-TOKEN':     CSRF,
                'Accept':           'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ message: message, session_id: currentSessionId }),
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            removeTyping();
            if (data.success && data.response) {
                addMsg('assistant', data.response);
                var isNew = !currentSessionId;
                currentSessionId = data.session_id;
                if (data.title) titleEl.textContent = data.title;
                updateSidebarItem(data.session_id, data.title || 'Шинэ чат', isNew);
                history.replaceState(null, '', BASE + '/ai/chat?session=' + data.session_id);
            } else {
                addMsg('assistant', '❌ Алдаа: ' + (data.message || 'Дахин оролдоно уу.'));
            }
        })
        .catch(function() {
            removeTyping();
            addMsg('assistant', '❌ Сүлжээний алдаа гарлаа. Дахин оролдоно уу.');
        })
        .finally(function() {
            inputEl.disabled = false;
            formEl.querySelector('button[type="submit"]').disabled = false;
            inputEl.focus();
        });
    }

    /* ── Sidebar: update or prepend item ── */
    function updateSidebarItem(sid, title, isNew) {
        var list     = document.getElementById('chat-history-list');
        var existing = list.querySelector('.chat-history-item[data-id="' + sid + '"]');

        list.querySelectorAll('.chat-history-item').forEach(function(el) { el.classList.remove('active'); });

        if (existing) {
            existing.classList.add('active');
            existing.querySelector('.chi-title').textContent = title;
            return;
        }

        /* Remove empty state */
        var empty = list.querySelector('.chi-empty');
        if (empty) empty.remove();

        /* Ensure "Өнөөдөр" group label exists at top */
        var firstGroup = list.querySelector('.chi-group');
        if (!firstGroup || firstGroup.textContent.trim() !== 'Өнөөдөр') {
            var g = document.createElement('div');
            g.className = 'chi-group';
            g.textContent = 'Өнөөдөр';
            list.insertBefore(g, list.firstChild);
        }

        /* Build new item */
        var item = document.createElement('div');
        item.className = 'chat-history-item active';
        item.dataset.id = sid;
        item.innerHTML = '<div class="chi-icon">💬</div>'
            + '<div class="chi-body">'
            + '<div class="chi-title">' + title + '</div>'
            + '<div class="chi-date">1 мессеж · одоо</div>'
            + '</div>'
            + '<button class="chi-del" data-id="' + sid + '" title="Устгах">✕</button>';

        var firstGroupEl = list.querySelector('.chi-group');
        if (firstGroupEl && firstGroupEl.nextSibling) {
            list.insertBefore(item, firstGroupEl.nextSibling);
        } else {
            list.prepend(item);
        }
        bindItem(item);
    }

    /* ── Load existing session ── */
    function loadSession(sid) {
        if (sid === currentSessionId) return;

        fetch(BASE + '/ai/chat/session/' + sid, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) return;

            document.querySelectorAll('.chat-history-item').forEach(function(el) {
                el.classList.toggle('active', parseInt(el.dataset.id) === sid);
            });

            messagesEl.innerHTML = '';
            if (data.messages && data.messages.length) {
                data.messages.forEach(function(m) { addMsg(m.role, m.content); });
            } else {
                addMsg('assistant', 'Энэ чатад мессеж байхгүй байна.');
            }
            currentSessionId = sid;
            titleEl.textContent = data.session.title;
            history.pushState(null, '', BASE + '/ai/chat?session=' + sid);
            scrollBottom();
        });
    }

    /* ── Bind item events ── */
    function bindItem(item) {
        item.addEventListener('click', function(e) {
            if (e.target.classList.contains('chi-del')) return;
            loadSession(parseInt(this.dataset.id));
        });

        var del = item.querySelector('.chi-del');
        if (del) del.addEventListener('click', function(e) {
            e.stopPropagation();
            var id = parseInt(this.dataset.id);
            if (!confirm('Энэ чатыг устгах уу?')) return;

            fetch(BASE + '/ai/chat/session/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) return;
                var el = document.querySelector('.chat-history-item[data-id="' + id + '"]');
                if (el) el.remove();

                if (currentSessionId === id) {
                    document.getElementById('new-chat-btn').click();
                }

                /* Remove empty group labels */
                document.querySelectorAll('.chi-group').forEach(function(g) {
                    var next = g.nextElementSibling;
                    if (!next || next.classList.contains('chi-group')) g.remove();
                });

                /* Show empty state if no sessions */
                if (!document.querySelector('.chat-history-item')) {
                    var em = document.createElement('div');
                    em.className = 'chi-empty';
                    em.innerHTML = '<div class="chi-empty-icon">💬</div>Чат байхгүй байна.<br>Шинэ чат эхлүүлнэ үү.';
                    document.getElementById('chat-history-list').appendChild(em);
                }
            });
        });
    }

    /* ── Init: bind all sidebar items ── */
    document.querySelectorAll('.chat-history-item').forEach(bindItem);

    /* ── New chat ── */
    document.getElementById('new-chat-btn').addEventListener('click', function() {
        currentSessionId = null;
        titleEl.textContent = 'AI Туслагч';
        messagesEl.innerHTML = '';
        addMsg('assistant', 'Сайн уу! Шинэ чат эхлүүлцгээе. Ямар асуулт байна? 📚');
        document.querySelectorAll('.chat-history-item').forEach(function(el) { el.classList.remove('active'); });
        history.pushState(null, '', BASE + '/ai/chat');
        inputEl.focus();
    });

    /* ── Form & quick buttons ── */
    formEl.addEventListener('submit', function(e) {
        e.preventDefault();
        sendMessage(inputEl.value.trim());
    });
    document.querySelectorAll('.ey-quick-btn').forEach(function(btn) {
        btn.addEventListener('click', function() { sendMessage(this.dataset.q); });
    });

    scrollBottom();
})();
</script>
@endpush
