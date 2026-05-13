<?php

namespace App\Traits;

use App\Models\AdminPermission;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * User model-д нэмж хэрэглэгдэх trait — админы нарийвчилсан эрхүүд.
 *
 * Хэрэглэх:
 *   class User extends Authenticatable {
 *       use HasAdminPermissions;
 *   }
 */
trait HasAdminPermissions
{
    public function permissions(): HasMany
    {
        return $this->hasMany(AdminPermission::class);
    }

    /**
     * Тодорхой эрх байгаа эсэхийг шалгах.
     * Super admin бол бүх эрх автоматаар true.
     * Super admin биш ердийн admin role нь үндсэн эрхтэй гэж үзнэ (back-compat).
     */
    public function hasPermission(string $permission): bool
    {
        if (!$this->isAdmin()) return false;
        if ($this->is_super_admin ?? false) return true;

        // Хэрвээ admin_permissions хүснэгтэд тусгайлан тэмдэглэсэн эрх байвал зөвхөн тэр эрхүүд хэрэгтэй.
        // Хоосон бол үндсэн admin (бүх эрхтэй гэж үзнэ — back-compat).
        $cached = cache()->remember(
            "user_perms_{$this->id}",
            now()->addMinutes(10),
            fn () => $this->permissions()->pluck('permission')->all()
        );

        if (empty($cached)) return true;

        return in_array($permission, $cached, true);
    }

    public function grantPermission(string $permission, ?int $grantedBy = null): void
    {
        AdminPermission::firstOrCreate(
            ['user_id' => $this->id, 'permission' => $permission],
            ['granted_by' => $grantedBy ?? auth()->id()]
        );
        cache()->forget("user_perms_{$this->id}");
    }

    public function revokePermission(string $permission): void
    {
        $this->permissions()->where('permission', $permission)->delete();
        cache()->forget("user_perms_{$this->id}");
    }

    public function syncPermissions(array $permissions, ?int $grantedBy = null): void
    {
        $this->permissions()->delete();
        foreach ($permissions as $p) {
            if (array_key_exists($p, AdminPermission::ALL)) {
                $this->grantPermission($p, $grantedBy);
            }
        }
        cache()->forget("user_perms_{$this->id}");
    }
}
