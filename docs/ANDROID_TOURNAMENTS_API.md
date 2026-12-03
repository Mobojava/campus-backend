# API مسابقات برای اپ اندروید — فاز الف و ب (ثبت تیم، برنامهٔ بازی‌ها، نتیجه و رده‌بندی)

این سند قرارداد کامل فاز الف و ب ماژول «مسابقات» را برای کلاینت اندروید توصیف می‌کند: مشاهدهٔ مسابقات، ساخت تیم، دعوت عضو، پذیرش/رد دعوت، ارسال به بررسی، ویرایش، انصراف، مشاهدهٔ وضعیت تأیید، برنامهٔ بازی‌ها، نتایج و رده‌بندی. پرداخت و آپلود مدرک در این ماژول وجود ندارد. بخش «فاز ب» در انتهای سند آمده است.

- پیشوند مسیرها: `/api`
- احراز هویت: `Authorization: Bearer <TOKEN>` روی همهٔ مسیرها
- فقط کاربران فعال (`status = active`) مجازند
- همهٔ زمان‌ها ISO‑8601 با منطقهٔ زمانی هستند؛ منطقهٔ رسمی سامانه `Asia/Tehran` است

## قواعد زمان و تایمر

هیچ‌گاهی برای محاسبهٔ مهلت ثبت‌نام به ساعت دستگاه تکیه نکنید. هر پاسخ مسابقه و تیم دو فیلد `server_time` و `timezone` دارد. اختلاف ساعت سرور با دستگاه را یک‌بار حساب کنید و شمارش معکوس را با آن تنظیم کنید:

```
offset = server_time - device_now
remaining = registration_closes_at - (device_now + offset)
```

- `registration_status` از سمت سرور محاسبه می‌شود و مرجع است: `not_started` / `open` / `closed`.
- وقتی `remaining <= 0` تایمر را متوقف کنید و دکمه‌های ثبت/ویرایش را غیرفعال کنید.
- ثبت‌نام فقط وقتی باز است که `registration_status == "open"` باشد؛ بستن مهلت یعنی همهٔ عملیات سرگروه (ساخت، ویرایش، دعوت، حذف عضو، ارسال، انصراف، پذیرش دعوت) با خطای 422 رد می‌شود.

## داده‌های نمونه

در نمونه‌های زیر از دادهٔ ساختگی استفاده شده است؛ شمارهٔ دانشجویی و کد ملی واقعی نیستند.

```bash
BASE=https://campus.example.ir/api
TOKEN=eyJ0eXAiOiJKV1QiLCJhbGciOi...
```

## فهرست Endpointها

| متد | مسیر | توضیح |
| --- | --- | --- |
| GET | `/tournaments` | فهرست مسابقات منتشرشده + تیم من در هر مسابقه |
| GET | `/tournaments/{id}` | جزئیات یک مسابقه |
| POST | `/tournaments/{id}/teams` | ساخت تیم (وضعیت اولیه: پیش‌نویس) |
| GET | `/my/teams` | تیم‌های من (سرگروهی یا عضویت) |
| GET | `/my/team-invitations` | دعوت‌های در انتظار پاسخ |
| GET | `/teams/{id}` | جزئیات تیم (فقط سرگروه/اعضا) |
| PATCH | `/teams/{id}` | تغییر نام تیم توسط سرگروه |
| POST | `/teams/{id}/submit` | ارسال تیم به صف بررسی |
| POST | `/teams/{id}/withdraw` | انصراف کل تیم |
| POST | `/teams/{id}/members` | دعوت عضو جدید با شمارهٔ دانشجویی |
| DELETE | `/teams/{id}/members/{member}` | حذف عضو با دلیل |
| POST | `/team-members/{member}/accept` | پذیرش دعوت |
| POST | `/team-members/{member}/decline` | رد دعوت |
| GET | `/tournaments/{id}/matches` | برنامهٔ بازی‌های مسابقه (فاز ب) |
| GET | `/tournaments/{id}/standings` | جدول رده‌بندی لیگ (فاز ب) |
| GET | `/tournaments/{id}/bracket` | جدول حذفی (فاز ب) |
| GET | `/my/matches` | بازی‌های تیم‌های من، نزدیک‌ترین اول (فاز ب) |

### ۱) فهرست مسابقات

```bash
curl -s "$BASE/tournaments" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

```json
{
  "data": [
    {
      "id": 7,
      "name": "جام فوتسال دانشجویی",
      "sport": { "id": 2, "name": "فوتسال" },
      "gender": "male",
      "gender_label": "برادران",
      "description": "مسابقات سالن شمارهٔ ۱",
      "status": "registration_open",
      "status_label": "ثبت‌نام باز",
      "registration_status": "open",
      "registration_status_label": "باز",
      "registration_opens_at": "2026-11-27T08:00:00+03:30",
      "registration_closes_at": "2026-12-11T23:59:59+03:30",
      "starts_at": "2026-12-14T09:00:00+03:30",
      "ends_at": "2026-12-17T18:00:00+03:30",
      "min_members": 2,
      "max_members": 5,
      "max_teams": 8,
      "rules": "حداقل ۲ و حداکثر ۵ نفر؛ یک نفر فقط در یک تیم.",
      "teams_count": 3,
      "my_team": {
        "id": 12,
        "tournament_id": 7,
        "name": "شیرهای نیشابور",
        "status": "draft",
        "status_label": "پیش‌نویس",
        "role": "captain",
        "active_members": 1,
        "created_at": "2026-12-03T21:30:00+03:30"
      },
      "server_time": "2026-12-04T10:15:00+03:30",
      "timezone": "Asia/Tehran"
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 15, "total": 1 }
}
```

مسابقات `draft` هرگز در این فهرست و در `GET /tournaments/{id}` برنمی‌گردند.

### ۲) ساخت تیم

```bash
curl -s -X POST "$BASE/tournaments/7/teams" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "شیرهای نیشابور",
    "member_student_numbers": ["14030002", "14030003"]
  }'
```

پاسخ 201 (TeamResource):

```json
{
  "data": {
    "id": 12,
    "name": "شیرهای نیشابور",
    "status": "draft",
    "status_label": "پیش‌نویس",
    "admin_note": null,
    "submitted_at": null,
    "reviewed_at": null,
    "tournament": {
      "id": 7,
      "name": "جام فوتسال دانشجویی",
      "status": "registration_open",
      "registration_status": "open",
      "registration_closes_at": "2026-12-11T23:59:59+03:30",
      "min_members": 2,
      "max_members": 5
    },
    "role": "captain",
    "members": [
      { "id": 40, "role": "captain", "role_label": "سرگروه", "status": "active", "status_label": "فعال", "is_captain": true, "name": "محمد ر.", "student_number": "140****01" },
      { "id": 41, "role": "member", "role_label": "عضو", "status": "invited", "status_label": "دعوت‌شده", "is_captain": false, "name": "علی ک.", "student_number": "140****02" }
    ],
    "events": [],
    "capabilities": {
      "can_edit": true,
      "can_submit": true,
      "can_withdraw": true,
      "can_manage_members": true
    },
    "active_members": 1,
    "server_time": "2026-12-04T10:15:00+03:30",
    "timezone": "Asia/Tehran"
  }
}
```

- نام تیم یکتا و حداکثر ۶۰ نویسه است (فاصله، «ی/ي» و «ک/ك» یکسان‌سازی می‌شوند).
- شمارهٔ سرگروه را در فهرست اعضا نگذارید.
- اعضای دعوت‌شده تا زمان پذیرش در `active_members` شمرده نمی‌شوند.
- همهٔ نام‌ها و شماره‌های دانشجویی در پاسخ‌ها ماسک می‌شوند؛ کد ملی و تلفن هرگز برنمی‌گردد.

### ۳) ارسال، انصراف و ویرایش

```bash
curl -s -X POST "$BASE/teams/12/submit" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
curl -s -X POST "$BASE/teams/12/withdraw" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
curl -s -X PATCH "$BASE/teams/12" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name": "شیرهای نیشابور طلایی"}'
```

- `submit` فقط از وضعیت `draft` یا `needs_changes` و با `active_members >= min_members` مجاز است؛ نتیجه `pending` است.
- `withdraw` تیم را `withdrawn` می‌کند و دیگر قابل ارسال نیست.
- ویرایش نام یک تیم `approved` یا `needs_changes` آن را به `pending` برمی‌گرداند.
- تغییر نام فقط برای سرگروه و فقط در بازهٔ ثبت‌نام مجاز است.

### ۴) مدیریت اعضا

```bash
curl -s -X POST "$BASE/teams/12/members" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"student_number": "14030004"}'

curl -s -X DELETE "$BASE/teams/12/members/41" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"reason": "عدم هماهنگی برای حضور"}'
```

- یک دانشجو هم‌زمان فقط در یک تیم همان مسابقه می‌تواند فعال یا دعوت‌شده باشد.
- حذف عضو نیازمند دلیل است؛ سرگروه قابل حذف نیست و فقط انصراف کل تیم ممکن است.
- حذف عضو توسط سرگروه، تیم تأییدشده را به `pending` برمی‌گرداند.

### ۵) دعوت‌ها

```bash
curl -s "$BASE/my/team-invitations" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

```json
{
  "data": [
    {
      "id": 41,
      "status": "invited",
      "status_label": "دعوت‌شده",
      "team": {
        "id": 12,
        "name": "شیرهای نیشابور",
        "status": "draft",
        "status_label": "پیش‌نویس"
      },
      "tournament": {
        "id": 7,
        "name": "جام فوتسال دانشجویی",
        "registration_status": "open",
        "registration_closes_at": "2026-12-11T23:59:59+03:30"
      },
      "created_at": "2026-12-03T21:30:00+03:30"
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 15, "total": 1 }
}
```

```bash
curl -s -X POST "$BASE/team-members/41/accept" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
curl -s -X POST "$BASE/team-members/41/decline" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

- فقط صاحب دعوت (همان کاربر) می‌تواند پاسخ دهد؛ در غیر این صورت 404.
- پذیرش/رد فقط در بازهٔ ثبت‌نام مجاز است.
- رد دعوت جای عضو را آزاد می‌کند و اعلان «رد دعوت تیم» برای سرگروه می‌فرستد.

### ۶) تیم‌های من و جزئیات تیم

```bash
curl -s "$BASE/my/teams" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
curl -s "$BASE/teams/12" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

- `GET /teams/{id}` فقط برای سرگروه یا اعضای فعال/دعوت‌شده مجاز است؛ بقیه 404 می‌گیرند.
- عملیات مدیریتی برای غیرسرگروه 403 است.

## برچسب‌های فارسی enumها

### وضعیت مسابقه (`status`)

| مقدار | برچسب |
| --- | --- |
| `draft` | پیش‌نویس |
| `registration_open` | ثبت‌نام باز |
| `registration_closed` | ثبت‌نام بسته |
| `in_progress` | در حال برگزاری |
| `finished` | پایان‌یافته |
| `cancelled` | لغوشده |

### وضعیت ثبت‌نام (`registration_status`)

| مقدار | برچسب |
| --- | --- |
| `not_started` | شروع نشده |
| `open` | باز |
| `closed` | بسته |

### وضعیت تیم (`status`)

| مقدار | برچسب |
| --- | --- |
| `draft` | پیش‌نویس |
| `pending` | در انتظار بررسی |
| `needs_changes` | نیاز به اصلاح |
| `approved` | تأییدشده |
| `rejected` | ردشده |
| `withdrawn` | انصراف‌داده |

### نقش و وضعیت عضو

| فیلد | مقدار | برچسب |
| --- | --- | --- |
| `role` | `captain` | سرگروه |
| `role` | `member` | عضو |
| `status` | `invited` | دعوت‌شده |
| `status` | `active` | فعال |
| `status` | `declined` | رد دعوت |
| `status` | `removed` | حذف‌شده |

### نوع رویداد تیم (`events[].type`)

| مقدار | برچسب |
| --- | --- |
| `created` | ایجاد تیم |
| `submitted` | ارسال به بررسی |
| `edited` | ویرایش تیم |
| `member_invited` | دعوت عضو |
| `member_accepted` | پذیرش دعوت |
| `member_declined` | رد دعوت |
| `member_removed` | حذف عضو |
| `changes_requested` | درخواست اصلاح |
| `approved` | تأیید تیم |
| `rejected` | رد تیم |
| `withdrawn` | انصراف تیم |

## خطاها

همهٔ خطاها بدنهٔ استاندارد لاراول دارند:

```json
{
  "message": "در حال حاضر ثبت‌نام این مسابقه باز نیست.",
  "errors": {
    "team": ["در حال حاضر ثبت‌نام این مسابقه باز نیست."]
  }
}
```

| وضعیت | معنا | نمونه پیام |
| --- | --- | --- |
| 422 | نقض قاعدهٔ دامنه/اعتبارسنجی | «شما شرایط ثبت‌نام در این مسابقه را ندارید.» |
| 422 | مهلت بسته | «در حال حاضر ثبت‌نام این مسابقه باز نیست.» |
| 422 | نام تکراری | «نام «...» در این مسابقه قبلاً ثبت شده است.» |
| 422 | عضو در تیم دیگر | «این دانشجو در تیم دیگری از همین مسابقه عضو یا دعوت‌شده است.» |
| 422 | سقف اعضا | «تعداد اعضای دعوت‌شده و فعال تیم به سقف مجاز (۵ نفر) رسیده است.» |
| 422 | سقف تیم‌ها | «ظرفیت تیم‌های این مسابقه تکمیل شده است.» |
| 422 | حداقل عضو | «برای ارسال به بررسی، تعداد اعضای فعال باید دست‌کم ۲ نفر باشد.» |
| 422 | حذف سرگروه | «سرگروه را نمی‌توان حذف کرد؛ فقط امکان انصراف کل تیم وجود دارد.» |
| 422 | دلیل خالی | «دلیل حذف عضو الزامی است.» |
| 403 | غیرسرگروه | «فقط سرگروه تیم به این عملیات دسترسی دارد.» |
| 404 | تیم نامرئی/مسابقهٔ پیش‌نویس | — |
| 401 | توکن نامعتبر | — |
| 429 | محدودیت نرخ | `team-actions` 30 درخواست در دقیقه، `tournaments` 60 درخواست در دقیقه |

## مدل‌های Kotlin

```kotlin
data class Envelope<T>(val data: T)

data class TournamentDto(
    val id: Long,
    val name: String,
    val sport: SportDto?,
    val gender: String,
    val genderLabel: String,
    val description: String?,
    val status: String,
    val statusLabel: String,
    val registrationStatus: String,
    val registrationStatusLabel: String,
    val registrationOpensAt: String?,
    val registrationClosesAt: String?,
    val startsAt: String?,
    val endsAt: String?,
    val minMembers: Int,
    val maxMembers: Int,
    val maxTeams: Int?,
    val rules: String?,
    val teamsCount: Int,
    val myTeam: TeamSummaryDto?,
    val serverTime: String,
    val timezone: String,
)

data class SportDto(val id: Long, val name: String)

data class TeamSummaryDto(
    val id: Long,
    val tournamentId: Long,
    val name: String,
    val status: String,
    val statusLabel: String,
    val role: String,
    val activeMembers: Int,
    val createdAt: String?,
)

data class TeamDto(
    val id: Long,
    val name: String,
    val status: String,
    val statusLabel: String,
    val adminNote: String?,
    val submittedAt: String?,
    val reviewedAt: String?,
    val tournament: TeamTournamentDto?,
    val role: String,
    val members: List<TeamMemberDto>,
    val events: List<TeamEventDto>,
    val capabilities: TeamCapabilitiesDto,
    val activeMembers: Int,
    val serverTime: String,
    val timezone: String,
)

data class TeamTournamentDto(
    val id: Long?,
    val name: String?,
    val status: String?,
    val registrationStatus: String?,
    val registrationClosesAt: String?,
    val minMembers: Int?,
    val maxMembers: Int?,
)

data class TeamMemberDto(
    val id: Long,
    val role: String,
    val roleLabel: String,
    val status: String,
    val statusLabel: String,
    val isCaptain: Boolean,
    val name: String,
    val studentNumber: String,
)

data class TeamEventDto(
    val id: Long,
    val type: String,
    val typeLabel: String,
    val note: String?,
    val actor: String,
    val data: Map<String, Any>?,
    val createdAt: String?,
)

data class TeamCapabilitiesDto(
    val canEdit: Boolean,
    val canSubmit: Boolean,
    val canWithdraw: Boolean,
    val canManageMembers: Boolean,
)

data class TeamInvitationDto(
    val id: Long,
    val status: String,
    val statusLabel: String,
    val team: InvitationTeamDto?,
    val tournament: InvitationTournamentDto?,
    val createdAt: String?,
)

data class InvitationTeamDto(
    val id: Long?,
    val name: String?,
    val status: String?,
    val statusLabel: String?,
)

data class InvitationTournamentDto(
    val id: Long?,
    val name: String?,
    val registrationStatus: String?,
    val registrationClosesAt: String?,
)

data class CreateTeamRequest(
    val name: String,
    val memberStudentNumbers: List<String>,
)

data class AddMemberRequest(val studentNumber: String)

data class RemoveMemberRequest(val reason: String)
```

> اگر از Gson استفاده می‌کنید، فیلدهای snake_case را با `@SerializedName("server_time")` و مشابه آن نگاشت کنید یا `FieldNamingPolicy.LOWER_CASE_WITH_UNDERSCORES` را فعال کنید.

## نمونهٔ محاسبهٔ تایمر در Kotlin

```kotlin
import java.time.Duration
import java.time.Instant
import java.time.OffsetDateTime

data class ServerClock(val offset: Duration) {
    fun now(deviceNow: Instant): Instant = deviceNow.plus(offset)

    companion object {
        fun from(serverTime: String, deviceNow: Instant = Instant.now()): ServerClock {
            val server = OffsetDateTime.parse(serverTime).toInstant()
            return ServerClock(Duration.between(deviceNow, server))
        }
    }
}

fun remainingUntil(closesAt: String, clock: ServerClock, deviceNow: Instant = Instant.now()): Duration =
    Duration.between(clock.now(deviceNow), OffsetDateTime.parse(closesAt).toInstant())
```

- پیش از هر درخواست تیم، `server_time` پاسخ قبلی را تازه کنید.
- با `remaining.isNegative` یا `remaining.isZero` دکمه‌ها را ببندید و پیام «مهلت ثبت‌نام به پایان رسیده است» نشان دهید.

## نکات امنیتی و حریم خصوصی

- کد ملی، شمارهٔ تلفن، ایمیل و شمارهٔ کامل دانشجویی در هیچ پاسخ مسابقاتی برنمی‌گردد.
- فهرست اعضا و رویدادها فقط برای سرگروه/اعضا قابل مشاهده است؛ در صورت دریافت 404، صفحه را ببندید.
- دلیل رد یا درخواست اصلاح در اعلان‌ها ارسال نمی‌شود؛ متن کامل فقط در `admin_note` تیم است.

## فرض‌های پیاده‌سازی

- وضعیت `draft` به فهرست وضعیت‌های تیم اضافه شده تا تیم ناتمام از صف بررسی جدا بماند.
- حداقل/حداکثر اعضا شامل سرگروه است.
- انصراف و پذیرش/رد دعوت فقط داخل بازهٔ ثبت‌نام مجاز است.
- مدیر پنل می‌تواند بدون محدودیت مهلت، عضو اضافه یا نام تیم را اصلاح کند.

---

# فاز ب: برنامهٔ بازی‌ها، ثبت نتیجه و رده‌بندی

همهٔ مسیرهای این فاز فقط‌خواندنی‌اند و برای دانشجوی احراز هویت‌شده در دسترس‌اند. مسابقه‌های `draft` با 404 پنهان می‌شوند و برنامه فقط از تیم‌های `approved` ساخته می‌شود. ثبت/ویرایش نتیجه و ساخت برنامه فقط در پنل مدیر انجام می‌شود.

## Endpointهای فاز ب

| متد | مسیر | توضیح |
| --- | --- | --- |
| GET | `/tournaments/{id}/matches` | فهرست بازی‌ها؛ فیلتر اختیاری `round` (شمارهٔ دور) و `team` (شناسهٔ تیم)؛ صفحه‌بندی ۵۰تایی |
| GET | `/tournaments/{id}/standings` | رده‌بندی لیگ؛ فقط برای `format = league` |
| GET | `/tournaments/{id}/bracket` | دورهای جدول حذفی؛ فقط برای `format = knockout` |
| GET | `/my/matches` | بازی‌های تیم‌های من (سرگروه/عضو)، به ترتیب نزدیک‌ترین زمان |

نمونهٔ فهرست بازی‌ها:

```bash
curl -s "$BASE/tournaments/7/matches?round=1&team=11" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

```json
{
  "data": [
    {
      "id": 51,
      "tournament_id": 7,
      "tournament_name": "فوتسال جام دانشجویی",
      "round": 1,
      "round_label": "دور 1",
      "status": "scheduled",
      "status_label": "برنامه‌ریزی‌شده",
      "scheduled_at": "2026-12-10T18:30:00+03:30",
      "timezone": "Asia/Tehran",
      "venue": null,
      "hall": { "id": 3, "name": "سالن مرکزی" },
      "team_a": { "id": 11, "name": "شیرهای نیشابور" },
      "team_b": { "id": 12, "name": "عقاب‌های شرق" },
      "score_a": null,
      "score_b": null,
      "winner_team_id": null,
      "notes": null,
      "next_match_id": 60
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 50, "total": 1 }
}
```

نمونهٔ رده‌بندی لیگ:

```bash
curl -s "$BASE/tournaments/7/standings" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

```json
{
  "data": [
    {
      "rank": 1,
      "team_id": 11,
      "team_name": "شیرهای نیشابور",
      "played": 3,
      "won": 2,
      "drawn": 1,
      "lost": 0,
      "scored": 5,
      "conceded": 1,
      "difference": 4,
      "points": 7
    }
  ],
  "tournament_id": 7,
  "format": "league"
}
```

- فقط بازی‌های `finished` با هر دو تیم و هر دو امتیاز در محاسبه می‌آیند.
- ترتیب رده‌بندی: امتیاز، تفاضل، زده، سپس نام تیم (صعودی).
- امتیازها از تنظیمات مسابقه می‌آید (`points_win` پیش‌فرض ۳، `points_draw` پیش‌فرض ۱، `points_loss` پیش‌فرض ۰).

نمونهٔ جدول حذفی:

```bash
curl -s "$BASE/tournaments/8/bracket" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

```json
{
  "data": [
    {
      "round": 1,
      "round_label": "یک‌چهارم نهایی",
      "matches": [
        {
          "id": 51,
          "round": 1,
          "round_label": "یک‌چهارم نهایی",
          "status": "finished",
          "team_a": { "id": 11, "name": "شیرهای نیشابور" },
          "team_b": null,
          "score_a": null,
          "score_b": null,
          "winner_team_id": 11,
          "next_match_id": 55
        }
      ]
    }
  ],
  "tournament_id": 8,
  "format": "knockout"
}
```

- بازی «استراحت» (bye) به‌صورت بازی `finished` با یک تیم `null`، `winner_team_id` مقداردار و بدون امتیاز ذخیره می‌شود؛ در UI «استراحت» نمایش دهید.
- در حذفی، برنده به‌صورت خودکار در `next_match_id`/`next_slot` بازی بعد قرار می‌گیرد.

نمونهٔ بازی‌های من:

```bash
curl -s "$BASE/my/matches" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

ترتیب: نزدیک‌ترین زمان برگزاری (گذشته یا آینده) اول؛ بازی‌های بدون زمان در انتها. هر آیتم ساختار یکسان با فهرست بازی‌ها دارد.

## برچسب‌های فارسی فاز ب

### قالب مسابقه (`format`)

| مقدار | برچسب |
| --- | --- |
| `league` | لیگ (همه با همه) |
| `knockout` | حذفی (جدولی) |

### وضعیت بازی (`status`)

| مقدار | برچسب |
| --- | --- |
| `scheduled` | برنامه‌ریزی‌شده |
| `in_progress` | در حال برگزاری |
| `finished` | پایان‌یافته |
| `postponed` | به تعویق افتاده |
| `cancelled` | لغوشده |

### نوع اعلان‌های فاز ب

| مقدار | برچسب | داده |
| --- | --- | --- |
| `match_schedule_published` | انتشار برنامهٔ بازی‌ها | `tournament_id` |
| `match_time_changed` | تغییر زمان بازی | `tournament_id`, `match_id` |
| `match_result_recorded` | ثبت نتیجهٔ بازی | `tournament_id`, `match_id` |

اعلان‌ها برای اعضای فعال و سرگروه تیم‌های درگیر ارسال می‌شود و شامل اطلاعات خصوصی نیست.

## خطاهای فاز ب

| وضعیت | معنا | نمونه پیام |
| --- | --- | --- |
| 422 | درخواست رده‌بندی برای مسابقهٔ حذفی | «رده‌بندی فقط برای مسابقات لیگ قابل محاسبه است.» |
| 422 | درخواست جدول حذفی برای مسابقهٔ لیگ | «جدول حذفی فقط برای مسابقات حذفی قابل نمایش است.» |
| 404 | مسابقهٔ پیش‌نویس یا ناموجود | — |
| 401 | توکن نامعتبر | — |
| 429 | محدودیت نرخ | `tournaments` ۶۰ درخواست در دقیقه |

خطاهای ثبت نتیجه و ساخت برنامه فقط در پنل مدیر رخ می‌دهند: مساوی در حذفی، تیم غیرتأییدشده، بازی پایان‌یافته در حالت ویرایش زمان، و تغییر برنده وقتی بازی بعدی قبلاً نتیجه دارد.

## مدل‌های Kotlin فاز ب

```kotlin
data class TeamRefDto(val id: Long, val name: String)

data class HallRefDto(val id: Long, val name: String)

data class TournamentMatchDto(
    val id: Long,
    val tournamentId: Long,
    val tournamentName: String?,
    val round: Int,
    val roundLabel: String,
    val status: String,
    val statusLabel: String,
    val scheduledAt: String?,
    val timezone: String,
    val venue: String?,
    val hall: HallRefDto?,
    val teamA: TeamRefDto?,
    val teamB: TeamRefDto?,
    val scoreA: Int?,
    val scoreB: Int?,
    val winnerTeamId: Long?,
    val notes: String?,
    val nextMatchId: Long?,
)

data class StandingRowDto(
    val rank: Int,
    val teamId: Long,
    val teamName: String,
    val played: Int,
    val won: Int,
    val drawn: Int,
    val lost: Int,
    val scored: Int,
    val conceded: Int,
    val difference: Int,
    val points: Int,
)

data class BracketRoundDto(
    val round: Int,
    val roundLabel: String,
    val matches: List<TournamentMatchDto>,
)

data class StandingsEnvelope(
    val data: List<StandingRowDto>,
    val tournamentId: Long,
    val format: String,
)

data class BracketEnvelope(
    val data: List<BracketRoundDto>,
    val tournamentId: Long,
    val format: String,
)
```

`TournamentDto` فاز الف اکنون سه فیلد افزایشی هم دارد: `format`, `formatLabel`, `pointsWin`, `pointsDraw`, `pointsLoss`.

## فرض‌های فاز ب

- قرعه‌کشی «دستی» یعنی حفظ ترتیب ثبت تیم‌ها و امکان ویرایش تیم‌های دور نخست از پنل؛ قرعه‌کشی تصادفی با seed قابل تکرار بین پیش‌نمایش و ساخت است.
- مسدودسازی خودکار سانس سالن هنگام تعارض با رزرو دانشجویی پیاده نشده است؛ فقط هشدار و پیشنهاد مسدودسازی دستی نمایش داده می‌شود.
- بازی‌های استراحت در دور نخست حذفی بدون امتیاز و در وضعیت `finished` ذخیره می‌شوند و در اعلان نتیجه شمرده نمی‌شوند.
