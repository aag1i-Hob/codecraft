{{-- Сурагчийн профайлын дэд хуудсуудын tab navigation --}}
@php
    $active = $active ?? '';
    $tabs = [
        ['show',        '📊 Тойм',          'profile.show'],
        ['history',     '📋 Тестийн түүх',  'profile.history'],
        ['wrong',       '🔄 Буруу асуулт',  'profile.wrong'],
        ['edit',        '✏️ Засах',         'profile.edit'],
        ['security',    '🔒 Аюулгүй',       'profile.security'],
        ['preferences', '⚙️ Тохиргоо',      'profile.preferences'],
    ];
@endphp

<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:18px;overflow-x:auto;">
    @foreach($tabs as [$slug, $label, $rt])
        @php $isActive = $active === $slug; @endphp
        <a href="{{ route($rt) }}"
           style="padding:10px 18px;border-radius:10px;text-decoration:none;font-size:13px;font-weight:700;white-space:nowrap;
                  border:1.5px solid {{ $isActive ? 'var(--accent)' : 'var(--border)' }};
                  background:{{ $isActive ? 'var(--accent)' : 'var(--surface-2)' }};
                  color:{{ $isActive ? '#fff' : 'var(--text-2)' }};
                  {{ $isActive ? 'box-shadow:0 3px 12px rgba(99,102,241,.35);' : '' }}">
            {{ $label }}
        </a>
    @endforeach
</div>
