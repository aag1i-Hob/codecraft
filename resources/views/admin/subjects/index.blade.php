@extends('layouts.admin')
@section('title', 'Хичээлүүд')
@section('page-title', '📚 Хичээлийн удирдлага')
@section('page-subtitle', 'Шалгалтын хичээл, сэдвүүдийн жагсаалт')

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

  {{-- Flash message --}}
  @if(session('success'))
  <div style="background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.3);border-radius:12px;padding:14px 18px;color:#6ee7b7;font-size:13px;font-weight:700;">
    ✅ {{ session('success') }}
  </div>
  @endif

  {{-- Summary cards --}}
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;">
    @foreach($subjects as $s)
    @php $color = $s->color ?? '#6366f1'; @endphp
    <div style="background:{{ $color }}10;border:1px solid {{ $color }}25;border-radius:14px;padding:18px 16px;display:flex;flex-direction:column;gap:8px;cursor:pointer;transition:all 0.18s;"
         onclick="openEdit({{ $s->id }}, '{{ addslashes($s->name_mn) }}', '{{ addslashes($s->name ?? '') }}', '{{ $s->color ?? '' }}', '{{ $s->icon ?? '' }}')"
         onmouseover="this.style.transform='translateY(-2px)';this.style.borderColor='{{ $color }}50'"
         onmouseout="this.style.transform='';this.style.borderColor='{{ $color }}25'">
      <div style="font-size:28px;">{{ $s->icon ?? '📖' }}</div>
      <div style="font-size:13px;font-weight:800;color:var(--text);">{{ $s->name_mn }}</div>
      <div style="font-size:22px;font-weight:900;color:{{ $color }};">{{ $s->questions_count }}</div>
      <div style="font-size:11px;color:var(--text-3);">асуулт · {{ $s->topics_count }} сэдэв</div>
      <div style="display:flex;gap:4px;margin-top:2px;">
        @php $total = max($s->questions_count, 1); @endphp
        <div style="height:4px;border-radius:99px;background:#10b981;flex:{{ $s->easy_count ?? 0 }};min-width:{{ ($s->easy_count ?? 0) > 0 ? 4 : 0 }}px;" title="Хялбар"></div>
        <div style="height:4px;border-radius:99px;background:#f59e0b;flex:{{ $s->medium_count ?? 0 }};min-width:{{ ($s->medium_count ?? 0) > 0 ? 4 : 0 }}px;" title="Дунд"></div>
        <div style="height:4px;border-radius:99px;background:#ef4444;flex:{{ $s->hard_count ?? 0 }};min-width:{{ ($s->hard_count ?? 0) > 0 ? 4 : 0 }}px;" title="Хэцүү"></div>
      </div>
      <div style="font-size:10px;color:var(--text-3);margin-top:2px;">
        🟢 {{ $s->easy_count ?? 0 }} · 🟡 {{ $s->medium_count ?? 0 }} · 🔴 {{ $s->hard_count ?? 0 }}
      </div>
      <div style="margin-top:4px;">
        <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:99px;background:{{ $color }}20;color:{{ $color }};">
          ✏️ Засах
        </span>
      </div>
    </div>
    @endforeach
  </div>

  {{-- Table --}}
  <div class="card" style="overflow:hidden;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:18px 20px;border-bottom:1px solid var(--border);">
      <div style="font-size:14px;font-weight:800;color:var(--text);">📋 Хичээлийн жагсаалт</div>
      <button onclick="document.getElementById('modal-add').style.display='flex'"
              class="btn btn-primary" style="font-size:12px;padding:8px 16px;">
        ➕ Хичээл нэмэх
      </button>
    </div>

    <table style="width:100%;border-collapse:collapse;">
      <thead>
        <tr style="background:var(--surface-2);border-bottom:1px solid var(--border);">
          @foreach(['Хичээл','Нийт асуулт','Идэвхтэй','Сэдэв','Хялбар / Дунд / Хэцүү','Үйлдэл'] as $h)
          <th style="padding:11px 16px;font-size:11px;font-weight:800;color:var(--text-3);text-transform:uppercase;text-align:left;">{{ $h }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse($subjects as $s)
        @php $color = $s->color ?? '#6366f1'; @endphp
        <tr class="table-row" style="border-bottom:1px solid var(--border);">

          {{-- Name --}}
          <td style="padding:14px 16px;">
            <div style="display:flex;align-items:center;gap:10px;">
              <div style="width:36px;height:36px;border-radius:10px;background:{{ $color }}20;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">
                {{ $s->icon ?? '📖' }}
              </div>
              <div>
                <div style="font-size:13px;font-weight:800;color:var(--text);">{{ $s->name_mn }}</div>
                @if($s->name && $s->name !== $s->name_mn)
                <div style="font-size:11px;color:var(--text-3);">{{ $s->name }}</div>
                @endif
              </div>
            </div>
          </td>

          {{-- Total questions --}}
          <td style="padding:14px 16px;">
            <div style="font-size:20px;font-weight:900;color:{{ $color }};">{{ $s->questions_count }}</div>
          </td>

          {{-- Active --}}
          <td style="padding:14px 16px;">
            <div style="font-size:16px;font-weight:800;color:#10b981;">{{ $s->active_q ?? 0 }}</div>
            @php $inactive = $s->questions_count - ($s->active_q ?? 0); @endphp
            @if($inactive > 0)
            <div style="font-size:11px;color:#ef4444;">{{ $inactive }} идэвхгүй</div>
            @endif
          </td>

          {{-- Topics --}}
          <td style="padding:14px 16px;">
            <a href="{{ route('admin.questions.index', ['subject_id' => $s->id]) }}"
               style="font-size:13px;color:var(--text-2);text-decoration:none;">
              {{ $s->topics_count }} сэдэв
            </a>
          </td>

          {{-- Difficulty bars --}}
          <td style="padding:14px 16px;">
            <div style="display:flex;align-items:center;gap:8px;">
              <span style="font-size:12px;color:#10b981;font-weight:700;">{{ $s->easy_count ?? 0 }}</span>
              <span style="font-size:12px;color:var(--text-3);">/</span>
              <span style="font-size:12px;color:#f59e0b;font-weight:700;">{{ $s->medium_count ?? 0 }}</span>
              <span style="font-size:12px;color:var(--text-3);">/</span>
              <span style="font-size:12px;color:#ef4444;font-weight:700;">{{ $s->hard_count ?? 0 }}</span>
            </div>
            @php $total = max($s->questions_count, 1); @endphp
            <div style="display:flex;gap:2px;margin-top:5px;border-radius:99px;overflow:hidden;height:5px;background:var(--border);">
              @if(($s->easy_count ?? 0) > 0)
              <div style="background:#10b981;width:{{ round(($s->easy_count / $total)*100) }}%;"></div>
              @endif
              @if(($s->medium_count ?? 0) > 0)
              <div style="background:#f59e0b;width:{{ round(($s->medium_count / $total)*100) }}%;"></div>
              @endif
              @if(($s->hard_count ?? 0) > 0)
              <div style="background:#ef4444;width:{{ round(($s->hard_count / $total)*100) }}%;"></div>
              @endif
            </div>
          </td>

          {{-- Actions --}}
          <td style="padding:14px 16px;">
            <div style="display:flex;gap:8px;align-items:center;">
              <a href="{{ route('admin.questions.index', ['subject_id' => $s->id]) }}"
                 style="font-size:12px;color:#818cf8;text-decoration:none;font-weight:700;background:rgba(99,102,241,0.08);padding:5px 10px;border-radius:7px;">
                ❓ Асуулт
              </a>
              <button onclick="openEdit({{ $s->id }}, '{{ addslashes($s->name_mn) }}', '{{ addslashes($s->name ?? '') }}', '{{ $s->color ?? '' }}', '{{ $s->icon ?? '' }}')"
                      style="font-size:12px;color:#34d399;background:rgba(52,211,153,0.08);border:none;padding:5px 10px;border-radius:7px;cursor:pointer;font-family:inherit;font-weight:700;">
                ✏️ Засах
              </button>
            </div>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="6" style="padding:48px;text-align:center;color:var(--text-3);font-size:14px;">
            Хичээл байхгүй байна
          </td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- ══ ADD MODAL ══ --}}
<div id="modal-add" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:1000;align-items:center;justify-content:center;">
  <div style="background:var(--surface);border:1px solid var(--border);border-radius:18px;padding:28px;width:100%;max-width:420px;box-shadow:0 24px 48px rgba(0,0,0,0.4);">
    <div style="font-size:16px;font-weight:800;color:var(--text);margin-bottom:20px;">➕ Шинэ хичээл нэмэх</div>
    <form method="POST" action="{{ route('admin.subjects.store') }}">
      @csrf
      <div style="display:flex;flex-direction:column;gap:14px;">
        <div>
          <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Монгол нэр *</label>
          <input type="text" name="name_mn" required placeholder="Математик" class="input" style="width:100%;box-sizing:border-box;">
        </div>
        <div>
          <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Англи нэр</label>
          <input type="text" name="name" placeholder="Mathematics" class="input" style="width:100%;box-sizing:border-box;">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div>
            <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Өнгө</label>
            <div style="display:flex;gap:8px;align-items:center;">
              <input type="color" name="color" value="#6366f1" id="add-color"
                     style="width:38px;height:38px;border:none;background:none;cursor:pointer;padding:0;border-radius:8px;"
                     oninput="document.getElementById('add-color-preview').style.background=this.value">
              <div id="add-color-preview" style="flex:1;height:38px;border-radius:8px;background:#6366f1;transition:background 0.2s;"></div>
            </div>
          </div>
          <div>
            <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Дүрс (emoji)</label>
            <input type="text" name="icon" placeholder="📚" maxlength="4" class="input" style="width:100%;box-sizing:border-box;font-size:20px;text-align:center;">
          </div>
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-top:22px;justify-content:flex-end;">
        <button type="button" onclick="document.getElementById('modal-add').style.display='none'"
                style="font-size:13px;color:var(--text-3);background:var(--surface-2);border:none;padding:9px 18px;border-radius:10px;cursor:pointer;font-family:inherit;font-weight:700;">
          Болих
        </button>
        <button type="submit" class="btn btn-primary">Хадгалах</button>
      </div>
    </form>
  </div>
</div>

{{-- ══ EDIT MODAL ══ --}}
<div id="modal-edit" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:1000;align-items:center;justify-content:center;">
  <div style="background:var(--surface);border:1px solid var(--border);border-radius:18px;padding:28px;width:100%;max-width:420px;box-shadow:0 24px 48px rgba(0,0,0,0.4);">
    <div style="font-size:16px;font-weight:800;color:var(--text);margin-bottom:20px;">✏️ Хичээл засах</div>
    <form id="edit-form" method="POST" action="">
      @csrf @method('PATCH')
      <div style="display:flex;flex-direction:column;gap:14px;">
        <div>
          <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Монгол нэр *</label>
          <input type="text" name="name_mn" id="edit-name_mn" required class="input" style="width:100%;box-sizing:border-box;">
        </div>
        <div>
          <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Англи нэр</label>
          <input type="text" name="name" id="edit-name" class="input" style="width:100%;box-sizing:border-box;">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div>
            <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Өнгө</label>
            <div style="display:flex;gap:8px;align-items:center;">
              <input type="color" name="color" id="edit-color"
                     style="width:38px;height:38px;border:none;background:none;cursor:pointer;padding:0;border-radius:8px;"
                     oninput="document.getElementById('edit-color-preview').style.background=this.value">
              <div id="edit-color-preview" style="flex:1;height:38px;border-radius:8px;background:#6366f1;transition:background 0.2s;"></div>
            </div>
          </div>
          <div>
            <label style="font-size:12px;font-weight:700;color:var(--text-3);display:block;margin-bottom:6px;">Дүрс (emoji)</label>
            <input type="text" name="icon" id="edit-icon" placeholder="📚" maxlength="4" class="input" style="width:100%;box-sizing:border-box;font-size:20px;text-align:center;">
          </div>
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-top:22px;justify-content:flex-end;">
        <button type="button" onclick="document.getElementById('modal-edit').style.display='none'"
                style="font-size:13px;color:var(--text-3);background:var(--surface-2);border:none;padding:9px 18px;border-radius:10px;cursor:pointer;font-family:inherit;font-weight:700;">
          Болих
        </button>
        <button type="submit" class="btn btn-primary">Хадгалах</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEdit(id, nameMn, name, color, icon) {
  document.getElementById('edit-name_mn').value  = nameMn;
  document.getElementById('edit-name').value     = name;
  document.getElementById('edit-color').value    = color || '#6366f1';
  document.getElementById('edit-icon').value     = icon;
  document.getElementById('edit-color-preview').style.background = color || '#6366f1';
  document.getElementById('edit-form').action    = '/admin/subjects/' + id;
  document.getElementById('modal-edit').style.display = 'flex';
}
// Close modals on backdrop click
['modal-add','modal-edit'].forEach(id => {
  document.getElementById(id).addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
  });
});
</script>
@endsection
