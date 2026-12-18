<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use App\Modules\Auth\Invitations;
use App\Modules\Auth\Mfa;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** T01: F-01..F-05 */
class AuthTest extends TestCase
{
    private function totp(string $secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'): string
    {
        return (new Google2FA)->getCurrentOtp($secret);
    }

    public function test_invitation_sets_password_then_requires_mfa_and_link_is_single_use(): void
    {
        Mail::fake();
        $u = User::factory()->invited()->create();
        $token = Invitations::issue($u);

        $this->get("/invitation/{$token}")->assertOk();
        $this->post("/invitation/{$token}", ['password' => 'krótkie', 'password_confirmation' => 'krótkie'])->assertSessionHasErrors('password');
        $this->post("/invitation/{$token}", ['password' => 'trzy dlugie slowa', 'password_confirmation' => 'trzy dlugie slowa'])->assertRedirect('/mfa/setup');

        $this->assertSame(User::STATUS_ACTIVE, $u->fresh()->status);
        $this->assertStringStartsWith('$argon2id$', $u->fresh()->password);
        $this->get("/invitation/{$token}")->assertStatus(410); // użyty

        $this->get('/mfa/setup')->assertOk();
        $secret = session('mfa.secret');
        $this->post('/mfa/setup', ['code' => $this->totp($secret)])->assertRedirect('/mfa/recovery-codes');
        $this->assertAuthenticatedAs($u);
        $codes = session('recovery_codes');
        $this->assertCount(8, $codes);
        foreach ($u->fresh()->recovery_code_hashes as $h) {
            $this->assertFalse(in_array($h, $codes, true)); // przechowywane jako hasze
        }
    }

    public function test_expired_or_replaced_invitation_does_not_work(): void
    {
        Mail::fake();
        $u = User::factory()->invited()->create();
        $first = Invitations::issue($u);
        $second = Invitations::issue($u);
        $this->get("/invitation/{$first}")->assertStatus(410);

        Invitation::query()->update(['expires_at' => now()->subMinute()]);
        $this->get("/invitation/{$second}")->assertStatus(410);
    }

    public function test_login_requires_mfa_and_messages_do_not_reveal_account(): void
    {
        $u = $this->staff(Role::Teacher);
        $unknown = $this->post('/login', ['email' => 'nie.ma@test.lo5.local', 'password' => 'cokolwiek-dlugie'])->assertSessionHasErrors('email');
        $msgUnknown = session('errors')->first('email');
        $this->post('/login', ['email' => $u->email, 'password' => 'zle-haslo-123456'])->assertSessionHasErrors('email');
        $this->assertSame($msgUnknown, session('errors')->first('email'));

        $this->post('/login', ['email' => $u->email, 'password' => 'password-testowe-123'])->assertRedirect('/login/mfa');
        $this->assertGuest();
        $this->post('/login/mfa', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/login/mfa', ['code' => $this->totp()])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($u);
    }

    public function test_five_failed_attempts_per_minute_are_throttled(): void
    {
        $u = $this->staff(Role::Teacher);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $u->email, 'password' => 'zle-haslo-123456']);
        }
        $this->post('/login', ['email' => $u->email, 'password' => 'password-testowe-123'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Zbyt wiele prób', session('errors')->first('email'));
    }

    public function test_recovery_code_is_single_use(): void
    {
        $u = $this->staff(Role::Teacher);
        $codes = app(Mfa::class)->regenerateRecoveryCodes($u);

        $this->post('/login', ['email' => $u->email, 'password' => 'password-testowe-123']);
        $this->post('/login/mfa', ['recovery_code' => $codes[0]])->assertRedirect('/dashboard');
        $this->post('/logout');
        $this->post('/login', ['email' => $u->email, 'password' => 'password-testowe-123']);
        $this->post('/login/mfa', ['recovery_code' => $codes[0]])->assertSessionHasErrors('recovery_code');
        $this->assertCount(7, $u->fresh()->recovery_code_hashes);
    }

    public function test_blocking_invalidates_session(): void
    {
        $u = $this->staff(Role::Teacher);
        $this->loginAs($u)->get('/dashboard')->assertOk();
        $u->forceFill(['status' => User::STATUS_BLOCKED])->save();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_password_reset_invalidates_sessions_and_does_not_reveal_account(): void
    {
        Notification::fake();
        $u = $this->staff(Role::Teacher);
        $this->post('/forgot-password', ['email' => 'brak@test.lo5.local'])->assertSessionHas('status');
        $msg = session('status');
        $this->post('/forgot-password', ['email' => $u->email])->assertSessionHas('status', $msg);

        $token = Password::broker()->createToken($u);
        $version = $u->auth_version;
        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'nowe bardzo dlugie haslo', 'password_confirmation' => 'nowe bardzo dlugie haslo'])
            ->assertRedirect('/login');
        $this->assertTrue(Hash::check('nowe bardzo dlugie haslo', $u->fresh()->password));
        $this->assertGreaterThan($version, $u->fresh()->auth_version);
    }

    public function test_absolute_session_limit_of_12_hours(): void
    {
        $u = $this->staff(Role::Teacher);
        $this->actingAs($u)->withSession(['auth.version' => $u->auth_version, 'auth.started_at' => now()->subHours(13)->timestamp])
            ->get('/dashboard')->assertRedirect('/login');
    }

    public function test_private_pages_are_not_cached(): void
    {
        $u = $this->staff(Role::Teacher);
        $r = $this->loginAs($u)->get('/dashboard');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->assertNotNull($r->headers->get('Content-Security-Policy'));
    }
}
