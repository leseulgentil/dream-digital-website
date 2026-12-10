<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Page;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SecurityAndActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_totp_matches_rfc_6238_vectors(): void
    {
        $secret = Totp::base32Encode('12345678901234567890');

        $this->assertSame('287082', Totp::code($secret, Totp::step(59)));
        $this->assertSame('081804', Totp::code($secret, Totp::step(1111111109)));
        $this->assertSame(Totp::step(59), Totp::verify($secret, '287 082', null, 1, 59));
        $this->assertNull(Totp::verify($secret, '287082', Totp::step(59), 1, 59), 'rejeu refusé');
        $this->assertNull(Totp::verify($secret, 'abcdef', null, 1, 59));
    }

    public function test_user_enables_two_factor_and_secret_is_encrypted(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);

        $this->actingAs($user)->post(route('admin.security.two-factor.enable'), ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)->post(route('admin.security.two-factor.enable'), ['current_password' => 'secret-pass-123'])
            ->assertRedirect(route('admin.security.two-factor.show'));

        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertFalse($user->hasTwoFactorEnabled());
        $this->assertStringNotContainsString($user->two_factor_secret, (string) DB::table('users')->where('id', $user->id)->value('two_factor_secret'));

        $this->actingAs($user)->get(route('admin.security.two-factor.show'))->assertOk()->assertSee('otpauth://totp/', false);

        $this->actingAs($user)->post(route('admin.security.two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');

        $code = Totp::code($user->two_factor_secret, Totp::step());
        $this->actingAs($user)->post(route('admin.security.two-factor.confirm'), ['code' => $code])
            ->assertRedirect()
            ->assertSessionHas('two_factor_recovery_codes');

        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
        $this->assertCount(8, $user->fresh()->two_factor_recovery_codes);
        $this->assertDatabaseHas('activity_logs', ['event' => 'security.two_factor_enabled', 'user_id' => $user->id]);
    }

    public function test_login_requires_the_code_when_two_factor_is_enabled(): void
    {
        $user = $this->userWithTwoFactor();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass-123'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $this->get(route('two-factor.challenge'))->assertOk()->assertSee('Double authentification');

        $this->post(route('two-factor.challenge.store'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.two_factor_failed', 'user_id' => $user->id]);

        $this->post(route('two-factor.challenge.store'), ['code' => Totp::code($user->two_factor_secret, Totp::step())])
            ->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.login', 'user_id' => $user->id]);
    }

    public function test_recovery_code_works_once(): void
    {
        $user = $this->userWithTwoFactor();
        $code = $user->two_factor_recovery_codes[0];

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass-123']);
        $this->post(route('two-factor.challenge.store'), ['recovery_code' => strtoupper($code)])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass-123']);
        $this->post(route('two-factor.challenge.store'), ['recovery_code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_challenge_without_pending_login_redirects_to_login(): void
    {
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
    }

    public function test_user_disables_two_factor_and_admin_can_reset_it(): void
    {
        $user = $this->userWithTwoFactor();

        $this->actingAs($user)->delete(route('admin.security.two-factor.disable'), ['current_password' => 'secret-pass-123'])->assertRedirect();
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());

        $other = $this->userWithTwoFactor('other@example.com');
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $this->actingAs($owner)->post(route('admin.users.reset-two-factor', $other))->assertRedirect(route('admin.users.index'));
        $this->assertFalse($other->fresh()->hasTwoFactorEnabled());
        $this->assertDatabaseHas('activity_logs', ['event' => 'security.two_factor_reset', 'user_id' => $owner->id]);
    }

    public function test_failed_login_and_model_changes_are_logged_without_values(): void
    {
        $this->post(route('login'), ['email' => 'nobody@example.com', 'password' => 'nope']);
        $this->assertDatabaseHas('activity_logs', ['event' => 'auth.login_failed']);

        $admin = User::factory()->create();
        $this->actingAs($admin);

        $page = Page::create(['slug' => 'test', 'section' => 'marketing', 'locale' => 'fr', 'title' => 'Page test', 'content_blocks' => [], 'is_published' => false]);
        $page->update(['title' => 'Titre secret modifié']);
        $page->delete();

        $updated = ActivityLog::query()->where('event', 'updated')->firstOrFail();
        $this->assertSame(['title'], $updated->properties['champs']);
        $this->assertSame($admin->id, $updated->user_id);
        $this->assertSame(1, ActivityLog::query()->where('event', 'created')->where('subject_type', $page->getMorphClass())->count());
        $this->assertSame(1, ActivityLog::query()->where('event', 'deleted')->count());

        // Pas de bruit : la mise a jour de last_login_at n'est pas journalisee.
        $admin->forceFill(['last_login_at' => now()])->save();
        $this->assertSame(0, ActivityLog::query()->where('event', 'updated')->where('subject_type', $admin->getMorphClass())->count());
    }

    public function test_activity_log_screen_and_permission(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin);
        Page::create(['slug' => 'journal', 'section' => 'marketing', 'locale' => 'fr', 'title' => 'Page du journal', 'content_blocks' => [], 'is_published' => false]);

        $this->get(route('admin.activity-log.index'))->assertOk()->assertSee('Page du journal');
        $this->get(route('admin.activity-log.index', ['event' => 'deleted']))->assertOk()->assertDontSee('Page du journal');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]))
            ->get(route('admin.activity-log.index'))->assertForbidden();
        $this->get(route('admin.security.two-factor.show'))->assertOk();
    }

    private function userWithTwoFactor(string $email = 'twofa@example.com'): User
    {
        $secret = Totp::generateSecret();

        $user = User::factory()->create(['email' => $email, 'password' => 'secret-pass-123']);
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => User::makeRecoveryCodes(),
        ])->save();

        return $user;
    }
}
