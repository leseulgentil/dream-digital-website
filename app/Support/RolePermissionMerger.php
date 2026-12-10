<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute ou retire des permissions dans les profils de rôles existants
 * (utilisé par les migrations qui créent de nouveaux modules admin).
 */
class RolePermissionMerger
{
    /**
     * @param  array<string, list<string>>  $permissionsByRole
     */
    public static function merge(array $permissionsByRole): void
    {
        if (! Schema::hasTable('role_profiles')) {
            return;
        }

        foreach ($permissionsByRole as $role => $toAdd) {
            $profile = DB::table('role_profiles')->where('role', $role)->first();

            if (! $profile) {
                continue;
            }

            $permissions = self::decode($profile->permissions);
            $merged = array_values(array_unique([...$permissions, ...$toAdd]));

            if ($merged !== $permissions) {
                DB::table('role_profiles')->where('id', $profile->id)->update([
                    'permissions' => json_encode($merged),
                    'updated_at' => now(),
                ]);
            }
        }
        RequestMemo::forget(\App\Models\RoleProfile::MEMO_PREFIX);
    }

    /**
     * @param  list<string>  $permissions
     */
    public static function remove(array $permissions): void
    {
        if (! Schema::hasTable('role_profiles')) {
            return;
        }

        DB::table('role_profiles')->orderBy('id')->each(function (object $profile) use ($permissions): void {
            DB::table('role_profiles')->where('id', $profile->id)->update([
                'permissions' => json_encode(array_values(array_diff(self::decode($profile->permissions), $permissions))),
                'updated_at' => now(),
            ]);
        });
        RequestMemo::forget(\App\Models\RoleProfile::MEMO_PREFIX);
    }

    /**
     * @return list<string>
     */
    private static function decode(?string $permissions): array
    {
        $decoded = json_decode($permissions ?: '[]', true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }
}
