<?php

use App\Models\RoleProfile;
use App\Models\User;
use App\Support\RolePermissionMerger;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        RolePermissionMerger::merge([
            User::ROLE_OWNER => [RoleProfile::PERMISSION_SEO_MANAGE],
            User::ROLE_ADMIN => [RoleProfile::PERMISSION_SEO_MANAGE],
            User::ROLE_EDITOR => [RoleProfile::PERMISSION_SEO_MANAGE],
        ]);
    }

    public function down(): void
    {
        RolePermissionMerger::remove([RoleProfile::PERMISSION_SEO_MANAGE]);
    }
};
