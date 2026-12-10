<?php

use App\Models\RoleProfile;
use App\Models\User;
use App\Support\RolePermissionMerger;
use Illuminate\Database\Migrations\Migration;

/**
 * L'assistant IA local (RAG) est retire au profit du chat Dialo. Les tables
 * ai_chat_* et ai_knowledge_* sont conservees ; seules les permissions changent.
 * Le reglage du chat injecte un script tiers sur tout le site : reserve au
 * proprietaire et aux administrateurs.
 */
return new class extends Migration
{
    public function up(): void
    {
        RolePermissionMerger::remove(['ai_chat.view', 'ai_chat.manage', 'ai_knowledge.view', 'ai_knowledge.manage']);
        RolePermissionMerger::merge([
            User::ROLE_OWNER => [RoleProfile::PERMISSION_SITE_CHAT_MANAGE],
            User::ROLE_ADMIN => [RoleProfile::PERMISSION_SITE_CHAT_MANAGE],
        ]);
    }

    public function down(): void
    {
        RolePermissionMerger::remove([RoleProfile::PERMISSION_SITE_CHAT_MANAGE]);
    }
};
