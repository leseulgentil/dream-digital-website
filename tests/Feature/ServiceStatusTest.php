<?php

namespace Tests\Feature;

use App\Models\ServiceIncident;
use App\Models\ServiceStatus;
use App\Models\User;
use Database\Seeders\ServiceStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_services_stay_hidden_until_enabled(): void
    {
        $this->seed(ServiceStatusSeeder::class);

        $this->assertSame(7, ServiceStatus::query()->count());

        $this->getJson('/api/status')
            ->assertOk()
            ->assertJsonPath('services', [])
            ->assertJsonPath('overall.status', ServiceStatus::OPERATIONAL);
    }

    public function test_public_endpoint_reports_worst_status_and_published_incidents(): void
    {
        $sms = ServiceStatus::create(['key' => 'sms-api', 'name_fr' => 'API SMS', 'name_en' => 'SMS API', 'status' => ServiceStatus::OPERATIONAL]);
        $voice = ServiceStatus::create(['key' => 'voice-sip', 'name_fr' => 'Voix et SIP', 'name_en' => 'Voice and SIP', 'status' => ServiceStatus::DEGRADED]);

        ServiceIncident::create([
            'service_status_id' => $voice->id,
            'title_fr' => 'Latence sur les appels sortants',
            'title_en' => 'Latency on outbound calls',
            'started_at' => now()->subHour(),
            'is_published' => true,
        ]);
        ServiceIncident::create([
            'service_status_id' => $sms->id,
            'title_fr' => 'Brouillon interne',
            'started_at' => now()->subHour(),
            'is_published' => false,
        ]);
        ServiceIncident::create([
            'service_status_id' => $sms->id,
            'title_fr' => 'Ancien incident',
            'status' => 'resolved',
            'started_at' => now()->subDays(60),
            'resolved_at' => now()->subDays(59),
            'is_published' => true,
        ]);

        $this->getJson('/api/status?locale=en')
            ->assertOk()
            ->assertJsonPath('overall.status', ServiceStatus::DEGRADED)
            ->assertJsonPath('services.1.label', 'Degraded performance')
            ->assertJsonCount(1, 'incidents')
            ->assertJsonPath('incidents.0.title', 'Latency on outbound calls');
    }

    public function test_admin_updates_service_and_declares_incident(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $service = ServiceStatus::create(['key' => 'smpp', 'name_fr' => 'SMPP', 'name_en' => 'SMPP', 'is_public' => false]);

        $this->actingAs($admin)->get(route('admin.service-status.index'))->assertOk()->assertSee('SMPP');

        $this->actingAs($admin)
            ->put(route('admin.service-status.services.update', $service), ['status' => ServiceStatus::PARTIAL_OUTAGE, 'is_public' => '1'])
            ->assertRedirect(route('admin.service-status.index'));

        $service->refresh();
        $this->assertSame(ServiceStatus::PARTIAL_OUTAGE, $service->status);
        $this->assertTrue($service->is_public);

        $this->actingAs($admin)
            ->post(route('admin.service-status.incidents.store'), [
                'service_status_id' => $service->id,
                'title_fr' => 'Binds instables',
                'severity' => 'major',
                'status' => 'resolved',
                'started_at' => now()->subHour()->format('Y-m-d\TH:i'),
                'is_published' => '1',
            ])->assertRedirect(route('admin.service-status.index'));

        $incident = ServiceIncident::query()->sole();
        $this->assertTrue($incident->is_published);
        $this->assertNotNull($incident->resolved_at);
    }

    public function test_editor_cannot_manage_service_status(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]))
            ->get(route('admin.service-status.index'))
            ->assertForbidden();
    }

    public function test_incidents_of_hidden_services_are_not_exposed(): void
    {
        $hidden = ServiceStatus::create(['key' => 'smpp', 'name_fr' => 'SMPP', 'name_en' => 'SMPP', 'is_public' => false]);

        ServiceIncident::create([
            'service_status_id' => $hidden->id,
            'title_fr' => 'Incident sur un service interne',
            'started_at' => now()->subHour(),
            'is_published' => true,
        ]);

        $this->getJson('/api/status')
            ->assertOk()
            ->assertJsonCount(0, 'incidents');
    }

    public function test_reopening_an_incident_clears_resolved_at(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $service = ServiceStatus::create(['key' => 'sms-api', 'name_fr' => 'API SMS', 'name_en' => 'SMS API']);
        $incident = ServiceIncident::create([
            'service_status_id' => $service->id,
            'title_fr' => 'Retards de livraison',
            'status' => 'resolved',
            'started_at' => now()->subHours(3),
            'resolved_at' => now()->subHour(),
            'is_published' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.service-status.incidents.update', $incident), [
                'service_status_id' => $service->id,
                'title_fr' => 'Retards de livraison',
                'severity' => 'minor',
                'status' => 'investigating',
                'started_at' => now()->subHours(3)->format('Y-m-d\TH:i'),
                'resolved_at' => now()->subHour()->format('Y-m-d\TH:i'),
                'is_published' => '1',
            ])->assertRedirect(route('admin.service-status.index'));

        $this->assertNull($incident->refresh()->resolved_at);
    }
}
