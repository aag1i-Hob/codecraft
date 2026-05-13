{{-- Top-bar Inbox bell: топ-бар-д харагдах notification dropdown --}}
<div style="position:relative;" id="ey-notif-wrap">
    <button id="ey-notif-btn" class="ey-topbar-icon-btn" style="position:relative;" type="button" aria-label="Мэдэгдэл">
        🔔
        @if($unread > 0)
            <span aria-label="{{ $unread }} уншаагүй"
                  style="position:absolute;top:2px;right:2px;min-width:16px;height:16px;padding:0 4px;
                         background:#ef4444;border-radius:99px;border:2px solid var(--surface);
                         font-size:9px;font-weight:900;color:#fff;line-height:14px;
                         display:flex;align-items:center;justify-content:center;">
                {{ $unread > 99 ? '99+' : $unread }}
            </span>
        @endif
    </button>

    <div id="ey-notif-drop"
         style="display:none;position:absolute;right:0;top:calc(100% + 8px);
                background:var(--surface);border:1px solid var(--border);
                border-radius:14px;min-width:340px;max-width:380px;
                box-shadow:0 12px 36px rgba(0,0,0,.42);z-index:999;overflow:hidden;">

        {{-- Header --}}
        <div style="padding:14px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:8px;">
            <span style="font-size:14px;font-weight:800;color:var(--text);">🔔 Мэдэгдлүүд</span>
            @if($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}" id="ey-mark-all-form" style="margin:0;">
                    @csrf
                    <button type="submit"
                            style="font-size:11px;color:#6366f1;background:none;border:none;cursor:pointer;font-weight:700;">
                        ✓ Бүгдийг уншсан
                    </button>
                </form>
            @endif
        </div>

        {{-- List --}}
        <div style="max-height:360px;overflow-y:auto;" id="ey-notif-list">
            @forelse($recent as $n)
                <a href="{{ $n->link }}"
                   data-id="{{ $n->id }}"
                   class="ey-notif-item"
                   style="display:flex;align-items:flex-start;gap:10px;padding:12px 16px;
                          text-decoration:none;transition:background .15s;
                          background:{{ $n->is_unread ? 'rgba(99,102,241,.05)' : 'transparent' }};
                          border-bottom:1px solid var(--border-light);">
                    <div style="font-size:18px;flex-shrink:0;line-height:1;
                                width:32px;height:32px;border-radius:8px;
                                display:flex;align-items:center;justify-content:center;
                                background:{{ $n->color }}15;color:{{ $n->color }};">{{ $n->icon }}</div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:12px;color:var(--text);line-height:1.5;
                                    {{ $n->is_unread ? 'font-weight:600;' : 'color:var(--text-2);' }}">
                            {{ \Illuminate\Support\Str::limit($n->message, 80) }}
                        </div>
                        <div style="font-size:11px;color:var(--text-3);margin-top:3px;">
                            {{ $n->age }}
                        </div>
                    </div>
                    @if($n->is_unread)
                        <div style="width:7px;height:7px;border-radius:50%;background:#6366f1;flex-shrink:0;margin-top:6px;"></div>
                    @endif
                </a>
            @empty
                <div style="padding:36px 16px;text-align:center;color:var(--text-3);">
                    <div style="font-size:36px;margin-bottom:8px;">📭</div>
                    <div style="font-size:13px;">Мэдэгдэл байхгүй байна</div>
                </div>
            @endforelse
        </div>

        {{-- Footer --}}
        @if($recent->isNotEmpty())
            <a href="{{ route('notifications.index') }}"
               style="display:block;padding:12px;text-align:center;
                      background:var(--surface-2);text-decoration:none;
                      color:#6366f1;font-size:12px;font-weight:700;
                      border-top:1px solid var(--border);">
                Бүгдийг харах →
            </a>
        @endif
    </div>
</div>

@push('scripts')
<script>
(function () {
    const btn = document.getElementById('ey-notif-btn');
    const drop = document.getElementById('ey-notif-drop');
    if (!btn || !drop) return;

    btn.addEventListener('click', (e) => {
        e.stopPropagation();
        drop.style.display = drop.style.display === 'none' ? 'block' : 'none';
    });
    document.addEventListener('click', (e) => {
        if (!drop.contains(e.target) && !btn.contains(e.target)) drop.style.display = 'none';
    });

    // Дарж очих үед "уншсан" болгох
    document.querySelectorAll('.ey-notif-item').forEach(item => {
        item.addEventListener('click', async function (e) {
            const id = this.dataset.id;
            if (!id) return;
            // background-аар уншсан гэж тэмдэглэх (don't block navigation)
            try {
                fetch('/notifications/' + encodeURIComponent(id) + '/read', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    keepalive: true,
                });
            } catch {}
        });
    });
})();
</script>
@endpush
