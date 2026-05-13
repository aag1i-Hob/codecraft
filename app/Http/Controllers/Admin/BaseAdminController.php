<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLogger;

/**
 * Бүх админ controller-ийн үндсэн class.
 *
 * Өмнө нь method бүрд `$this->checkAdmin()` дуудаж байсныг
 * энэ class дотор constructor-аас middleware-ээ application болгож, 
 * мөн ActivityLogger-ийг inject хийнэ.
 *
 * Тусгай эрх шалгах: $this->requirePermission('manage_users');
 */
abstract class BaseAdminController extends Controller
{
    protected ActivityLogger $logger;

    public function __construct(ActivityLogger $logger)
    {
        $this->logger = $logger;

        // 'admin' middleware-ийг тойргийн хэмжээнд бүртгэсэн (routes/web.php)
        // тул энд давхардуулахгүй; зөвхөн нэмэлт зүйл хэрэгтэй бол энд нэмнэ.
    }

    /** Тодорхой эрх байгаа эсэхийг шалгах. Байхгүй бол 403. */
    protected function requirePermission(string $permission): void
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'hasPermission') || !$user->hasPermission($permission)) {
            abort(403, "'{$permission}' эрх шаардлагатай.");
        }
    }

    /** Богино alias — controller-ийн дотор log бичих. */
    protected function audit(string $action, $subject = null, array $properties = [], string $level = 'info')
    {
        return $this->logger->log($action, $subject, '', $properties, $level);
    }
}
