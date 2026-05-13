@extends('layouts.teacher')
@section('title', 'Асуулт засах')
@section('page-title', 'Асуулт засах')
@section('page-subtitle', Str::limit($question->body, 60))

@section('content')
<div style="padding:24px;max-width:800px;margin:0 auto;">
    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:28px;">
        <form method="POST" action="{{ route('teacher.questions.update', $question) }}">
            @csrf @method('PATCH')

            <div style="margin-bottom:16px;">
                <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Асуултын бие *</label>
                <textarea name="body" rows="4" required style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:12px;color:var(--text);font-size:14px;outline:none;resize:vertical;box-sizing:border-box;">{{ old('body', $question->body) }}</textarea>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:16px;">
                <div>
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Хичээл *</label>
                    <select name="subject_id" required style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:10px 12px;color:var(--text);font-size:13px;" onchange="loadTopics()">
                        <option value="">— Сонгох —</option>
                        @foreach($subjects as $s)
                        <option value="{{ $s->id }}" data-topics="{{ $s->topics->toJson() }}" @selected(old('subject_id', $question->subject_id) == $s->id)>{{ $s->name_mn }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Сэдэв</label>
                    <select name="topic_id" id="topic-sel" style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:10px 12px;color:var(--text);font-size:13px;">
                        <option value="">— Сонгох —</option>
                        @foreach($subjects->firstWhere('id', $question->subject_id)?->topics ?? [] as $t)
                        <option value="{{ $t->id }}" @selected($question->topic_id == $t->id)>{{ $t->name_mn }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Хүндрэл *</label>
                    <select name="difficulty" required style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:10px 12px;color:var(--text);font-size:13px;">
                        <option value="easy" @selected(old('difficulty',$question->difficulty)=='easy')>🟢 Хялбар</option>
                        <option value="medium" @selected(old('difficulty',$question->difficulty)=='medium')>🟡 Дунд</option>
                        <option value="hard" @selected(old('difficulty',$question->difficulty)=='hard')>🔴 Хэцүү</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:20px;">
                <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:6px;">Тайлбар</label>
                <textarea name="explanation" rows="2" style="width:100%;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:12px;color:var(--text);font-size:13px;outline:none;resize:vertical;box-sizing:border-box;">{{ old('explanation', $question->explanation) }}</textarea>
            </div>

            <div style="margin-bottom:20px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <label style="font-size:12px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.04em;">Хариултууд *</label>
                    <button type="button" onclick="addAnswer()" style="font-size:12px;color:#6366f1;background:none;border:none;cursor:pointer;font-weight:700;">+ Нэмэх</button>
                </div>
                <div id="answers-wrap">
                    @foreach($question->answers as $i => $ans)
                    <div class="answer-row" style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                        <input type="text" name="answers[{{ $i }}][label]" value="{{ $ans->label }}" maxlength="3"
                               style="width:44px;text-align:center;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px;color:var(--text);font-size:13px;font-weight:700;outline:none;">
                        <input type="text" name="answers[{{ $i }}][body]" value="{{ $ans->body }}" required
                               style="flex:1;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px 12px;color:var(--text);font-size:13px;outline:none;">
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;white-space:nowrap;font-size:12px;color:var(--text-3);margin:0;">
                            <input type="checkbox" name="answers[{{ $i }}][is_correct]" value="1" {{ $ans->is_correct ? 'checked' : '' }}> Зөв
                        </label>
                        <button type="button" onclick="this.closest('.answer-row').remove()" style="color:#f87171;background:none;border:none;cursor:pointer;font-size:16px;">×</button>
                    </div>
                    @endforeach
                </div>
            </div>

            <div style="display:flex;gap:12px;">
                <button type="submit" style="background:#6366f1;color:#fff;border:none;border-radius:10px;padding:11px 28px;font-size:14px;font-weight:700;cursor:pointer;">Хадгалах</button>
                <a href="{{ route('teacher.questions') }}" style="color:var(--text-3);font-size:14px;text-decoration:none;padding:11px 0;">Цуцлах</a>
            </div>
        </form>
    </div>
</div>
<script>
let answerCount = {{ $question->answers->count() }};
const labels = ['A','B','C','D','E','F'];
function addAnswer(){
    const wrap = document.getElementById('answers-wrap');
    const i = answerCount++;
    wrap.insertAdjacentHTML('beforeend', `
        <div class="answer-row" style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
            <input type="text" name="answers[${i}][label]" value="${labels[i]||''}" maxlength="3" style="width:44px;text-align:center;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px;color:var(--text);font-size:13px;font-weight:700;outline:none;">
            <input type="text" name="answers[${i}][body]" placeholder="Хариулт..." required style="flex:1;background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:8px 12px;color:var(--text);font-size:13px;outline:none;">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;white-space:nowrap;font-size:12px;color:var(--text-3);margin:0;">
                <input type="checkbox" name="answers[${i}][is_correct]" value="1"> Зөв
            </label>
            <button type="button" onclick="this.closest('.answer-row').remove()" style="color:#f87171;background:none;border:none;cursor:pointer;font-size:16px;">×</button>
        </div>`);
}
function loadTopics(){
    const sel = document.querySelector('select[name=subject_id]');
    const opt = sel.options[sel.selectedIndex];
    const topics = JSON.parse(opt.dataset.topics || '[]');
    const tSel = document.getElementById('topic-sel');
    tSel.innerHTML = '<option value="">— Сонгох —</option>';
    topics.forEach(t => { tSel.insertAdjacentHTML('beforeend', `<option value="${t.id}">${t.name_mn}</option>`); });
}
</script>
@endsection
