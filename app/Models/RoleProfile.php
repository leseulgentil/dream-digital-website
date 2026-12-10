<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class RoleProfile extends Model
{
    use LogsActivity;

    protected string $activityType = 'Profil d\'accès';

    public const PERMISSION_ADMIN_ACCESS = 'admin.access';

    public const PERMISSION_DASHBOARD_VIEW = 'dashboard.view';

    public const PERMISSION_PAGES_VIEW = 'pages.view';

    public const PERMISSION_PAGES_MANAGE = 'pages.manage';

    public const PERMISSION_NAVIGATION_MANAGE = 'navigation.manage';

    public const PERMISSION_COMPANY_PROFILE_MANAGE = 'company_profile.manage';

    public const PERMISSION_MEDIA_MANAGE = 'media.manage';

    public const PERMISSION_PRICING_VIEW = 'pricing.view';

    public const PERMISSION_PRICING_MANAGE = 'pricing.manage';

    public const PERMISSION_CONTACT_LEADS_VIEW = 'contact_leads.view';

    public const PERMISSION_CONTACT_LEADS_MANAGE = 'contact_leads.manage';

    public const PERMISSION_DATA_DELETION_MANAGE = 'data_deletion.manage';

    public const PERMISSION_SERVICE_STATUS_MANAGE = 'service_status.manage';

    public const PERMISSION_AI_CHAT_VIEW = 'ai_chat.view';

    public const PERMISSION_AI_CHAT_MANAGE = 'ai_chat.manage';

    public const PERMISSION_AI_KNOWLEDGE_VIEW = 'ai_knowledge.view';

    public const PERMISSION_AI_KNOWLEDGE_MANAGE = 'ai_knowledge.manage';

    public const PERMISSION_AI_PROVIDERS_MANAGE = 'ai_providers.manage';

    public const PERMISSION_SEO_MANAGE = 'seo.manage';

    public const PERMISSION_ACTIVITY_LOG_VIEW = 'activity_log.view';

    public const PERMISSION_USERS_MANAGE = 'users.manage';

    public const PERMISSION_PROFILES_MANAGE = 'profiles.manage';

    protected $fillable = [
        'role',
        'label',
        'description',
        'permissions',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
        ];
    }

    public static function availablePermissions(): array
    {
        return [
            self::PERMISSION_ADMIN_ACCESS => 'Acces au back-office',
            self::PERMISSION_DASHBOARD_VIEW => 'Tableau de bord',
            self::PERMISSION_PAGES_VIEW => 'Pages CMS - lecture',
            self::PERMISSION_PAGES_MANAGE => 'Pages CMS - edition',
            self::PERMISSION_NAVIGATION_MANAGE => 'Navigation',
            self::PERMISSION_COMPANY_PROFILE_MANAGE => 'Company Profile',
            self::PERMISSION_MEDIA_MANAGE => 'Media CMS',
            self::PERMISSION_PRICING_VIEW => 'Tarification - lecture',
            self::PERMISSION_PRICING_MANAGE => 'Tarification - edition',
            self::PERMISSION_CONTACT_LEADS_VIEW => 'Leads',
            self::PERMISSION_CONTACT_LEADS_MANAGE => 'Demandes - traitement',
            self::PERMISSION_DATA_DELETION_MANAGE => 'Suppression des données',
            self::PERMISSION_SERVICE_STATUS_MANAGE => 'Statut des services',
            self::PERMISSION_AI_CHAT_VIEW => 'Assistant IA - conversations',
            self::PERMISSION_AI_CHAT_MANAGE => 'Assistant IA - parametres',
            self::PERMISSION_AI_KNOWLEDGE_VIEW => 'Base IA - lecture',
            self::PERMISSION_AI_KNOWLEDGE_MANAGE => 'Base IA - edition',
            self::PERMISSION_AI_PROVIDERS_MANAGE => 'Fournisseurs IA et clés',
            self::PERMISSION_SEO_MANAGE => 'SEO : réglages et redirections',
            self::PERMISSION_ACTIVITY_LOG_VIEW => 'Journal d\'activité',
            self::PERMISSION_USERS_MANAGE => 'Utilisateurs',
            self::PERMISSION_PROFILES_MANAGE => 'Profils & acces',
        ];
    }

    public static function defaultPermissionsFor(string $role): array
    {
        return match ($role) {
            User::ROLE_OWNER => array_keys(self::availablePermissions()),
            User::ROLE_ADMIN => [
                self::PERMISSION_ADMIN_ACCESS,
                self::PERMISSION_DASHBOARD_VIEW,
                self::PERMISSION_PAGES_VIEW,
                self::PERMISSION_PAGES_MANAGE,
                self::PERMISSION_NAVIGATION_MANAGE,
                self::PERMISSION_COMPANY_PROFILE_MANAGE,
                self::PERMISSION_MEDIA_MANAGE,
                self::PERMISSION_PRICING_VIEW,
                self::PERMISSION_PRICING_MANAGE,
                self::PERMISSION_CONTACT_LEADS_VIEW,
                self::PERMISSION_CONTACT_LEADS_MANAGE,
                self::PERMISSION_DATA_DELETION_MANAGE,
                self::PERMISSION_SERVICE_STATUS_MANAGE,
                self::PERMISSION_AI_CHAT_VIEW,
                self::PERMISSION_AI_CHAT_MANAGE,
                self::PERMISSION_AI_KNOWLEDGE_VIEW,
                self::PERMISSION_AI_KNOWLEDGE_MANAGE,
                self::PERMISSION_AI_PROVIDERS_MANAGE,
                self::PERMISSION_SEO_MANAGE,
                self::PERMISSION_ACTIVITY_LOG_VIEW,
                self::PERMISSION_USERS_MANAGE,
            ],
            User::ROLE_EDITOR => [
                self::PERMISSION_ADMIN_ACCESS,
                self::PERMISSION_DASHBOARD_VIEW,
                self::PERMISSION_PAGES_VIEW,
                self::PERMISSION_PAGES_MANAGE,
                self::PERMISSION_NAVIGATION_MANAGE,
                self::PERMISSION_MEDIA_MANAGE,
                self::PERMISSION_PRICING_VIEW,
                self::PERMISSION_PRICING_MANAGE,
                self::PERMISSION_CONTACT_LEADS_VIEW,
                self::PERMISSION_CONTACT_LEADS_MANAGE,
                self::PERMISSION_AI_CHAT_VIEW,
                self::PERMISSION_AI_CHAT_MANAGE,
                self::PERMISSION_AI_KNOWLEDGE_VIEW,
                self::PERMISSION_AI_KNOWLEDGE_MANAGE,
                self::PERMISSION_SEO_MANAGE,
            ],
            User::ROLE_VIEWER => [
                self::PERMISSION_ADMIN_ACCESS,
                self::PERMISSION_DASHBOARD_VIEW,
                self::PERMISSION_PAGES_VIEW,
                self::PERMISSION_PRICING_VIEW,
                self::PERMISSION_AI_KNOWLEDGE_VIEW,
            ],
            default => [],
        };
    }

    public static function roleHasPermission(?string $role, string $permission): bool
    {
        if (! $role || ! array_key_exists($role, User::ROLES)) {
            return false;
        }

        if (! Schema::hasTable('role_profiles')) {
            return in_array($permission, self::defaultPermissionsFor($role), true);
        }

        $profile = self::query()->where('role', $role)->first();
        $permissions = $profile ? ($profile->permissions ?? []) : self::defaultPermissionsFor($role);

        return in_array($permission, $permissions, true);
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions ?? [], true);
    }
}
