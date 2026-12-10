<?php

namespace Tests\Feature\Admin;

use App\Models\ContactLead;
use App\Models\DataDeletionRequest;
use App\Models\User;
use App\Notifications\NewInboxItemNotification;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    private function lead(array $attributes = []): ContactLead
    {
        return ContactLead::create($attributes + [
            'locale' => 'fr',
            'full_name' => 'Grace Mbala',
            'company_name' => 'Acme Fintech',
            'email' => 'grace@example.test',
            'message' => 'Besoin de pricing SMS.',
        ]);
    }

    private function deletion(array $attributes = []): DataDeletionRequest
    {
        return DataDeletionRequest::create($attributes + [
            'reference' => DataDeletionRequest::generateReference(),
            'full_name' => 'Jean Exemple',
            'email' => 'jean@example.test',
            'due_at' => now()->addDays(30),
        ]);
    }

    public function test_inbox_lists_leads_and_deletions_with_filters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->lead();
        $this->lead(['full_name' => 'Ancien Client', 'email' => 'old@example.test', 'status' => ContactLead::STATUS_CLOSED]);
        $deletion = $this->deletion(['due_at' => now()->subDay()]);

        $this->actingAs($admin)->get(route('admin.inbox.index'))
            ->assertOk()
            ->assertSee('Grace Mbala')
            ->assertSee($deletion->reference)
            ->assertSee('En retard')
            ->assertDontSee('Ancien Client');

        $this->get(route('admin.inbox.index', ['state' => 'closed']))->assertSee('Ancien Client')->assertDontSee('Grace Mbala');
        $this->get(route('admin.inbox.index', ['kind' => 'deletion']))->assertSee('Jean Exemple')->assertDontSee('Grace Mbala');
        $this->get(route('admin.inbox.index', ['q' => 'acme']))->assertSee('Grace Mbala')->assertDontSee('Jean Exemple');
    }

    public function test_assignment_and_my_requests_filter(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Admin Un']);
        $lead = $this->lead();
        $deletion = $this->deletion();

        $this->actingAs($admin)->put(route('admin.inbox.assign', ['lead', $lead->id]), ['assigned_to' => $admin->id])->assertRedirect();
        $this->put(route('admin.inbox.assign', ['deletion', $deletion->id]), ['assigned_to' => $admin->id])->assertRedirect();

        $this->assertSame($admin->id, $lead->fresh()->assigned_to);
        $this->assertSame($admin->id, $deletion->fresh()->assigned_to);

        $this->lead(['full_name' => 'Personne Libre', 'email' => 'libre@example.test']);
        $this->get(route('admin.inbox.index', ['assigned' => 'me']))->assertSee('Grace Mbala')->assertDontSee('Personne Libre');
        $this->get(route('admin.inbox.index', ['assigned' => 'none']))->assertSee('Personne Libre')->assertDontSee('Grace Mbala');
    }

    public function test_editor_sees_leads_but_not_deletions_and_cannot_assign_them(): void
    {
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $this->lead();
        $deletion = $this->deletion();

        $this->actingAs($editor)->get(route('admin.inbox.index'))->assertOk()->assertSee('Grace Mbala')->assertDontSee('Jean Exemple');
        $this->put(route('admin.inbox.assign', ['deletion', $deletion->id]), ['assigned_to' => $editor->id])->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_VIEWER]))->get(route('admin.inbox.index'))->assertForbidden();
    }

    public function test_csv_export_respects_filters_and_neutralises_formulas(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->lead(['full_name' => '=HYPERLINK("http://evil")']);
        $this->deletion();

        $body = $this->actingAs($admin)->get(route('admin.inbox.export', ['kind' => 'lead']))->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $body);
        $this->assertStringNotContainsString('Jean Exemple', $body);
    }

    public function test_new_lead_sends_alert_without_visitor_message(): void
    {
        Notification::fake();
        SiteSettings::set(['inbox.alert_emails' => 'sales@example.test, ops@example.test', 'inbox.alert_enabled' => '1']);

        $this->post('/fr/contact', [
            'full_name' => 'Grace Mbala',
            'company_name' => 'Acme Fintech',
            'email' => 'grace@example.test',
            'phone' => '+243 810 000 000',
            'service_interest' => 'sms',
            'monthly_volume' => '100k-500k',
            'message' => 'Message confidentiel du visiteur.',
            'website' => '',
            'consent' => '1',
        ]);
        $this->assertSame(1, ContactLead::count());

        Notification::assertSentTo(new AnonymousNotifiable, NewInboxItemNotification::class, function (NewInboxItemNotification $notification, array $channels, AnonymousNotifiable $notifiable) {
            $mail = $notification->toMail($notifiable);
            $this->assertSame(['sales@example.test', 'ops@example.test'], $notifiable->routes['mail']);
            $this->assertStringNotContainsString('confidentiel', implode(' ', $mail->introLines));

            return true;
        });
    }

    public function test_no_alert_when_disabled_or_spam(): void
    {
        Notification::fake();

        SiteSettings::set(['inbox.alert_emails' => 'sales@example.test', 'inbox.alert_enabled' => '0']);
        $this->lead();
        SiteSettings::set(['inbox.alert_enabled' => '1']);
        $this->lead(['status' => ContactLead::STATUS_SPAM]);
        app()->terminate();

        Notification::assertNothingSent();
    }

    public function test_alert_settings_validate_addresses(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->put(route('admin.inbox.settings.update'), ['alert_emails' => 'pas-une-adresse', 'alert_enabled' => '1'])
            ->assertSessionHasErrors('alert_emails');

        $this->put(route('admin.inbox.settings.update'), ['alert_emails' => 'a@example.test; b@example.test', 'alert_enabled' => '1'])
            ->assertSessionHas('status');
        $this->assertSame('a@example.test, b@example.test', SiteSettings::get('inbox.alert_emails'));
    }
}
