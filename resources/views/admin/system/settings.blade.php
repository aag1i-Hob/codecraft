@extends('layouts.admin')
@section('title', 'Тохиргоо')
@section('page-title', '⚙️ Системийн тохиргоо')
@section('page-subtitle', 'ЭЕШ-ийн огноо болон хичээлийн blueprint-ийн жинг тохируулна')

@section('content')
<div style="max-width:880px;">

    <form method="POST" action="{{ route('admin.system.settings.update') }}" class="ey-stack-lg">
        @csrf

        {{-- ═══ ЭЕШ ОГНОО ═══ --}}
        <div class="ey-card" style="padding:24px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">
                📅 ЭЕШ-ийн огноо
            </div>
            <div style="font-size:12px;color:var(--text-3);margin-bottom:12px;line-height:1.5;">
                Бүх хэрэглэгчид countdown харагдах гол огноо. Эндээс өөрчлөхөд бүх хуудсанд автоматаар шинэчлэгдэнэ.
            </div>
            <input type="datetime-local" name="eyesh_date"
                   value="{{ old('eyesh_date', $eyeshDate ? \Carbon\Carbon::parse($eyeshDate)->format('Y-m-d\TH:i') : '') }}"
                   required class="ey-input" style="max-width:280px;">
            @if($eyeshDate)
                <div style="font-size:11px;color:var(--text-3);margin-top:8px;">
                    Одоогийн тохиргоо: {{ \Carbon\Carbon::parse($eyeshDate)->format('Y оны M сарын d, H:i') }}
                    ({{ \Carbon\Carbon::parse($eyeshDate)->diffForHumans() }})
                </div>
            @endif
        </div>

        {{-- ═══ ХИЧЭЭЛИЙН BLUEPRINT ═══ --}}
        <div class="ey-card" style="padding:24px;">
            <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:6px;">
                📚 Хичээлийн blueprint жин
            </div>
            <div style="font-size:12px;color:var(--text-3);margin-bottom:14px;line-height:1.5;">
                Mock шалгалтад хичээл бүрийн оноо хэрхэн хуваарилагдах вэ. Стандарт ЭЕШ оноо: 800 нийтдээ.
                Мөн хариултын тоо (4-5 сонголт)-ыг хичээл бүрээр зохицуулна.
            </div>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--border);background:var(--surface);">
                            <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Хичээл</th>
                            <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Blueprint жин</th>
                            <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Хариултын тоо</th>
                            <th style="padding:10px 14px;text-align:center;font-size:11px;font-weight:700;color:var(--text-3);text-transform:uppercase;">Статус</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($subjects as $s)
                            <tr style="border-bottom:1px solid var(--border-light);">
                                <td style="padding:12px 14px;">
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        @if($s->color)
                                            <span style="width:10px;height:10px;border-radius:3px;background:{{ $s->color }};display:inline-block;"></span>
                                        @endif
                                        <span style="font-size:18px;">{{ $s->icon ?? '📚' }}</span>
                                        <strong style="color:var(--text);">{{ $s->name_mn }}</strong>
                                    </div>
                                </td>
                                <td style="padding:12px 14px;text-align:center;">
                                    <input type="number" step="0.01" min="0" max="800"
                                           name="blueprints[{{ $s->id }}]"
                                           value="{{ $s->blueprint_weight ?? 0 }}"
                                           class="ey-input" style="max-width:100px;text-align:center;">
                                </td>
                                <td style="padding:12px 14px;text-align:center;">
                                    <input type="number" min="2" max="10"
                                           name="answer_counts[{{ $s->id }}]"
                                           value="{{ $s->answer_count ?? 5 }}"
                                           class="ey-input" style="max-width:80px;text-align:center;">
                                </td>
                                <td style="padding:12px 14px;text-align:center;">
                                    @if($s->is_active)
                                        <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;background:rgba(16,185,129,.1);color:#10b981;">● Идэвхтэй</span>
                                    @else
                                        <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;background:rgba(148,163,184,.1);color:#94a3b8;">⊘ Идэвхгүй</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:14px;padding:12px;background:var(--surface);border-radius:8px;font-size:11px;color:var(--text-3);line-height:1.6;">
                💡 <strong>Зөвлөмж:</strong> Blueprint жин нь mock шалгалтын total оноо (стандарт 800) дотор хичээл бүрийн хуваарилалт.
                Жишээ: Математик 200, Англи хэл 100 г.м. Жин 0 байвал тэр хичээл оруулагдахгүй.
            </div>
        </div>

        {{-- ═══ Save button ═══ --}}
        <div style="display:flex;gap:10px;">
            <button type="submit" class="ey-btn ey-btn-primary">✓ Тохиргоо хадгалах</button>
            <a href="{{ route('admin.dashboard') }}" class="ey-btn ey-btn-ghost">Буцах</a>
        </div>
    </form>

</div>
@endsection
