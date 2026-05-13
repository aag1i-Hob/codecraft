@extends('layouts.admin')
@section('title', 'Асуулт Review')
@section('page-title', '🔍 Асуулт баталгаажуулалт')
@section('page-subtitle', 'Багш болон AI-ийн үүсгэсэн асуултуудыг шалгаж батлах')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

    {{-- Stats bar --}}
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:12px;">
        @foreach([
            ['⏳','Хүлээгдэж буй',$stats['pending'],'#f59e0b','rgba(245,158,11,.1)'],
            ['🤖','AI асуулт',$stats['ai_pending'],'#8b5cf6','rgba(139,92,246,.1)'],
            ['👨‍🏫','Багшийн асуулт',$stats['teacher_pending'],'#6366f1','rgba(99,102,241,.1)'],
            ['✅','Батлагдсан',$stats['approved'],'#10b981','rgba(16,185,129,.1)'],
            ['❌','Татгалзагдсан',$stats['rejected'],'#ef4444','rgba(239,68,68,.1)'],
        ] as [$icon,$label,$val,$color,$bg])
        <div class="ey-card" style="padding:16px;text-align:center;border-left:3px solid {{ $color }};">
            <div style="font-size:20px;">{{ $icon }}</div>
            <div style="font-size:22px;font-weight:900;color:{{ $color }};margin-top:6px;">{{ $val }}</div>
            <div style="font-size:11px;color:var(--text-3);margin-top:2px;">{{ $label }}</div>
        </div>
        @endforeach
    </div>

    {{-- Filters + bulk --}}
    <form id="bulk-form" method="POST" action="{{ route('admin.questions.review.bulk') }}">
        @csrf
        <input type="hidden" name="action" id="bulk-action">

        <div class="ey-card">
            {{-- Filter bar --}}
            <div style="padding:12px 16px;border-bottom:1px solid var(--border);display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;">
                <form method="GET" style="display:flex;gap:8px;align-items:center;" id="filter-f">
                    <select name="subject_id" onchange="this.form.submit()" class="ey-select" style="max-width:160px;">
                        <option value="">Бүх хичээл</option>
                        @foreach($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id')==$s->id)>{{ $s->name_mn }}</option>@endforeach
                    </select>
                    <select name="source" onchange="this.form.submit()" class="ey-select" style="max-width:150px;">
                        <option value="">Бүх эх</option>
                        <option value="practice" @selected(request('source')==='practice')>Дасгал</option>
                        <option value="eyesh_archive" @selected(request('source')==='eyesh_archive')>ЭЕШ архив</option>
                    </select>
                </form>
                <div style="display:flex;gap:8px;" id="bulk-bar" style="display:none;">
                    <span id="bulk-count" style="font-size:12px;font-weight:700;color:#6366f1;align-self:center;"></span>
                    <button type="button" onclick="doBulk('approve')" class="ey-btn ey-btn-sm" style="background:rgba(16,185,129,.1);color:#10b981;">✓ Бүгдийг батлах</button>
                    <button type="button" onclick="doBulk('reject')" class="ey-btn ey-btn-sm" style="background:rgba(239,68,68,.08);color:#ef4444;">✕ Бүгдийг татгалзах</button>
                    <input type="checkbox" id="check-all" style="cursor:pointer;width:16px;height:16px;">
                </div>
            </div>

            {{-- Question list --}}
            @forelse($pending as $q)
            <div class="review-card" style="border-bottom:1px solid var(--border);padding:20px 20px;{{ $loop->last ? 'border-bottom:none;' : '' }}">
                <div style="display:flex;align-items:flex-start;gap:14px;">
                    <input type="checkbox" name="ids[]" value="{{ $q->id }}" class="row-check"
                           style="margin-top:4px;cursor:pointer;width:16px;height:16px;flex-shrink:0;">

                    <div style="flex:1;">
                        {{-- Meta badges --}}
                        <div style="display:flex;gap:6px;margin-bottom:8px;flex-wrap:wrap;">
                            <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:99px;background:{{ $q->subject->color ?? '#6366f1' }}22;color:{{ $q->subject->color ?? '#6366f1' }};">
                                {{ $q->subject->name_mn }}
                            </span>
                            @if($q->topic)
                            <span style="font-size:10px;padding:2px 8px;border-radius:99px;background:var(--surface-2);color:var(--text-3);">{{ $q->topic->name_mn }}</span>
                            @endif
                            <span style="font-size:10px;padding:2px 8px;border-radius:99px;{{ match($q->difficulty){'easy'=>'background:rgba(16,185,129,.1);color:#10b981;','hard'=>'background:rgba(239,68,68,.1);color:#ef4444;',default=>'background:rgba(245,158,11,.1);color:#f59e0b;'} }}">
                                {{ match($q->difficulty){'easy'=>'Хялбар','hard'=>'Хэцүү',default=>'Дунд'} }}
                            </span>
                            @if($q->is_ai_generated)
                            <span style="font-size:10px;padding:2px 8px;border-radius:99px;background:rgba(139,92,246,.1);color:#8b5cf6;">🤖 AI</span>
                            @else
                            <span style="font-size:10px;padding:2px 8px;border-radius:99px;background:rgba(16,185,129,.08);color:#10b981;">👨‍🏫 Багш</span>
                            @endif
                            @if($q->createdBy)
                            <span style="font-size:10px;color:var(--text-3);">{{ $q->createdBy->name }}</span>
                            @endif
                            <span style="font-size:10px;color:var(--text-3);margin-left:auto;">{{ $q->created_at->diffForHumans() }}</span>
                        </div>

                        {{-- Question body --}}
                        <div style="font-size:13.5px;font-weight:600;color:var(--text);line-height:1.7;margin-bottom:10px;">
                            {{ $q->body }}
                        </div>

                        @if($q->image_path)
                        <img src="{{ asset('storage/'.$q->image_path) }}" style="max-height:160px;border-radius:8px;margin-bottom:10px;" alt="">
                        @endif

                        {{-- Answers --}}
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:10px;">
                            @foreach($q->answers as $a)
                            <div style="padding:7px 12px;border-radius:8px;font-size:12px;{{ $a->is_correct ? 'background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.25);color:#10b981;font-weight:700;' : 'background:var(--surface);border:1px solid var(--border);color:var(--text-3);' }}">
                                <span style="font-weight:800;margin-right:6px;">{{ $a->label }}.</span>{{ $a->body }}
                                @if($a->is_correct) <span style="margin-left:4px;">✓</span> @endif
                            </div>
                            @endforeach
                        </div>

                        @if($q->explanation)
                        <div style="padding:8px 12px;background:rgba(99,102,241,.05);border-left:3px solid #6366f1;border-radius:4px;font-size:12px;color:var(--text-3);">
                            💡 {{ $q->explanation }}
                        </div>
                        @endif
                    </div>

                    {{-- Actions --}}
                    <div style="display:flex;flex-direction:column;gap:8px;min-width:120px;">
                        <form method="POST" action="{{ route('admin.questions.review.approve', $q) }}">
                            @csrf
                            <button type="submit" class="ey-btn ey-btn-sm ey-btn-full"
                                    style="background:rgba(16,185,129,.1);color:#10b981;border:1px solid rgba(16,185,129,.2);">
                                ✓ Батлах
                            </button>
                        </form>
                        <button onclick="showRejectModal({{ $q->id }})" class="ey-btn ey-btn-sm"
                                style="background:rgba(239,68,68,.08);color:#ef4444;border:1px solid rgba(239,68,68,.15);">
                            ✕ Татгалзах
                        </button>
                        <a href="{{ route('admin.questions.edit', $q) }}" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:11px;text-align:center;">✏️ Засах</a>
                    </div>
                </div>
            </div>
            @empty
            <div style="padding:64px;text-align:center;color:var(--text-3);">
                <div style="font-size:48px;margin-bottom:12px;">✅</div>
                <div style="font-size:16px;font-weight:700;">Шалгах асуулт байхгүй байна</div>
                <div style="font-size:13px;margin-top:6px;">Бүх асуулт баталгаажигдсан байна</div>
            </div>
            @endforelse

            @if($pending->hasPages())
            <div style="padding:14px 20px;border-top:1px solid var(--border);">
                {{ $pending->withQueryString()->links() }}
            </div>
            @endif
        </div>
    </form>
</div>

{{-- Reject modal --}}
<div id="reject-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;align-items:center;justify-content:center;padding:24px;"
     onclick="if(event.target===this)this.style.display='none'">
    <div style="background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:28px;max-width:440px;width:100%;">
        <div style="font-size:15px;font-weight:800;color:var(--text);margin-bottom:16px;">❌ Татгалзах шалтгаан</div>
        <form id="reject-form" method="POST">
            @csrf
            <textarea name="notes" placeholder="Яагаад татгалзах шалтгааныг тайлбарлана уу..." required
                      style="width:100%;min-height:100px;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:12px;color:var(--text);font-size:13px;resize:vertical;box-sizing:border-box;outline:none;font-family:inherit;"></textarea>
            <div style="display:flex;gap:10px;margin-top:14px;">
                <button type="submit" class="ey-btn ey-btn-sm" style="background:rgba(239,68,68,.1);color:#ef4444;flex:1;">✕ Татгалзах</button>
                <button type="button" onclick="document.getElementById('reject-modal').style.display='none'" class="ey-btn ey-btn-ghost ey-btn-sm">Болих</button>
            </div>
        </form>
    </div>
</div>

<script>
function showRejectModal(id) {
    var base = '{{ url("/admin/review") }}/'+id+'/reject';
    document.getElementById('reject-form').action = base;
    document.getElementById('reject-modal').style.display = 'flex';
}

// Bulk selection
var checkAll = document.getElementById('check-all');
var bulkBar  = document.getElementById('bulk-bar');
var countEl  = document.getElementById('bulk-count');

function updateBulk(){
    var n = document.querySelectorAll('.row-check:checked').length;
    bulkBar.style.display = n > 0 ? 'flex' : 'none';
    countEl.textContent = n + ' сонгогдсон';
}
checkAll.addEventListener('change', function(){
    document.querySelectorAll('.row-check').forEach(c => c.checked = this.checked);
    updateBulk();
});
document.querySelectorAll('.row-check').forEach(c => c.addEventListener('change', updateBulk));

window.doBulk = function(action){
    var n = document.querySelectorAll('.row-check:checked').length;
    if(!n) return;
    if(!confirm(n+' асуулт '+(action==='approve'?'батлах':'татгалзах')+'?')) return;
    document.getElementById('bulk-action').value = action;
    document.getElementById('bulk-form').submit();
};
</script>
@endsection
