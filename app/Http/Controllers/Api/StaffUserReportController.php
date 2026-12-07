<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StaffUserIndexRequest;
use App\Http\Requests\Api\UserReportIndexRequest;
use App\Http\Resources\Api\StaffUserResource;
use App\Http\Resources\Api\UserReportResource;
use App\Models\User;
use App\Models\UserReport;
use App\Support\JalaliDate;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group(
    name: 'گزارش‌های تخلف کاربران (کارکنان)',
    description: <<<'MARKDOWN'
این گروه مخصوص کارکنان دارای مجوز `user_reports.view` است. ابتدا با `POST /api/login` توکن بگیرید و آن را با `Authorization: Bearer <token>` بفرستید. مدیر کل به همهٔ مسیرها دسترسی دارد؛ بقیهٔ کارکنان فقط با مجوز گفته‌شده. دانشجو نیز فقط گزارش‌های خودش را از دو مسیر مشخصات و فهرست گزارش‌ها می‌تواند بخواند.

ترتیب پیشنهادی: جست‌وجوی دانشجو با `GET /api/staff/users?q=...`، دریافت مشخصات و آمار با `GET /api/staff/users/{user}` و دریافت فهرست گزارش‌ها با `GET /api/staff/users/{user}/reports`.
MARKDOWN,
    weight: 6,
)]
class StaffUserReportController extends Controller
{
    /** جست‌وجوی دانشجو با نام، نام خانوادگی یا شمارهٔ دانشجویی؛ حداکثر ۲۰ نتیجه. */
    public function users(StaffUserIndexRequest $request): AnonymousResourceCollection
    {
        $search = $request->validated('q');

        return StaffUserResource::collection(
            User::query()
                ->where('role', 'student')
                ->where(function (Builder $query) use ($search): void {
                    $query->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%");
                })
                ->withCount(['reportsReceived as reports_count'])
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->limit(20)
                ->get()
        );
    }

    /** مشخصات دانشجو به‌همراه آمار کامل گزارش‌های تخلف او. */
    public function showUser(User $user): JsonResponse
    {
        $this->authorizeAccess($user);
        $this->ensureStudent($user);
        $user->loadCount(['reportsReceived as reports_count']);

        $counts = UserReport::query()
            ->where('user_id', $user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = ['total' => (int) $counts->sum()];

        foreach (array_keys(UserReport::STATUSES) as $status) {
            $stats[$status] = (int) ($counts[$status] ?? 0);
        }

        $stats['last_report_at'] = JalaliDate::format(
            UserReport::query()->where('user_id', $user->id)->latest()->value('created_at')
        );

        return response()->json([
            'data' => new StaffUserResource($user),
            'report_stats' => $stats,
        ]);
    }

    /** فهرست صفحه‌بندی‌شدهٔ گزارش‌های یک دانشجو با فیلترهای اختیاری، از جدید به قدیم. */
    public function reports(UserReportIndexRequest $request, User $user): AnonymousResourceCollection
    {
        $this->authorizeAccess($user);
        $this->ensureStudent($user);

        $query = UserReport::query()
            ->where('user_id', $user->id)
            ->with([
                'reporter:id,first_name,last_name,student_number',
                'reviewer:id,first_name,last_name',
            ])
            ->latest()
            ->orderByDesc('id');

        foreach (['status', 'category', 'location'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->validated($filter));
            }
        }

        return UserReportResource::collection($query->paginate(20)->withQueryString());
    }

    private function authorizeAccess(User $targetUser): void
    {
        $actor = request()->user();

        abort_unless($actor !== null, 401);

        if ($actor->getKey() === $targetUser->getKey()) {
            return;
        }

        abort_unless($actor->can('user_reports.view'), 403);
    }

    private function ensureStudent(User $user): void
    {
        abort_unless($user->role === 'student', 404);
    }
}
