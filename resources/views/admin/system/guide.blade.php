@extends('layouts.admin')
@section('title', 'Гарын авлага')
@section('page-title', '📖 Админы гарын авлага')
@section('page-subtitle', 'Шинэ refactor хийсэн системийн товч заавар')

@section('content')
<div style="max-width:880px;" class="ey-stack-lg">

    {{-- ═══ Эхлэл ═══ --}}
    <div class="ey-card" style="padding:24px;">
        <div style="font-size:18px;font-weight:800;color:var(--text);margin-bottom:8px;">👋 Тавтай морилно уу!</div>
        <div style="font-size:13px;color:var(--text-2);line-height:1.7;">
            Энэ системийг refactor хийсэн ба үндсэн өөрчлөлтүүд:
        </div>
        <ul style="margin:12px 0 0 18px;font-size:13px;color:var(--text-2);line-height:1.8;">
            <li><strong>Хянах самбар</strong> — кэшлэгдсэн статистик (5 минут)</li>
            <li><strong>Үйл ажиллагааны лог</strong> — таны бүх үйлдэл хадгалагдана</li>
            <li><strong>Эрхийн систем</strong> — super admin нарийн эрх олгож болно</li>
            <li><strong>Impersonation</strong> — хэрэглэгчээр түр нэвтэрч асуудлыг шалгах</li>
            <li><strong>Сегментчилсэн мэдэгдэл</strong> — premium, идэвхгүй, оноо муу гэх мэт</li>
        </ul>
    </div>

    {{-- ═══ Үндсэн хэсгүүд ═══ --}}
    <div class="ey-card" style="padding:24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">🗺️ Үндсэн хэсгүүд</div>

        @php
            $sections = [
                ['🏠', 'Хянах самбар',           'KPI, графикууд, шилдэг суралцагчид. Кэшийг "Кэш цэвэрлэх" товчоор шинэчилнэ.'],
                ['📡', 'Real-time монитор',      'Идэвхтэй сесс, хэрэглэгч 10 секунд тутамд шинэчлэгдэнэ.'],
                ['❓', 'Асуултын сан',          'CRUD, CSV импорт, template татах, bulk үйлдэл.'],
                ['🔍', 'Асуулт review',         'Багшийн нэмсэн асуултыг батлах/татгалзах. Bulk approve бий.'],
                ['📋', 'Шалгалтууд',             'Mock, practice, daily challenge, topic төрлүүд. Mock-д тодорхой асуулт хавсаргах боломжтой.'],
                ['📚', 'Хичээлүүд',              'Видео, PDF, текст хичээл. Premium-аар нь тогтоох боломжтой.'],
                ['👥', 'Хэрэглэгчид',           'Bulk үйлдэл, CSV экспорт, impersonate (🎭 товч).'],
                ['💳', 'Захиалгууд',             'Pending захиалга, coupon үүсгэх.'],
                ['📢', 'Мэдэгдэл',              'Сегментчилсэн (8 төрөл): premium, идэвхгүй, оноо муу гэх мэт.'],
                ['📊', 'Аналитик',                'Хичээлээр зөвшил, mock vs practice, шилдгүүд.'],
                ['💰', 'Санхүү',                 'Орлого, plan breakdown, growth %.'],
                ['📜', 'Үйл ажиллагааны лог',  'Бүх админы үйлдэл (info/warning/critical түвшинтэй).'],
                ['⚙️', 'Тохиргоо',              'ЭЕШ огноо, blueprint жин, хичээлийн хариултын тоо.'],
            ];
        @endphp
        <div style="display:flex;flex-direction:column;gap:10px;">
            @foreach($sections as [$icon, $title, $desc])
                <div style="display:grid;grid-template-columns:32px 160px 1fr;gap:14px;padding:10px 12px;background:var(--surface);border-radius:8px;align-items:start;">
                    <span style="font-size:18px;">{{ $icon }}</span>
                    <strong style="color:var(--text);font-size:13px;">{{ $title }}</strong>
                    <span style="font-size:12px;color:var(--text-3);line-height:1.5;">{{ $desc }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- ═══ Эрхийн систем ═══ --}}
    <div class="ey-card" style="padding:24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">🛡️ Эрхийн систем</div>
        <div style="font-size:13px;color:var(--text-2);line-height:1.7;margin-bottom:12px;">
            <strong>Super Admin</strong> нь админ хэрэглэгч бүрд тус бүрийн эрх олгож болно. Хэрэглэгчийн засах хуудсаас:
        </div>
        <ul style="margin:0 0 0 18px;font-size:12px;color:var(--text-3);line-height:1.7;">
            <li><code>manage_users</code> — Хэрэглэгч удирдах</li>
            <li><code>manage_questions</code> — Асуулт нэмэх/засах</li>
            <li><code>review_questions</code> — Багшийн асуулт батлах</li>
            <li><code>manage_exams</code>, <code>manage_lessons</code>, <code>manage_subjects</code></li>
            <li><code>view_reports</code> — Тайлан үзэх</li>
            <li><code>manage_subscriptions</code> — Захиалга батлах</li>
            <li><code>send_notifications</code> — Мэдэгдэл илгээх</li>
            <li><code>view_activity_log</code> — Бүх лог үзэх</li>
            <li><code>manage_settings</code> — Системийн тохиргоо</li>
            <li><code>manage_admins</code> — Бусад админыг удирдах</li>
        </ul>
        <div style="margin-top:12px;padding:10px 12px;background:rgba(99,102,241,.06);border-left:3px solid #6366f1;border-radius:6px;font-size:12px;color:var(--text-2);">
            💡 Хэрэв админд эрх <strong>огт</strong> олгогдоогүй бол back-compat хадгалах үүднээс <strong>бүх эрхтэй</strong> ажиллана.
            Тодорхой хязгаарлахын тулд хүссэн эрхүүдийг сонгоно.
        </div>
    </div>

    {{-- ═══ Impersonation ═══ --}}
    <div class="ey-card" style="padding:24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">🎭 Impersonation (хэрэглэгчээр нэвтрэх)</div>
        <div style="font-size:13px;color:var(--text-2);line-height:1.7;">
            Хэрэглэгчийн жагсаалтад 🎭 товчийг дарж тэр хэрэглэгчээр түр нэвтэрнэ. Хуудасны дээд талд banner гарч,
            "← Админ руу буцах" товчоор хэдийд ч өөрийн админ эрхэндээ буцна. Бүх impersonation үйлдэл лог-д тэмдэглэгдэнэ.
        </div>
        <div style="margin-top:12px;padding:10px 12px;background:rgba(245,158,11,.06);border-left:3px solid #f59e0b;border-radius:6px;font-size:12px;color:var(--text-2);">
            ⚠️ Бусад админыг impersonate хийх — зөвхөн super admin. Өөрөө өөрийгөө impersonate хийх боломжгүй.
        </div>
    </div>

    {{-- ═══ Кэш ═══ --}}
    <div class="ey-card" style="padding:24px;">
        <div style="font-size:14px;font-weight:800;color:var(--text);margin-bottom:14px;">⚡ Гүйцэтгэлийн талаар</div>
        <div style="font-size:13px;color:var(--text-2);line-height:1.7;">
            Том query-ууд (KPI, sidebar тоонууд) кэшлэгдсэн:
        </div>
        <ul style="margin:8px 0 0 18px;font-size:12px;color:var(--text-3);line-height:1.7;">
            <li>Хянах самбарын статистик: <strong>5 минут</strong></li>
            <li>Sidebar тоонууд: <strong>2 минут</strong></li>
            <li>Live снапшот (монитор): <strong>30 секунд</strong></li>
        </ul>
        <div style="margin-top:8px;font-size:13px;color:var(--text-2);">
            Аливаа CRUD үйлдэл хийгдвэл (асуулт, шалгалт, хэрэглэгч нэмэх г.м.) кэш автоматаар цэвэрлэгдэнэ.
            Гараар цэвэрлэхдээ хянах самбарын <em>"Кэш цэвэрлэх"</em> товчийг ашиглана.
        </div>
    </div>

</div>
@endsection
