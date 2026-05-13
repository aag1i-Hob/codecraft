@extends('layouts.teacher')
@section('title', 'Асуулт нэмэх')
@section('page-title', 'Шинэ асуулт нэмэх')
@section('page-subtitle', 'Асуултын биеийг бичиж хариулт тохируулна')

@section('content')
<div style="padding:24px;max-width:800px;margin:0 auto;">

    @if(auth()->user()->isPremium())
    <div style="background:rgba(99,102,241,.08);border:1px solid rgba(99,102,241,.2);border-radius:12px;padding:16px 20px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;">
        <div>
            <p style="margin:0;font-size:13px;font-weight:600;color:var(--text);">✨ AI-аар асуулт үүсгэх</p>
            <p style="margin:4px 0 0;font-size:12px;color:var(--text-3);">Сэдэв зааж AI-аар асуулт автоматаар үүсгүүлэх</p>
        </div>
        <button onclick="toggleAIPanel()" style="background:#6366f1;color:#fff;border:none;border-radius:9px;padding:8px 18px;font-size:13px;font-weight:700;cursor:pointer;">AI ашиглах</button>
    </div>

    <div id="ai-panel" style="display:none;background:var(--card);border:1px solid var(--border);border-radius:16px;padding:24px;margin-bottom:20px;">
        <h3 style="font-size:14px;font-weight:700;color:var(--text);margin:0 0 16px;">AI-аар асуулт үүсгэх</h3>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr 80px;gap:10px;margin-bottom:12px;">
            <input id="ai-subject" placeholder="Хичээл (Математик)" style="background:var(--bg);border:1px solid var(--border);border-radius:9px;padding:9px 12px;color:var(--text);font-size:13px;outline:none;">
            <input id="ai-topic" placeholder="Сэдэв (Интеграл)" style="background:var(--bg);border:1px solid var(--border);border-radius:9px;padding:9px 12px;color:var(--text);font-size:13px;outline:none;">
            <select id="ai-difficulty" style="background:var(--bg);border:1px solid var(--border);border-radius:9px;padding:9px 12px;color:var(--text);font-size:13px;">
                <option value="easy">Хялбар</option>
                <option value="medium" selected>Дунд</option>
                <option value="hard">Хэцүү</option>
            </select>
            <select id="ai-count" style="background:var(--bg);border:1px solid var(--border);border-radius:9px;padding:9px 12px;color:var(--text);font-size:13px;">
                @foreach(range(1,5) as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
            </select>
        </div>
        <button onclick="generateAI()" style="background:#10b981;color:#fff;border:none;border-radius:9px;padding:10px 22px;font-size:13px;font-weight:700;cursor:pointer;">✨ Үүсгэх</button>
        <div id="ai-result" style="margin-top:14px;font-size:12px;color:var(--text-3);"></div>
    </div>
    @endif

    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:28px;">
        <form method="POST" action="{{ route('teacher.questions.store') }}" id="question-form">
            @csrf

            <div style="margin-bottom:16px;">
                <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Асуултын бие *</label>
                <textarea name="body" id="q-body" rows="4" required style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:12px;color:var(--text);font-size:14px;outline:none;resize:vertical;box-sizing:border-box;">{{ old('body') }}</textarea>
                @error('body')<p style="color:#f87171;font-size:11px;margin:4px 0 0;">{{ $message }}</p>@enderror
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:16px;">
                <div>
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Хичээл *</label>
                    <select name="subject_id" id="subject-sel" required style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:10px 12px;color:var(--text);font-size:13px;" onchange="loadTopics()">
                        <option value="">— Сонгох —</option>
                        @foreach($subjects as $s)
                        <option value="{{ $s->id }}" data-topics="{{ $s->topics->toJson() }}" @selected(old('subject_id') == $s->id)>{{ $s->name_mn }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Сэдэв</label>
                    <select name="topic_id" id="topic-sel" style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:10px 12px;color:var(--text);font-size:13px;">
                        <option value="">— Сонгох —</option>
                    </select>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Хүндрэл *</label>
                    <select name="difficulty" required style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:10px 12px;color:var(--text);font-size:13px;">
                        <option value="easy" @selected(old('difficulty')=='easy')>🟢 Хялбар</option>
                        <option value="medium" @selected(old('difficulty','medium')=='medium')>🟡 Дунд</option>
                        <option value="hard" @selected(old('difficulty')=='hard')>🔴 Хэцүү</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:20px;">
                <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Тайлбар (заавал биш)</label>
                <textarea name="explanation" id="q-explanation" rows="2" style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:12px;color:var(--text);font-size:13px;outline:none;resize:vertical;box-sizing:border-box;">{{ old('explanation') }}</textarea>
            </div>

            {{-- Answers --}}
            <div style="margin-bottom:20px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;">Хариултууд * (зөв хариултыг чагтална)</label>
                    <button type="button" onclick="addAnswer()" style="font-size:12px;color:#6366f1;background:none;border:none;cursor:pointer;font-weight:700;">+ Нэмэх</button>
                </div>
                <div id="answers-wrap">
                    @php $answers = old('answers', [['label'=>'A','body'=>'','is_correct'=>true],['label'=>'B','body'=>'','is_correct'=>false],['label'=>'C','body'=>'','is_correct'=>false],['label'=>'D','body'=>'','is_correct'=>false],['label'=>'E','body'=>'','is_correct'=>false]]); @endphp
                    @foreach($answers as $i => $ans)
                    <div class="answer-row" style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                        <input type="text" name="answers[{{ $i }}][label]" value="{{ $ans['label'] }}" maxlength="3"
                               style="width:44px;text-align:center;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px;color:var(--text);font-size:13px;font-weight:700;outline:none;">
                        <input type="text" name="answers[{{ $i }}][body]" value="{{ $ans['body'] }}" placeholder="Хариулт..." required
                               style="flex:1;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px 12px;color:var(--text);font-size:13px;outline:none;">
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;white-space:nowrap;font-size:12px;color:var(--text-3);margin:0;">
                            <input type="checkbox" name="answers[{{ $i }}][is_correct]" value="1" {{ !empty($ans['is_correct']) ? 'checked' : '' }}> Зөв
                        </label>
                        <button type="button" onclick="this.closest('.answer-row').remove()" style="color:#f87171;background:none;border:none;cursor:pointer;font-size:16px;line-height:1;">×</button>
                    </div>
                    @endforeach
                </div>
                @error('answers')<p style="color:#f87171;font-size:11px;margin:4px 0 0;">{{ $message }}</p>@enderror
            </div>

            {{-- ═══ STATUS ═══ --}}
            <div style="margin:18px 0;padding:14px;background:var(--surface);border-radius:10px;">
                <label style="font-size:12px;color:var(--text-3);font-weight:700;text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:10px;">Хадгалах статус</label>
                <div style="display:flex;gap:8px;">
                    @php $curStatus = old('status', $question->status ?? 'published'); @endphp
                    <label style="cursor:pointer;flex:1;">
                        <input type="radio" name="status" value="published" @checked($curStatus === 'published') style="display:none;" class="status-radio">
                        <div class="status-pill" data-status="published"
                             style="padding:10px;text-align:center;border-radius:8px;font-size:13px;font-weight:600;
                                    border:2px solid {{ $curStatus === 'published' ? '#10b981' : 'var(--border)' }};
                                    background:{{ $curStatus === 'published' ? 'rgba(16,185,129,.08)' : 'transparent' }};
                                    color:{{ $curStatus === 'published' ? '#10b981' : 'var(--text-3)' }};">
                            ✓ Нийтлэх
                        </div>
                    </label>
                    <label style="cursor:pointer;flex:1;">
                        <input type="radio" name="status" value="draft" @checked($curStatus === 'draft') style="display:none;" class="status-radio">
                        <div class="status-pill" data-status="draft"
                             style="padding:10px;text-align:center;border-radius:8px;font-size:13px;font-weight:600;
                                    border:2px solid {{ $curStatus === 'draft' ? '#94a3b8' : 'var(--border)' }};
                                    background:{{ $curStatus === 'draft' ? 'rgba(148,163,184,.08)' : 'transparent' }};
                                    color:{{ $curStatus === 'draft' ? '#94a3b8' : 'var(--text-3)' }};">
                            ✏️ Ноорог хадгалах
                        </div>
                    </label>
                </div>
                <div style="font-size:11px;color:var(--text-3);margin-top:8px;">
                    Ноорог болж хадгалсан асуултыг дараа засаж нийтэлж болно. Зөвхөн нийтэлсэн асуултыг шалгалтанд оруулна.
                </div>
            </div>

            <div style="display:flex;gap:12px;">
                <button type="submit" style="background:#10b981;color:#fff;border:none;border-radius:10px;padding:11px 28px;font-size:14px;font-weight:700;cursor:pointer;">💾 Хадгалах</button>
                <a href="{{ route('teacher.questions.index') }}" style="color:var(--text-3);font-size:14px;text-decoration:none;padding:11px 0;">Цуцлах</a>
            </div>
        </form>
    </div>
</div>

<script>
// Status pill toggle visual
document.querySelectorAll('.status-radio').forEach(r => {
    r.addEventListener('change', () => {
        document.querySelectorAll('.status-pill').forEach(pill => {
            const status = pill.dataset.status;
            const isSelected = pill.previousElementSibling?.checked || pill.parentElement.querySelector('.status-radio')?.checked;
            const color = status === 'published' ? '#10b981' : '#94a3b8';
            const bg = status === 'published' ? 'rgba(16,185,129,.08)' : 'rgba(148,163,184,.08)';
            if (isSelected) {
                pill.style.border = `2px solid ${color}`;
                pill.style.background = bg;
                pill.style.color = color;
            } else {
                pill.style.border = '2px solid var(--border)';
                pill.style.background = 'transparent';
                pill.style.color = 'var(--text-3)';
            }
        });
    });
});
let answerCount = {{ count($answers ?? []) }};
const labels = ['A','B','C','D','E','F'];

function addAnswer(){
    const wrap = document.getElementById('answers-wrap');
    const i = answerCount++;
    const lbl = labels[i] || String.fromCharCode(65+i);
    wrap.insertAdjacentHTML('beforeend', `
        <div class="answer-row" style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
            <input type="text" name="answers[${i}][label]" value="${lbl}" maxlength="3"
                   style="width:44px;text-align:center;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px;color:var(--text);font-size:13px;font-weight:700;outline:none;">
            <input type="text" name="answers[${i}][body]" placeholder="Хариулт..." required
                   style="flex:1;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px 12px;color:var(--text);font-size:13px;outline:none;">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;white-space:nowrap;font-size:12px;color:var(--text-3);margin:0;">
                <input type="checkbox" name="answers[${i}][is_correct]" value="1"> Зөв
            </label>
            <button type="button" onclick="this.closest('.answer-row').remove()" style="color:#f87171;background:none;border:none;cursor:pointer;font-size:16px;">×</button>
        </div>`);
}

function loadTopics(){
    const sel = document.getElementById('subject-sel');
    const opt = sel.options[sel.selectedIndex];
    const topics = JSON.parse(opt.dataset.topics || '[]');
    const tSel = document.getElementById('topic-sel');
    tSel.innerHTML = '<option value="">— Сонгох —</option>';
    topics.forEach(t => { tSel.insertAdjacentHTML('beforeend', `<option value="${t.id}">${t.name_mn}</option>`); });
}

function toggleAIPanel(){
    const p = document.getElementById('ai-panel');
    p.style.display = p.style.display === 'none' ? 'block' : 'none';
}

async function generateAI(){
    const btn = event.target;
    btn.textContent = 'Үүсгэж байна...'; btn.disabled = true;
    document.getElementById('ai-result').textContent = '';
    const res = await fetch('{{ route("teacher.ai.generate-questions") }}', {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({
            subject: document.getElementById('ai-subject').value,
            topic: document.getElementById('ai-topic').value,
            difficulty: document.getElementById('ai-difficulty').value,
            count: document.getElementById('ai-count').value,
        })
    });
    const data = await res.json();
    btn.textContent = '✨ Үүсгэх'; btn.disabled = false;
    if(!data.success){ document.getElementById('ai-result').textContent = data.message; return; }
    if(data.questions && data.questions.length > 0){
        const q = data.questions[0];
        document.getElementById('q-body').value = q.body || q.question || '';
        document.getElementById('q-explanation').value = q.explanation || '';
        const wrap = document.getElementById('answers-wrap');
        wrap.innerHTML = '';
        answerCount = 0;
        (q.answers || []).forEach((a,i) => {
            const lbl = a.label || labels[i] || String.fromCharCode(65+i);
            wrap.insertAdjacentHTML('beforeend', `
                <div class="answer-row" style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                    <input type="text" name="answers[${i}][label]" value="${lbl}" maxlength="3" style="width:44px;text-align:center;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px;color:var(--text);font-size:13px;font-weight:700;outline:none;">
                    <input type="text" name="answers[${i}][body]" value="${a.body||''}" style="flex:1;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px 12px;color:var(--text);font-size:13px;outline:none;">
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;white-space:nowrap;font-size:12px;color:var(--text-3);margin:0;">
                        <input type="checkbox" name="answers[${i}][is_correct]" value="1" ${a.is_correct?'checked':''}> Зөв
                    </label>
                    <button type="button" onclick="this.closest('.answer-row').remove()" style="color:#f87171;background:none;border:none;cursor:pointer;font-size:16px;">×</button>
                </div>`);
            answerCount++;
        });
        document.getElementById('ai-result').textContent = '✅ Асуулт бөглөгдлөө. Засварлаад хадгална уу.';
        if(data.questions.length > 1) document.getElementById('ai-result').textContent += ` (+${data.questions.length-1} нэмэлт асуулт буй — тус тусад нь нэмнэ үү.)`;
    }
}
</script>
@endsection
