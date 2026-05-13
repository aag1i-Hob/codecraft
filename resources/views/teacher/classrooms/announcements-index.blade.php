@extends('layouts.teacher')
@section('title','Зарлал')
@section('page-title','📢 Багшийн зарлал')
@section('page-subtitle','Ангийн сурагчдад мэдэгдэл, зарлал нийтлэх')

@section('content')
<div class="ey-stack-lg">

    {{-- ═══ ШИНЭ ЗАРЛАЛ ═══ --}}
    <div class="card" style="padding:24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">✏️ Шинэ зарлал нийтлэх</div>

        <form method="POST" action="{{ route('teacher.announcements.store') }}">
            @csrf
            <div class="ey-stack">
                <div style="display:grid;grid-template-columns:1fr 200px;gap:12px;">
                    <div>
                        <label class="ey-label">Гарчиг *</label>
                        <input type="text" name="title" required maxlength="200" class="ey-input ey-input-full" placeholder="Жишээ: Маргааш шалгалт байна">
                    </div>
                    <div>
                        <label class="ey-label">Чухал зэрэг *</label>
                        <select name="priority" required class="ey-select ey-input-full">
                            <option value="normal">📌 Энгийн</option>
                            <option value="high">❗ Чухал</option>
                            <option value="urgent">🚨 Яаралтай</option>
                            <option value="low">💬 Мэдээлэл</option>
                        </select>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 240px;gap:12px;">
                    <div>
                        <label class="ey-label">Анги (хоосон үлдээвэл бүх анги)</label>
                        <select name="classroom_id" class="ey-select ey-input-full">
                            <option value="">— Бүх ангид —</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ey-label">Хугацаа дуусах</label>
                        <input type="datetime-local" name="expires_at" class="ey-input ey-input-full">
                        <div style="font-size:11px;color:var(--text-3);margin-top:4px;">Optional</div>
                    </div>
                </div>

                <div>
                    <label class="ey-label">Текст *</label>
                    <textarea name="body" rows="5" required maxlength="5000" class="ey-input ey-input-full"
                              placeholder="Зарлалын дэлгэрэнгүй..."></textarea>
                </div>
            </div>

            <div style="margin-top:18px;display:flex;gap:10px;">
                <button type="submit" class="ey-btn ey-btn-primary" onclick="return confirm('Зарлал илгээх үү? Сонгосон сурагчдад имэйлээр явна.')">📨 Нийтлэх</button>
                <button type="reset"  class="ey-btn ey-btn-ghost">Цэвэрлэх</button>
            </div>
        </form>
    </div>

    {{-- ═══ ӨМНӨХ ЗАРЛАЛУУД ═══ --}}
    <div class="card" style="overflow:hidden;">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:14px;font-weight:800;color:var(--text);">
            📜 Нийтлэсэн зарлалууд
        </div>

        @forelse($announcements as $a)
            <div style="padding:16px 20px;border-bottom:1px solid var(--border-light);">
                <div style="display:flex;align-items:start;gap:14px;flex-wrap:wrap;">
                    <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;
                                 background:{{ $a->priority_color }}20;color:{{ $a->priority_color }};">
                        {{ $a->priority_label }}
                    </span>
                    <div style="flex:1;min-width:200px;">
                        <div style="font-size:14px;font-weight:700;color:var(--text);margin-bottom:4px;">{{ $a->title }}</div>
                        <div style="font-size:12px;color:var(--text-2);line-height:1.6;margin-bottom:6px;">{{ $a->body }}</div>
                        <div style="font-size:11px;color:var(--text-3);">
                            {{ $a->classroom?->name ?? 'Бүх анги' }} ·
                            {{ $a->created_at->diffForHumans() }}
                            @if($a->email_sent) · 📧 имэйлээр явсан @endif
                            @if($a->readers_count > 0) · 👁 {{ $a->readers_count }} уншсан @endif
                            @if($a->isExpired()) · <span style="color:#94a3b8;">⊘ хугацаа дууссан</span> @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('teacher.announcements.destroy', $a) }}" style="margin:0;"
                          onsubmit="return confirm('Зарлал устгах уу?')">
                        @csrf @method('DELETE')
                        <button type="submit" style="background:none;border:none;color:var(--text-3);cursor:pointer;font-size:11px;">🗑</button>
                    </form>
                </div>
            </div>
        @empty
            <div style="padding:40px;text-align:center;color:var(--text-3);">
                <div style="font-size:36px;margin-bottom:10px;">📢</div>
                <div style="font-size:13px;">Одоо хүртэл зарлал нийтлээгүй байна</div>
            </div>
        @endforelse

        @if($announcements->hasPages())
            <div style="padding:14px 20px;border-top:1px solid var(--border-light);">
                {{ $announcements->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
