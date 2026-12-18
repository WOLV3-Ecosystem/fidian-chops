<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    public function test_an_active_user_gets_a_reset_link_pointing_at_the_admin_area(): void
    {
        Notification::fake();
        $u = $this->staff(Role::Cashier, $this->branch());
        $this->post('/admin/forgot-password', ['email' => $u->email])->assertSessionHas('status');
        Notification::assertSentTo($u, ResetPassword::class, function ($n) use ($u) {
            $url = $n->toMail($u)->actionUrl;

            return str_contains($url, '/admin/reset-password/') && str_contains($url, urlencode($u->email));
        });
    }

    public function test_the_answer_is_identical_for_unknown_and_deactivated_emails_so_accounts_cannot_be_discovered(): void
    {
        Notification::fake();
        $gone = User::factory()->role(Role::Cashier, $this->branch())->inactive()->create();
        $a = $this->post('/admin/forgot-password', ['email' => 'nobody@example.com'])->getSession()->get('status');
        $b = $this->post('/admin/forgot-password', ['email' => $gone->email])->getSession()->get('status');
        $this->assertSame($a, $b);
        Notification::assertNothingSent();
    }

    public function test_a_valid_link_sets_a_new_strong_password_once(): void
    {
        $u = $this->staff(Role::Cashier, $this->branch());
        $token = Password::createToken($u);
        $this->post('/admin/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'weak', 'password_confirmation' => 'weak'])->assertSessionHasErrors('password');
        $this->post('/admin/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'BrandNewPassw0rd', 'password_confirmation' => 'BrandNewPassw0rd'])->assertRedirect('/admin/login');
        $this->assertTrue(\Hash::check('BrandNewPassw0rd', $u->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.password_reset_email', 'subject_id' => $u->id]);
        $this->post('/admin/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'AnotherPassw0rd1', 'password_confirmation' => 'AnotherPassw0rd1'])->assertSessionHasErrors('email');
    }

    public function test_a_bad_token_or_a_deactivated_account_cannot_reset(): void
    {
        $u = $this->staff(Role::Cashier, $this->branch());
        $this->post('/admin/reset-password', ['token' => 'bogus', 'email' => $u->email, 'password' => 'BrandNewPassw0rd', 'password_confirmation' => 'BrandNewPassw0rd'])->assertSessionHasErrors('email');
        $token = Password::createToken($u);
        $u->update(['is_active' => false]);
        $this->post('/admin/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'BrandNewPassw0rd', 'password_confirmation' => 'BrandNewPassw0rd'])->assertSessionHasErrors('email');
        $this->assertFalse(\Hash::check('BrandNewPassw0rd', $u->fresh()->password));
    }

    public function test_resetting_a_password_does_not_switch_off_two_step(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $token = Password::createToken($admin);
        $this->post('/admin/reset-password', ['token' => $token, 'email' => $admin->email, 'password' => 'BrandNewPassw0rd', 'password_confirmation' => 'BrandNewPassw0rd']);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'BrandNewPassw0rd'])->assertRedirect('/admin/two-factor');
    }
}
