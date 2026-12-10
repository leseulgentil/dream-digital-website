<?php

namespace Tests\Feature\Admin;

use App\Models\ContactLead;
use App\Models\DataDeletionRequest;
use App\Models\RoleProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_real_counts_and_latest_requests(): void
    {
        ContactLead::create([
            'locale' => 'fr',
            'full_name' => 'Grace Mbala',
            'company_name' => 'Acme Fintech',
            'email' => 'grace@example.test',
            'service_interest' => 'sms',
            'message' => 'Besoin de tarifs SMS.',
        ]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

        $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('Nouvelles demandes', $html);
        $this->assertStringContainsString('Dernières demandes', $html);
        $this->assertStringContainsString('Grace Mbala', $html);
        $this->assertStringContainsString('adm-count', $html, 'Le menu affiche le nombre de demandes ouvertes.');
        $this->assertStringContainsString('adm-top-bell', $html);
    }

    public function test_viewer_dashboard_hides_requests(): void
    {
        ContactLead::create([
            'locale' => 'fr',
            'full_name' => 'Grace Mbala',
            'email' => 'grace@example.test',
            'message' => 'Bonjour',
        ]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_VIEWER]));

        $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringNotContainsString('Grace Mbala', $html);
        $this->assertStringNotContainsString('Dernières demandes', $html);
    }

    private function requests(): void
    {
        ContactLead::create(['locale' => 'fr', 'full_name' => 'Grace Mbala', 'email' => 'grace@example.test', 'message' => 'Bonjour']);
        DataDeletionRequest::create([
            'reference' => DataDeletionRequest::generateReference(), 'full_name' => 'Jean Exemple',
            'email' => 'jean@example.test', 'due_at' => now()->subDay(),
        ]);
    }

    public function test_editor_sees_requests_but_not_deletions_nor_activity_log(): void
    {
        $this->requests();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]));

        $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('Nouvelles demandes', $html);
        $this->assertStringContainsString('Grace Mbala', $html);
        $this->assertStringContainsString('aria-label="Demandes en attente : 1"', $html, 'La cloche ne compte que les demandes visibles.');
        $this->assertStringContainsString('aria-label="1 en attente"', $html);
        $this->assertStringNotContainsString('Suppressions en retard', $html);
        $this->assertStringNotContainsString('Jean Exemple', $html);
        $this->assertStringNotContainsString('Activité récente', $html);
        $this->assertStringNotContainsString('Journal d’activité', $html);
    }

    public function test_viewer_has_no_counter_bell_nor_request_cards(): void
    {
        $this->requests();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_VIEWER]));

        $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringNotContainsString('adm-count', $html);
        $this->assertStringNotContainsString('adm-top-bell', $html);
        $this->assertStringNotContainsString('Boîte de réception', $html);
        foreach (['Nouvelles demandes', 'Demandes ouvertes', 'Non attribuées', 'Suppressions en retard', 'Activité récente'] as $card) {
            $this->assertStringNotContainsString($card, $html);
        }
    }

    public function test_bell_and_menu_count_follow_the_same_rule(): void
    {
        $this->requests();
        RoleProfile::updateOrCreate(['role' => User::ROLE_VIEWER], [
            'label' => 'Viewer',
            'permissions' => [...RoleProfile::defaultPermissionsFor(User::ROLE_VIEWER), RoleProfile::PERMISSION_DATA_DELETION_MANAGE],
        ]);

        // Suppressions seulement : cloche, pastille et entrée « Boîte de réception » visibles.
        $this->actingAs(User::factory()->create(['role' => User::ROLE_VIEWER]));
        $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('aria-label="Demandes en attente : 1"', $html);
        $this->assertStringContainsString('Boîte de réception', $html);
        $this->get(route('admin.inbox.index'))->assertOk();

        // Administrateur : demandes + suppressions, même total partout.
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('aria-label="Demandes en attente : 2"', $html);
        $this->assertStringContainsString('aria-label="2 en attente"', $html);
    }

    public function test_dashboard_runs_a_bounded_number_of_queries(): void
    {
        $this->requests();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('admin.dashboard'))->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Avant mémorisation : plus de 100 requêtes (compteurs recalculés, profil relu à chaque permission).
        $this->assertLessThanOrEqual(30, $queries, "Tableau de bord : $queries requêtes.");
    }

    public function test_memoized_permissions_follow_profile_changes(): void
    {
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $this->assertTrue($editor->hasPermission(RoleProfile::PERMISSION_NAVIGATION_MANAGE));

        DB::enableQueryLog();
        $editor->hasPermission(RoleProfile::PERMISSION_PAGES_VIEW);
        $this->assertCount(0, DB::getQueryLog(), 'Profil du rôle mémorisé pour la requête.');
        DB::disableQueryLog();

        RoleProfile::updateOrCreate(['role' => User::ROLE_EDITOR], ['label' => 'Editor', 'permissions' => [RoleProfile::PERMISSION_ADMIN_ACCESS]]);
        $this->assertFalse($editor->hasPermission(RoleProfile::PERMISSION_NAVIGATION_MANAGE));
    }
}
