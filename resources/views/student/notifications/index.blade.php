@extends('layouts.app')
@section('title', 'Мэдэгдлүүд')
@section('page-title', '🔔 Мэдэгдлүүд')

@section('content')
<div style="max-width:880px;margin:0 auto;display:flex;flex-direction:column;gap:18px;">

    {{-- ═══ CATEGORY TABS ═══ --}}
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        @php
            $categories = [
                ['',             'Бүгд',         '🗂️', $counts['all']],
                ['invitation',   'Урилга',       '📨', $counts['invitation']],
                ['exam',         'Шалгалт',      '📋', $counts['exam']],
                ['announcement', 'Зарлал',       '📢', $counts['announcement']],
                ['achievement',  'Амжилт',       '🏆', $counts['achievement']],
                ['system',       'Систем',       '⚙️', $counts['system']],
            ];
        @endphp
        @foreach($categories as [$val, $label, $icon, $cnt])
            @php $isActive = (request('category') ?? '') === $val; @endphp
            <a href="{{ route('notifications.index', array_filter(['category' => $val, 'status' => request('status')])) }}"
               style="display:inline-flex;align-items:center;gap:6px;padding:10px 16px;border-radius:99px;text-decoration:none;
                      font-size:13px;font-weight:600;border:1.5px solid {{ $isActive ? '#6366f1' : 'var(--border)' }};
                      background:{{ $isActive ? 'rgba(99,102,241,.1)' : 'var(--card)' }};
                      color:{{ $isActive ? '#a5b4fc' : 'var(--text-2)' }};">
                <span>{{ $icon }}</span> {{ $label }}
                @if($cnt > 0)
                    <span style="font-size:10px;padding:2px 7px;border-radius:99px;
                                 background:{{ $isActive ? 'rgba(99,102,241,.2)' : 'rgba(99,102,241,.08)' }};
                                 color:#a5b4fc;font-weight:700;">{{ $cnt }}</span>
                @endif
            </a>
        @endforeach
    </div>

    {{-- ═══ STATUS FILTER + ACTIONS ═══ --}}
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
        <div style="display:flex;gap:6px;align-items:center;">
            <span style="font-size:12px;color:var(--text-3);">Төлөв:</span>
            @php
                $statusFilters = [
                    ['',       'Бүгд'],
                    ['unread', '● Уншаагүй'],
                    ['read',   '○ Уншсан'],
                ];
            @endphp
            @foreach($statusFilters as [$val, $label])
                @php $isAct = (request('status') ?? '') === $val; @endphp
                <a href="{{ route('notifications.index', array_filter(['category' => request('category'), 'status' => $val])) }}"
                   style="padding:6px 12px;border-radius:8px;text-decoration:none;
                          font-size:12px;font-weight:600;
                          background:{{ $isAct ? 'rgba(99,102,241,.12)' : 'transparent' }};
                          color:{{ $isAct ? '#a5b4fc' : 'var(--text-3)' }};">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if($counts['all'] > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}" style="margin:0;">
                @csrf
                @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
                <button type="submit" class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:12px;">
                    ✓ Бүгдийг уншсан болгох
                </button>
            </form>
        @endif
    </div>

    {{-- ═══ NOTIFICATION LIST ═══ --}}
    <div class="card" style="overflow:hidden;">
        @forelse($notifications as $n)
            <div style="display:flex;align-items:flex-start;gap:14px;padding:16px 20px;
                        border-bottom:1px solid var(--border-light);
                        background:{{ $n->is_unread ? 'rgba(99,102,241,.04)' : 'transparent' }};">
                {{-- Icon --}}
                <div style="font-size:20px;flex-shrink:0;line-height:1;
                            width:44px;height:44px;border-radius:12px;
                            display:flex;align-items:center;justify-content:center;
                            background:{{ $n->color }}15;color:{{ $n->color }};">{{ $n->icon }}</div>

                {{-- Content --}}
                <a href="{{ $n->link }}" data-id="{{ $n->id }}"
                   class="notif-link"
                   style="flex:1;min-width:0;text-decoration:none;color:inherit;">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
                        @php
                            $catLabel = match($n->category) {
                                'invitation'   => '📨 Урилга',
                                'exam'         => '📋 Шалгалт',
                                'announcement' => '📢 Зарлал',
                                'achievement'  => '🏆 Амжилт',
                                default        => '🔔 Систем',
                            };
                        @endphp
                        <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:99px;
                                     background:{{ $n->color }}20;color:{{ $n->color }};">{{ $catLabel }}</span>
                        @if($n->is_unread)
                            <span style="font-size:9px;font-weight:700;padding:2px 7px;border-radius:99px;
                                         background:rgba(99,102,241,.2);color:#a5b4fc;">● ШИНЭ</span>
                        @endif
                        <span style="font-size:11px;color:var(--text-3);">{{ $n->age }}</span>
                    </div>
                    <div style="font-size:14px;color:var(--text);line-height:1.5;
                                {{ $n->is_unread ? 'font-weight:600;' : '' }}">
                        {{ $n->message }}
                    </div>

                    @if($n->category === 'invitation' && !empty($n->data['token']))
                        {{-- Quick action buttons --}}
                        <div style="display:flex;gap:8px;margin-top:12px;">
                            <a href="{{ route('teacher.classrooms.accept', ['token' => $n->data['token']]) }}"
                               class="ey-btn ey-btn-primary ey-btn-sm" style="font-size:12px;text-decoration:none;">
                                ✓ Зөвшөөрөх
                            </a>
                            <a href="{{ route('teacher.classrooms.decline', ['token' => $n->data['token']]) }}"
                               class="ey-btn ey-btn-ghost ey-btn-sm" style="font-size:12px;text-decoration:none;color:#ef4444;">
                                ✕ Татгалзах
                            </a>
                        </div>
                    @endif
                </a>

                {{-- Delete --}}
                <form method="POST" action="{{ route('notifications.destroy', $n->id) }}" style="margin:0;flex-shrink:0;"
                      onsubmit="return confirm('Устгах уу?')">
                    @csrf @method('DELETE')
                    <button type="submit" style="background:none;border:none;color:var(--text-3);cursor:pointer;
                                                  padding:4px 8px;border-radius:6px;"
                            onmouseover="this.style.color='#ef4444'"
                            onmouseout="this.style.color='var(--text-3)'"
                            title="Устгах">🗑</button>
                </form>
            </div>
        @empty
            <div style="padding:64px 20px;text-align:center;color:var(--text-3);">
                <div style="font-size:56px;margin-bottom:14px;">📭</div>
                <div style="font-size:16px;font-weight:700;color:var(--text);margin-bottom:6px;">Мэдэгдэл байхгүй байна</div>
                <div style="font-size:13px;">
                    @if(request('category') || request('status'))
                        Сонгосон шүүлтээр мэдэгдэл олдсонгүй.
                        <a href="{{ route('notifications.index') }}" style="color:#6366f1;text-decoration:none;font-weight:700;">Шүүлт цэвэрлэх</a>
                    @else
                        Багшаас урилга, шалгалт болон бусад зүйлүүд эндэх харагдана.
                    @endif
                </div>
            </div>
        @endforelse

        @if($notifications->hasPages())
            <div style="padding:14px 20px;border-top:1px solid var(--border-light);">
                {{ $notifications->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>

<script>
// Notification дээр дарах үед уншсан болгох (background)
document.querySelectorAll('.notif-link').forEach(link => {
    link.addEventListener('click', function () {
        const id = this.dataset.id;
        if (!id) return;
        try {
            fetch('/notifications/' + encodeURIComponent(id) + '/read', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                keepalive: true,
            });
        } catch {}
    });
});
</script>
@endsection
