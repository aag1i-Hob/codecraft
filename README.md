# 🎓 Codecraft (EYESH) — Сурагчийн хэсгийн REFACTOR

> Сурагчийн **профайл** болон **багшаас ирэх мэдэгдлүүдийг** (урилга, шалгалт,
> зарлал, achievement) ойлгомжтой, цэгцтэй, утга бүхий бүтэцтэйгээр шинэчилсэн.

---

## 📋 Refactor-ын тоймт

| | Өмнө | Дараа |
|---|------|-------|
| Profile хуудас | **1 файл (745 мөр)** — бүх tabs нэг дотор | **6 тусдаа хуудас** (show / history / wrong / edit / security / preferences) |
| Profile controller | 4 method, бизнес логик дотор нь | 11 method, бүх logic Service-д |
| Notification fetch | **Raw `DB::table()` query** layout болон view-д | `StudentInboxService` — нэг service бүгдэд |
| Unread count | Render тутамд DB query | **60 сек кэш** |
| Notification dropdown | Layout-д inline ~85 мөр | `<x-inbox-bell />` blade component |
| Notification list | Зөвхөн bell dropdown (15 мэдэгдэл) | **Бүтэн `/notifications` хуудас** + category filter + pagination |
| Notification categories | Бүгд нэг pile | **6 категори**: Урилга / Шалгалт / Зарлал / Амжилт / Систем / Бүгд |
| Classroom join logic | Web.php-д 50+ мөр inline closure | `Student\ClassroomController::join()` |
| Deadline highlight | Хаана ч харагдахгүй | **24-72 цаг үлдсэн шалгалтуудыг тус highlight** |
| Theme preference | localStorage only | DB preference (бусад device дээр тогтворжино) |
| Notification preferences | байхгүй | **6 өөр switch** (in-app, email, urilga, reminder, announcement, achievement) |

---

## 📂 Файлын бүтэц (25 файл)

```
student-refactor/
├─ app/
│  ├─ Http/
│  │  ├─ Controllers/Student/
│  │  │  ├─ ClassroomController.php    ← join, list (web.php closure-аас)
│  │  │  ├─ NotificationController.php ← inbox CRUD (зөвхөн HTTP layer)
│  │  │  └─ ProfileController.php      ← 4 tab бүлэг
│  │  └─ Requests/Student/
│  │     ├─ UpdateProfileRequest.php
│  │     └─ UpdatePasswordRequest.php
│  ├─ Services/Student/
│  │  ├─ StudentInboxService.php       ← inbox центрлэсэн logic + кэш
│  │  └─ StudentProfileService.php     ← profile stats + кэш
│  └─ View/Components/
│     └─ InboxBell.php                 ← топ-бар bell component
├─ database/migrations/
│  └─ 2026_05_11_000003_add_student_profile_fields.php
├─ resources/views/
│  ├─ components/
│  │  └─ inbox-bell.blade.php          ← <x-inbox-bell /> markup + JS
│  ├─ layouts/
│  │  └─ app.blade.php                 ← хуучин notification HTML+JS арилгасан
│  └─ student/
│     ├─ classrooms/
│     │  └─ index.blade.php            ← deadline-ын ойртсон highlight
│     ├─ notifications/
│     │  └─ index.blade.php            ← бүтэн inbox + category filter
│     ├─ partials/
│     │  ├─ profile-header.blade.php
│     │  └─ profile-tabs.blade.php
│     └─ profile/
│        ├─ show.blade.php             ← overview (KPI + activity + subjects + top)
│        ├─ history.blade.php          ← бүх тест жагсаалт
│        ├─ wrong-questions.blade.php  ← буруу хийсэн асуултууд
│        ├─ edit.blade.php             ← хувийн мэдээлэл
│        ├─ security.blade.php         ← нууц үг + бүртгэл устгах
│        └─ preferences.blade.php      ← мэдэгдэл/theme/locale
└─ routes/
   ├─ web.php                          ← teacher + admin + student блок арилгасан
   ├─ student.php                      ← ШИНЭ
   ├─ teacher.php                      ← teacher-refactor-аас
   └─ admin.php                        ← admin-refactor-аас
```

---

## 🚀 Суулгах заавар (5 алхам)

### 1️⃣  Файлуудыг хуулах

```bash
cp -r student-refactor/* /path/to/your/codecraft/
```

⚠️ **Орлуулагдах** файлууд:
- `resources/views/layouts/app.blade.php`
- `routes/web.php`

✅ **Устгах** файлууд:
- `app/Http/Controllers/ProfileController.php` (хуучин)
- `app/Http/Controllers/NotificationController.php` (хуучин)
- `resources/views/profile/edit.blade.php` (745 мөр, орлуулагдсан)
- `resources/views/student/classrooms.blade.php` (`student/classrooms/index.blade.php` руу нүүсэн)

### 2️⃣  Migration ажиллуулах

```bash
php artisan migrate
```

`users` хүснэгтэд (хэрэв байхгүй бол) дараах багана нэмэгдэнэ:
- `notification_preferences` (JSON)
- `theme_preference` (light/dark)
- `locale` (mn/en)
- `sound_enabled` (boolean)
- `bio`, `phone`

`notifications` хүснэгтэд `(notifiable_id, read_at)` дээр index нэмэгдэнэ — unread count хурдан query.

### 3️⃣  Layout-д нэмэлт

`resources/views/layouts/app.blade.php` файлд `<x-inbox-bell />` component нь:
```blade
<x-inbox-bell />
```
автоматаар render хийгдэнэ. Layout-ын топ-бар-д аль хэдийн бичигдсэн.

### 4️⃣  User model тохиргоо

Хэрэв teacher-refactor-аас `HasNotificationPreferences` trait нэмэгдээгүй бол `app/Models/User.php`-д:

```php
protected $casts = [
    // ...
    'notification_preferences' => 'array',
];
```

### 5️⃣  Кэш цэвэрлэх

```bash
php artisan view:clear
php artisan route:clear
php artisan config:clear
```

---

## ✨ Шинэ боломжууд

### 🗂️ Бүтэн `/notifications` хуудас
- 6 категори: Урилга, Шалгалт, Зарлал, Амжилт, Систем, Бүгд
- Status filter: уншсан / уншаагүй / бүгд
- Pagination (25 мөр)
- Тус мэдэгдэл дээр quick-action (урилга → Зөвшөөрөх/Татгалзах)
- Тус мэдэгдлийг устгах боломжтой

### 🔔 Сайжруулсан notification bell
- Кэшлэгдсэн unread count (60 сек) — render performance
- Бүх мэдэгдэл icon + категори өнгөөр харагдана
- Click хийсэн үед background-аар "уншсан" гэж тэмдэглэгдэнэ
- Footer-д "Бүгдийг харах →" линк

### 🏫 Анги хуудас
- **Deadline ойртсон шалгалтууд топд highlight** (72 цагт)
- 6 цагт үлдсэн нь яаралтай улаан өнгөтэй
- Урилгуудыг нэгдсэн "Ирсэн урилгууд" блокт нэг хуудсанд
- Анги тус бүрд шалгалтын төлөв (өгсөн/өгөөгүй) + deadline
- Кодоор нэгдэх форм илүү тод (font-size:20px, letter-spacing:6px)

### 👤 Profile (6 tab)
- **📊 Тойм** — KPI cards (7 ширхэг), 14-хоногийн идэвх, сэдэвээр дундаж, шилдэг 5 тест
- **📋 Тестийн түүх** — бүх тест жагсаалт (өмнө profile дотор байсан)
- **🔄 Буруу асуулт** — тус асуултанд тайлбар, зөв хариулт highlight
- **✏️ Засах** — нэр, имэйл, утас, сургууль, анги, exam_date, namтар (avatar upload-той)
- **🔒 Аюулгүй байдал** — нууц үг солих, бүртгэл устгах, аюулгүй байдлын зөвлөмж
- **⚙️ Тохиргоо** — 6 notification preference toggle, theme, locale, дуу

### 🔔 Notification preferences (6 toggle)
- 🔔 Систем доторх мэдэгдэл
- 📧 Бүх имэйл мэдэгдэл
- ✉️ Ангид урих имэйл
- ⏰ Шалгалтын сануулга
- 📢 Багшийн зарлал
- 🏆 Амжилт, badge

### 🎨 Theme + locale preference
- Хэрэглэгчийн DB-д хадгалагдсан theme (`light` / `dark`) — бусад device дээр тогтворжино
- Хэлний сонголт (`mn` / `en`)

---

## ⚡ Performance сайжруулалт

- **Unread count** — 60 секунд кэшлэгдсэн (өмнө render тутамд DB query явсан)
- **Profile overview stats** — 5 минут кэш
- **Subject breakdown** — 5 минут кэш
- **notifications table** — `(notifiable_id, read_at)` дээр шинэ index

---

## 🔄 Route нэрсийн өөрчлөлт

| Хуучин | Шинэ |
|---|---|
| `profile.edit` | `profile.show` (нийтлэг overview) + `profile.edit` (form) |
| `notifications.read` | `notifications.read` (хадгалсан) |
| `notifications.read-all` | `notifications.read-all` (хадгалсан) |

**Шинэ route-ууд:**
- `profile.history`, `profile.wrong`
- `profile.security`, `profile.password`
- `profile.preferences`, `profile.preferences.update`
- `notifications.index`, `notifications.destroy`, `notifications.recent`

---

## ⚠️ Анхааруулга

1. **profile.edit нэр нь** өмнө "main profile" утгаар хэрэглэгдэж байсан. Одоо
   `profile.show` нь главный overview. `profile.edit` нь зөвхөн form. Linkүүдээ
   шалгана.

2. **Хуучин ProfileController/NotificationController** (root namespace) хэвээрээ
   үлдвэл route mismatch болж болзошгүй. Бид Student namespace-руу шилжүүлсэн
   ба `web.php` дотор admin/teacher/student блокыг require хийсэн.

3. **`<x-inbox-bell />`-ийн JS** нь `@push('scripts')`-аар явдаг. Layout-д
   `@stack('scripts')` байх ёстой (одоогийн app.blade.php-д байгаа).

4. **`notifications` хүснэгт** Laravel-ийн default-той ижил, гэвч classroom_*
   гэх мэт custom type ашигладаг. Шинэ category функцууд нь тус type-аас
   автоматаар category тогтооно (`StudentInboxService::categoryFor()`).

5. **localStorage dark mode** хэвээр ажиллана — хэрэглэгч profile-д theme
   тохируулаагүй үед fallback болно.
