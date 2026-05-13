@extends('layouts.teacher')
@section('title', 'Миний асуултууд')
@section('page-title', '❓ Асуултын сан')
@section('page-subtitle', 'Миний нэмсэн асуултууд — нийт ' . $counts['all'])

@section('content')
<div class="ey-stack-lg">

    {{-- ═══ STATUS TABS ═══ --}}
    <div class="card" style="padding:8px;display:flex;gap:4px;">
        @php
            $statuses = [
                ['',          'Бүгд',         $counts['all']],
                ['published', '✓ Нийтэлсэн',  $counts['published']],
                ['draft',     '✏️ Ноорог',     $counts['draft']],
                ['archived',  '⊘ Архив',      $counts['archived']],
            ];
        @endphp
        @foreach($statuses as [$val, $label, $cnt])
            @php $isActive = (request('status') ?? '') === $val; @endphp
            <a href="{{ route('teacher.questions.index', array_merge(request()->except(['status','page']), $val ? ['status' => $val] : [])) }}"
               style="flex:1;padding:10px;text-align:center;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;
                      {{ $isActive ? 'background:rgba(16,185,129,.12);color:#10b981;' : 'color:var(--text-3);' }}">
                {{ $label }}
                <span style="font-size:11px;padding:1px 7px;border-radius:99px;margin-left:4px;background:rgba(255,255,255,.06);">{{ $cnt }}</span>
            </a>
        @endforeach
    </div>

    {{-- ═══ TOOLBAR ═══ --}}
    <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;flex:1;max-width:680px;">
            @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Асуулт хайх..." class="ey-input" style="flex:1;min-width:180px;">
            <select name="subject_id" onchange="this.form.submit()" class="ey-select" style="max-width:180px;">
                <option value="">Бүх хичээл</option>
                @foreach($subjects as $s)
                    <option value="{{ $s->id }}" @selected(request('subject_id')==$s->id)>{{ $s->name_mn }}</option>
                @endforeach
            </select>
            <select name="difficulty" onchange="this.form.submit()" class="ey-select" style="max-width:150px;">
                <option value="">Бүх түвшин</option>
                <option value="easy"   @selected(request('difficulty')==='easy')>🟢 Хялбар</option>
                <option value="medium" @selected(request('difficulty')==='medium')>🟡 Дунд</option>
                <option value="hard"   @selected(request('difficulty')==='hard')>🔴 Хэцүү</option>
            </select>
            <button type="submit" class="ey-btn ey-btn-primary ey-btn-sm">🔍 Хайх</button>
        </form>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('teacher.questions.import') }}" class="ey-btn ey-btn-ghost ey-btn-sm">📥 CSV импорт</a>
            <a href="{{ route('teacher.questions.create') }}" class="ey-btn ey-btn-primary ey-btn-sm">+ Шинээр нэмэх</a>
        </div>
    </div>

    {{-- ═══ TABLE ═══ --}}
    <div class="card" style="overflow:hidden;">
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border);background:var(--surface);">
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Асуулт</th>
                        <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Хичээл</th>
                        <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Хүндрэл</th>
                        <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Статус</th>
                        <th style="padding:10px 14px;text-align:right;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;width:200px;">Үйлдэл</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($questions as $q)
                        <tr style="border-bottom:1px solid var(--border-light);">
                            <td style="padding:12px 14px;max-width:400px;">
                                <div style="color:var(--text);font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $q->body }}</div>
                                @if($q->topic)
                                    <div style="font-size:11px;color:var(--text-3);margin-top:2px;">📂 {{ $q->topic->name_mn }}</div>
                                @endif
                            </td>
                            <td style="padding:12px 14px;color:var(--text-3);">{{ $q->subject->name_mn ?? '—' }}</td>
                            <td style="padding:12px 14px;text-align:center;">
                                @php
                                    $dc = match($q->difficulty) {
                                        'easy'   => ['#10b981', '🟢 Хялбар'],
                                        'medium' => ['#f59e0b', '🟡 Дунд'],
                                        'hard'   => ['#ef4444', '🔴 Хэцүү'],
                                        default  => ['#94a3b8', '—'],
                                    };
                                @endphp
                                <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;background:{{ $dc[0] }}15;color:{{ $dc[0] }};">{{ $dc[1] }}</span>
                            </td>
                            <td style="padding:12px 14px;text-align:center;">
                                @php
                                    $sc = match($q->status ?? 'published') {
                                        'draft'    => ['#94a3b8', '✏️ Ноорог'],
                                        'archived' => ['#475569', '⊘ Архив'],
                                        default    => ['#10b981', '✓ Нийтэлсэн'],
                                    };
                                @endphp
                                <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;background:{{ $sc[0] }}15;color:{{ $sc[0] }};">{{ $sc[1] }}</span>
                            </td>
                            <td style="padding:12px 14px;text-align:right;">
                                <div style="display:flex;gap:4px;justify-content:flex-end;flex-wrap:wrap;">
                                    @if(($q->status ?? 'published') === 'draft')
                                        <form method="POST" action="{{ route('teacher.questions.publish', $q) }}" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="ey-btn ey-btn-sm" style="background:rgba(16,185,129,.08);color:#10b981;font-size:11px;" title="Нийтлэх">✓</button>
                                        </form>
                                    @elseif(($q->status ?? 'published') === 'published')
                                        <form method="POST" action="{{ route('teacher.questions.archive', $q) }}" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:11px;" title="Архивлах">⊘</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('teacher.questions.edit', $q) }}" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:11px;">✏️</a>
                                    <form method="POST" action="{{ route('teacher.questions.destroy', $q) }}" style="margin:0;"
                                          onsubmit="return confirm('Энэ асуултыг устгах уу?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:11px;color:#ef4444;">🗑</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="padding:48px;text-align:center;color:var(--text-3);">
                            <div style="font-size:36px;margin-bottom:8px;">❓</div>
                            <div style="font-size:13px;">Асуулт байхгүй байна</div>
                            <a href="{{ route('teacher.questions.create') }}" class="ey-btn ey-btn-primary ey-btn-sm" style="margin-top:14px;">+ Шинээр нэмэх</a>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($questions->hasPages())
            <div style="padding:14px 16px;border-top:1px solid var(--border-light);display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:12px;color:var(--text-3);">Нийт {{ $questions->total() }} асуулт</span>
                {{ $questions->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
