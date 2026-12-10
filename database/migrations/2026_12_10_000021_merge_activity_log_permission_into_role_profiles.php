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
            User::ROLE_OWNER => [RoleProfile::PERMISSION_ACTIVITY_LOG_VIEW],
            User::ROLE_ADMIN => [RoleProfile::PERMISSION_ACTIVITY_LOG_VIEW],
        ]);
    }

    public function down(): void
    {
        RolePermissionMerger::remove([RoleProfile::PERMISSION_ACTIVITY_LOG_VIEW]);
    }
};
