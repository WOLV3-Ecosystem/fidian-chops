<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\Totp;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    private function code(int $offset = 0): string
    {
        return Totp::code(self::SECRET, Totp::currentStep() + $offset);
    }

    private function password(User $u): \Illuminate\Testing\TestResponse
    {
        return $this->post('/admin/login', ['email' => $u->email, 'password' => 'password']);
    }

    public function test_a_super_admin_must_set_up_two_step_before_using_the_admin_area(): void
    {
        $admin = User::factory()->superAdmin()->withoutTwoFactor()->create();
        $this->actingAs($admin);
        foreach (['/admin', '/admin/orders', '/admin/staff', '/admin/audit'] as $url) {
            $this->get($url)->assertRedirect('/admin/security');
        }
        $this->get('/admin/security')->assertOk();
        $this->get('/admin/password')->assertOk();   // can still change password
    }

    public function test_other_roles_are_not_forced_but_may_choose_to_enable_it(): void
    {
        $this->actingAs($this->staff(Role::Cashier, $this->branch()))->get('/admin')->assertOk();
    }

    public function test_setup_confirm_and_recovery_codes_flow(): void
    {
        $u = User::factory()->superAdmin()->withoutTwoFactor()->create();
        $this->actingAs($u)->post('/admin/security/start')->assertRedirect('/admin/security');
        $secret = $u->fresh()->two_factor_secret;
        $this->assertNotEmpty($secret);

        $this->post('/admin/security/confirm', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($u->fresh()->hasTwoFactor());

        $res = $this->post('/admin/security/confirm', ['code' => Totp::code($secret, Totp::currentStep())]);
        $res->assertRedirect('/admin/security')->assertSessionHas('recovery_codes', fn ($c) => count($c) === 8);
        $this->assertTrue($u->fresh()->hasTwoFactor());
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.2fa_enabled']);
    }

    public function test_the_secret_and_recovery_codes_are_encrypted_in_the_database(): void
    {
        $u = User::factory()->role(Role::Cashier, $this->branch())->create();
        $svc = app(TwoFactorService::class);
        $secret = $svc->begin($u);
        $codes = $svc->confirm($u, Totp::code($secret, Totp::currentStep()));
        $raw = \DB::table('users')->where('id', $u->id)->first();
        $this->assertStringNotContainsString($secret, $raw->two_factor_secret);
        $this->assertStringNotContainsString($codes[0], (string) $raw->two_factor_recovery_codes);
        $this->assertArrayNotHasKey('two_factor_secret', $u->fresh()->toArray());
    }

    public function test_password_alone_does_not_sign_in_a_two_step_user(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->password($admin)->assertRedirect('/admin/two-factor');
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_the_right_code_completes_sign_in_and_a_wrong_one_does_not(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->password($admin);
        $this->post('/admin/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.2fa_failed']);

        $this->post('/admin/two-factor', ['code' => $this->code()])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $code = $this->code();
        $this->password($admin);
        $this->post('/admin/two-factor', ['code' => $code])->assertRedirect('/admin');
        $this->post('/admin/logout');
        $this->password($admin);
        $this->post('/admin/two-factor', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_codes_work_once(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $codes = app(TwoFactorService::class)->regenerate($admin);

        $this->password($admin);
        $this->post('/admin/two-factor', ['code' => strtoupper($codes[0])])->assertRedirect('/admin');   // case and dash tolerant
        $this->post('/admin/logout');

        $this->password($admin);
        $this->post('/admin/two-factor', ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->post('/admin/two-factor', ['code' => $codes[1]])->assertRedirect('/admin');
        $this->assertCount(6, $admin->fresh()->two_factor_recovery_codes);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.recovery_code_used']);
    }

    public function test_guessing_codes_is_throttled(): void
    {
        $admin = User::factory()->superAdmin()->create();
        RateLimiter::clear('2fa|'.$admin->id.'|127.0.0.1');
        $this->password($admin);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/two-factor', ['code' => '000000']);
        }
        $this->post('/admin/two-factor', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_the_challenge_page_needs_a_password_step_first_and_expires(): void
    {
        $this->get('/admin/two-factor')->assertRedirect('/admin/login');
        $admin = User::factory()->superAdmin()->create();
        $this->password($admin);
        $this->get('/admin/two-factor')->assertOk();
        $this->travel(6)->minutes();
        $this->get('/admin/two-factor')->assertRedirect('/admin/login');
    }

    public function test_a_deactivated_user_cannot_finish_the_second_step(): void
    {
        $u = User::factory()->role(Role::Cashier, $this->branch())->withTwoFactor()->create();
        $this->password($u);
        $u->update(['is_active' => false]);
        $this->post('/admin/two-factor', ['code' => $this->code()])->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_a_super_admin_cannot_turn_two_step_off_but_others_can(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->delete('/admin/security', ['current_password' => 'password'])->assertForbidden();
        $this->assertTrue($admin->fresh()->hasTwoFactor());

        $c = User::factory()->role(Role::Cashier, $this->branch())->withTwoFactor()->create();
        $this->actingAs($c)->delete('/admin/security', ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->delete('/admin/security', ['current_password' => 'password'])->assertRedirect('/admin/security');
        $this->assertFalse($c->fresh()->hasTwoFactor());
    }
}
