<?php

namespace Tests\Feature\Admin;

use App\Models\ContactLead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
