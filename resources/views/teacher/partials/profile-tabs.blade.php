{{-- Profile-ийн бүх дэд хуудсанд харагдах tab-ууд --}}
@php
    $active = $active ?? '';
    $tabs = [
        ['show',        '📋 Тойм',         'teacher.profile.show'],
        ['edit',        '✏️ Засах',        'teacher.profile.edit'],
        ['security',    '🔒 Аюулгүй',      'teacher.profile.security'],
        ['preferences', '⚙️ Тохиргоо',     'teacher.profile.preferences'],
    ];
@endphp

<div class="card" style="padding:8px;display:flex;gap:4px;max-width:760px;">
    @foreach($tabs as [$slug, $label, $rt])
        @php $isActive = $active === $slug; @endphp
        <a href="{{ route($rt) }}"
           style="flex:1;padding:10px;text-align:center;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;
                  {{ $isActive ? 'background:rgba(16,185,129,.12);color:#10b981;' : 'color:var(--text-3);' }}">
            {{ $label }}
        </a>
    @endforeach
</div>
