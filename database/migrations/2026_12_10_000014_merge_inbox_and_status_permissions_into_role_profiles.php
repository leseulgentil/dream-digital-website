<?php

use App\Models\RoleProfile;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $newPermissions = [
        RoleProfile::PERMISSION_CONTACT_LEADS_MANAGE,
        RoleProfile::PERMISSION_DATA_DELETION_MANAGE,
        RoleProfile::PERMISSION_SERVICE_STATUS_MANAGE,
    ];

    public function up(): void
    {
        if (! Schema::hasTable('role_profiles')) {
            return;
        }

        foreach ($this->permissionsByRole() as $role => $permissionsToAdd) {
            $profile = DB::table('role_profiles')->where('role', $role)->first();

            if (! $profile) {
                continue;
            }

            $permissions = $this->decodePermissions($profile->permissions);
            $merged = array_values(array_unique([...$permissions, ...$permissionsToAdd]));

            if ($merged === $permissions) {
                continue;
            }

            DB::table('role_profiles')->where('id', $profile->id)->update([
                'permissions' => json_encode($merged),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('role_profiles')) {
            return;
        }

        DB::table('role_profiles')->orderBy('id')->each(function (object $profile): void {
            $permissions = array_values(array_diff(
                $this->decodePermissions($profile->permissions),
                $this->newPermissions,
            ));

            DB::table('role_profiles')->where('id', $profile->id)->update([
                'permissions' => json_encode($permissions),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * @return array<string, list<string>>
     */
    private function permissionsByRole(): array
    {
        return [
            User::ROLE_OWNER => $this->newPermissions,
            User::ROLE_ADMIN => $this->newPermissions,
            User::ROLE_EDITOR => [RoleProfile::PERMISSION_CONTACT_LEADS_MANAGE],
        ];
    }

    /**
     * @return list<string>
     */
    private function decodePermissions(?string $permissions): array
    {
        $decoded = json_decode($permissions ?: '[]', true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }
};
