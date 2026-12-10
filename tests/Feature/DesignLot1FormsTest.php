<?php

namespace Tests\Feature;

use App\Models\ContactLead;
use App\Models\DataDeletionRequest;
use App\Models\RoleProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignLot1FormsTest extends TestCase
{
    use RefreshDatabase;

    public function test_interconnection_form_stores_typed_lead_with_details(): void
    {
        $this->postJson('/fr/forms/interconnexion', [
            'full_name' => 'Exemple Opérateur',
            'company_name' => 'Exemple Telecom',
            'email' => 'noc@exemple.test',
            'traffic_types' => ['sms_a2p', 'voice'],
            'protocol' => 'smpp',
            'destinations' => 'RDC, Kenya',
            'monthly_volume' => '1M SMS',
            'ip_addresses' => '203.0.113.10, 203.0.113.11',
            'consent' => '1',
        ])->assertCreated()->assertJson(['ok' => true]);

        $lead = ContactLead::query()->sole();

        $this->assertSame('interconnexion', $lead->form_type);
        $this->assertSame('Exemple Telecom', $lead->company_name);
        $this->assertSame('1M SMS', $lead->monthly_volume);
        $this->assertSame('', $lead->message);
        $this->assertSame(['sms_a2p', 'voice'], $lead->details['traffic_types']);
        $this->assertSame('smpp', $lead->details['protocol']);
        $this->assertSame('203.0.113.10, 203.0.113.11', $lead->details['ip_addresses']);
        $this->assertNotNull($lead->consent_at);
        $this->assertSame(ContactLead::STATUS_NEW, $lead->status);
    }

    public function test_pricing_request_requires_a_known_service_and_consent(): void
    {
        $this->postJson('/fr/forms/tarif', [
            'full_name' => 'Exemple',
            'company_name' => 'Exemple SARL',
            'email' => 'exemple@exemple.test',
            'service_interest' => 'fax',
        ])->assertUnprocessable()->assertJsonValidationErrors(['service_interest', 'consent']);

        $this->assertDatabaseCount('contact_leads', 0);
    }

    public function test_support_form_accepts_whatsapp_and_redirects_back_for_html_posts(): void
    {
        $this->from('/fr/contact')->post('/fr/forms/support', [
            'full_name' => 'Exemple Client',
            'email' => 'client@exemple.test',
            'service_interest' => 'whatsapp',
            'urgency' => 'outage',
            'message' => 'Les webhooks ne répondent plus.',
            'consent' => 'on',
        ])->assertRedirect('/fr/contact')->assertSessionHas('status');

        $this->assertDatabaseHas('contact_leads', [
            'form_type' => 'support',
            'service_interest' => 'whatsapp',
        ]);
    }

    public function test_unknown_form_returns_404(): void
    {
        $this->postJson('/fr/forms/inconnu', ['consent' => '1'])->assertNotFound();
        $this->postJson('/fr/forms/contact', ['consent' => '1'])->assertNotFound();
    }

    public function test_honeypot_skips_storage(): void
    {
        $this->postJson('/en/forms/commercial', [
            'full_name' => 'Bot',
            'company_name' => 'Bot',
            'email' => 'bot@exemple.test',
            'consent' => '1',
            'website' => 'https://spam.example',
        ])->assertOk();

        $this->assertDatabaseCount('contact_leads', 0);
    }

    public function test_legacy_contact_form_accepts_new_services(): void
    {
        $this->post('/fr/contact', [
            'full_name' => 'Exemple',
            'email' => 'exemple@exemple.test',
            'service_interest' => 'ussd',
            'message' => 'Besoin USSD.',
        ])->assertRedirect('/fr/contact');

        $this->assertDatabaseHas('contact_leads', ['service_interest' => 'ussd', 'form_type' => 'contact']);
    }

    public function test_data_deletion_request_gets_reference_and_due_date(): void
    {
        $response = $this->postJson('/fr/data-deletion', [
            'full_name' => 'Exemple Personne',
            'email' => 'personne@exemple.test',
            'phone' => '+243 000 000 000',
            'scopes' => ['whatsapp', 'sms'],
            'consent' => '1',
        ])->assertCreated();

        $request = DataDeletionRequest::query()->sole();

        $this->assertSame($request->reference, $response->json('reference'));
        $this->assertMatchesRegularExpression('/^DD-\d{8}-[A-Z0-9]{6}$/', $request->reference);
        $this->assertSame(['whatsapp', 'sms'], $request->scopes);
        $this->assertSame(DataDeletionRequest::STATUS_RECEIVED, $request->status);
        $this->assertTrue($request->due_at->isFuture());
    }

    public function test_data_deletion_rejects_unknown_scope(): void
    {
        $this->postJson('/fr/data-deletion', [
            'full_name' => 'Exemple',
            'email' => 'exemple@exemple.test',
            'scopes' => ['bank'],
            'consent' => '1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['scopes.0']);
    }

    public function test_admin_can_open_and_update_a_lead(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $lead = ContactLead::create([
            'locale' => 'fr',
            'form_type' => 'tarif',
            'full_name' => 'Exemple Prospect',
            'email' => 'prospect@exemple.test',
            'message' => '',
            'details' => ['destinations' => 'RDC'],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.contact-leads.show', $lead))
            ->assertOk()
            ->assertSee('Exemple Prospect')
            ->assertSee('Demande de tarif')
            ->assertSee('RDC');

        $this->actingAs($admin)
            ->put(route('admin.contact-leads.update', $lead), [
                'status' => ContactLead::STATUS_QUALIFIED,
                'assigned_to' => $admin->id,
                'internal_notes' => 'Rappeler lundi.',
            ])->assertRedirect(route('admin.contact-leads.show', $lead));

        $lead->refresh();
        $this->assertSame(ContactLead::STATUS_QUALIFIED, $lead->status);
        $this->assertSame($admin->id, $lead->assigned_to);
        $this->assertNotNull($lead->qualified_at);
    }

    public function test_viewer_cannot_update_lead(): void
    {
        $lead = ContactLead::create([
            'locale' => 'fr',
            'full_name' => 'Exemple',
            'email' => 'exemple@exemple.test',
            'message' => 'Test',
        ]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_VIEWER]))
            ->put(route('admin.contact-leads.update', $lead), ['status' => ContactLead::STATUS_CLOSED])
            ->assertForbidden();
    }

    public function test_admin_processes_data_deletion_request(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = DataDeletionRequest::create([
            'reference' => DataDeletionRequest::generateReference(),
            'full_name' => 'Exemple',
            'email' => 'exemple@exemple.test',
            'due_at' => now()->addDays(30),
        ]);

        $this->actingAs($admin)->get(route('admin.data-deletion.index'))->assertOk()->assertSee($item->reference);

        $this->actingAs($admin)
            ->put(route('admin.data-deletion.update', $item), [
                'status' => DataDeletionRequest::STATUS_COMPLETED,
                'processing_note' => 'Données supprimées des outils SMS et WhatsApp.',
            ])->assertRedirect(route('admin.data-deletion.show', $item));

        $item->refresh();
        $this->assertSame(DataDeletionRequest::STATUS_COMPLETED, $item->status);
        $this->assertSame($admin->id, $item->processed_by);
        $this->assertNotNull($item->processed_at);
    }

    public function test_editor_cannot_access_data_deletion_requests(): void
    {
        $this->assertFalse(in_array(
            RoleProfile::PERMISSION_DATA_DELETION_MANAGE,
            RoleProfile::defaultPermissionsFor(User::ROLE_EDITOR),
            true,
        ));

        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]))
            ->get(route('admin.data-deletion.index'))
            ->assertForbidden();
    }

    public function test_long_referer_and_user_agent_are_truncated_safely(): void
    {
        $referer = 'https://www.exemple.test/fr/contact?'.str_repeat('utm=x&', 80);
        $userAgent = str_repeat('a', 499).'é suite';

        $this->withHeaders(['Referer' => $referer, 'User-Agent' => $userAgent])
            ->postJson('/fr/forms/commercial', [
                'full_name' => 'Exemple',
                'company_name' => 'Exemple SARL',
                'email' => 'exemple@exemple.test',
                'consent' => '1',
            ])->assertCreated();

        $lead = ContactLead::query()->sole();

        $this->assertSame(substr($referer, 0, 255), $lead->source_page);
        // mb_strcut ne coupe pas au milieu du « é » (2 octets en UTF-8).
        $this->assertSame(str_repeat('a', 499), $lead->user_agent);
    }

    public function test_data_deletion_user_agent_stays_valid_utf8(): void
    {
        $this->withHeaders(['User-Agent' => str_repeat('a', 499).'é suite'])
            ->postJson('/fr/data-deletion', [
                'full_name' => 'Exemple',
                'email' => 'exemple@exemple.test',
                'consent' => '1',
            ])->assertCreated();

        $userAgent = DataDeletionRequest::query()->sole()->user_agent;

        $this->assertTrue(mb_check_encoding($userAgent, 'UTF-8'));
        $this->assertSame(str_repeat('a', 499), $userAgent);
    }

    public function test_admin_can_delete_a_lead(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $lead = ContactLead::create([
            'locale' => 'fr',
            'full_name' => 'Exemple',
            'email' => 'exemple@exemple.test',
            'message' => 'Test',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.contact-leads.show', $lead))
            ->assertOk()
            ->assertSee(route('admin.contact-leads.destroy', $lead), false);

        $this->actingAs($admin)
            ->delete(route('admin.contact-leads.destroy', $lead))
            ->assertRedirect(route('admin.contact-leads.index'));

        $this->assertDatabaseMissing('contact_leads', ['id' => $lead->id]);
    }

    public function test_viewer_cannot_delete_lead(): void
    {
        $lead = ContactLead::create([
            'locale' => 'fr',
            'full_name' => 'Exemple',
            'email' => 'exemple@exemple.test',
            'message' => 'Test',
        ]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_VIEWER]))
            ->delete(route('admin.contact-leads.destroy', $lead))
            ->assertForbidden();

        $this->assertDatabaseHas('contact_leads', ['id' => $lead->id]);
    }

    public function test_updating_a_closed_deletion_request_keeps_its_processor(): void
    {
        $firstAdmin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $secondAdmin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = DataDeletionRequest::create([
            'reference' => DataDeletionRequest::generateReference(),
            'full_name' => 'Exemple',
            'email' => 'exemple@exemple.test',
            'due_at' => now()->addDays(30),
        ]);

        $this->actingAs($firstAdmin)->put(route('admin.data-deletion.update', $item), [
            'status' => DataDeletionRequest::STATUS_COMPLETED,
        ]);
        $this->actingAs($secondAdmin)->put(route('admin.data-deletion.update', $item), [
            'status' => DataDeletionRequest::STATUS_COMPLETED,
            'processing_note' => 'Note ajoutée après coup.',
        ]);

        $this->assertSame($firstAdmin->id, $item->refresh()->processed_by);
    }
}
