<?php

namespace App\Http\Controllers\Admin;

use App\Services\Admin\AdminStatsService;

/**
 * Админы үндсэн хянах самбар.
 * KPI карт, идэвхийн график, шилдэг суралцагчид, сүүлийн шалгалт.
 */
class DashboardController extends BaseAdminController
{
    public function index(AdminStatsService $stats)
    {
        return view('admin.dashboard', [
            'stats'          => $stats->dashboardStats(),
            'subjectStats'   => $stats->subjectStats(),
            'dailyActivity'  => $stats->dailyActivity(14),
            'topStudents'    => $stats->topStudents(5),
            'recentSessions' => $stats->recentSessions(10),
        ]);
    }

    /** Cache-ийг хүчээр цэвэрлэх (debug button). */
    public function refreshCache(AdminStatsService $stats)
    {
        $stats->flush();
        $this->audit('admin.cache_refreshed');
        return back()->with('success', 'Статистикийн кэш цэвэрлэгдлээ.');
    }
}
