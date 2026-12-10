<?php

namespace Tests\Feature\Admin;

use App\Models\ContactLead;
use App\Models\DataDeletionRequest;
use App\Models\RoleProfile;
use App\Models\User;
use App\Notifications\NewInboxItemNotification;
use App\Services\Inbox\Inbox;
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
            $intro = implode(' ', $mail->introLines);
            $this->assertStringNotContainsString('confidentiel', $intro);
            // Ni nom ni entreprise (saisies publiques interpretees en Markdown dans le mail).
            $this->assertStringNotContainsString('Grace Mbala', $intro);
            $this->assertStringNotContainsString('Acme Fintech', $intro);
            $this->assertStringNotContainsString('Grace Mbala', (string) $mail->subject);
            $this->assertSame('Ouvrir la demande', $mail->actionText);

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

    public function test_counts_only_include_what_the_user_may_see(): void
    {
        $this->lead();
        $this->deletion(['due_at' => now()->subDay()]);

        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $counts = app(Inbox::class)->counts($editor);
        $this->assertSame(1, $counts['open_leads']);
        $this->assertSame(1, $counts['unassigned']);
        $this->assertSame(0, $counts['open_deletions']);
        $this->assertSame(0, $counts['overdue_deletions']);

        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $this->assertSame([0, 0, 0, 0, 0, 0], array_values(app(Inbox::class)->counts($viewer)));
        $this->assertSame([0, 0, 0, 0, 0, 0], array_values(app(Inbox::class)->counts()));

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->assertSame(1, app(Inbox::class)->counts($admin)['overdue_deletions']);
    }

    public function test_assignment_list_requires_manage_permission(): void
    {
        RoleProfile::query()->updateOrCreate(['role' => User::ROLE_EDITOR], [
            'label' => 'Editeur',
            'permissions' => [RoleProfile::PERMISSION_ADMIN_ACCESS, RoleProfile::PERMISSION_CONTACT_LEADS_VIEW],
        ]);
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $lead = $this->lead();

        $this->actingAs($editor)->get(route('admin.inbox.index'))
            ->assertOk()
            ->assertSee('Grace Mbala')
            ->assertDontSee('name="assigned_to"', false);
        $this->put(route('admin.inbox.assign', ['lead', $lead->id]), ['assigned_to' => $editor->id])->assertForbidden();
    }

    public function test_assignee_must_be_active_and_allowed_to_see_the_request(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $inactive = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => false, 'name' => 'Compte Inactif']);
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER, 'name' => 'Simple Lecteur']);
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $lead = $this->lead();
        $deletion = $this->deletion();

        $this->actingAs($admin)->put(route('admin.inbox.assign', ['lead', $lead->id]), ['assigned_to' => $inactive->id])->assertSessionHasErrors('assigned_to');
        $this->put(route('admin.inbox.assign', ['lead', $lead->id]), ['assigned_to' => $viewer->id])->assertSessionHasErrors('assigned_to');
        // Un editeur voit les demandes mais pas les suppressions des donnees.
        $this->put(route('admin.inbox.assign', ['deletion', $deletion->id]), ['assigned_to' => $editor->id])->assertSessionHasErrors('assigned_to');
        $this->put(route('admin.inbox.assign', ['lead', $lead->id]), ['assigned_to' => $editor->id])->assertSessionHasNoErrors();

        $this->assertSame($editor->id, $lead->fresh()->assigned_to);
        $this->assertNull($deletion->fresh()->assigned_to);

        $this->get(route('admin.inbox.index'))->assertDontSee('Compte Inactif')->assertDontSee('Simple Lecteur');
    }
}
