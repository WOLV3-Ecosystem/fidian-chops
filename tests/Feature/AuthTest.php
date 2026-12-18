<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_admin_pages_redirect_guests_to_login(): void
    {
        foreach (['/admin', '/admin/orders', '/admin/menu', '/admin/staff', '/admin/audit', '/admin/password'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@x.com', 'password' => 'password12345'])->assertNotFound();
        $this->assertSame(0, User::count());
    }

    public function test_active_user_can_sign_in_and_out(): void
    {
        $b = $this->branch();
        $u = $this->staff(Role::Cashier, $b);
        $this->post('/admin/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($u);
        $this->assertNotNull($u->fresh()->last_login_at);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        $u = User::factory()->role(Role::Cashier, $this->branch())->inactive()->create();
        $this->post('/admin/login', ['email' => $u->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_user_deactivated_while_signed_in_is_thrown_out_on_the_next_click(): void
    {
        $u = $this->staff(Role::Cashier, $this->branch());
        $this->actingAs($u)->get('/admin')->assertOk();
        $u->update(['is_active' => false]);
        $this->get('/admin/orders')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_repeated_wrong_passwords_are_throttled(): void
    {
        $u = $this->staff(Role::Cashier, $this->branch());
        RateLimiter::clear(strtolower($u->email).'|127.0.0.1');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => $u->email, 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['email' => $u->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();   // even the right password is refused during the lock-out
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.failed']);
    }

    public function test_role_gated_pages_return_403_for_other_roles(): void
    {
        $b = $this->branch();
        $this->actingAs($this->staff(Role::Cashier, $b));
        $this->get('/admin/audit')->assertForbidden();
        $this->get('/admin/staff')->assertForbidden();
        $this->get('/admin/orders')->assertOk();
    }

    public function test_only_super_admin_sees_the_audit_log(): void
    {
        $b = $this->branch();
        $this->actingAs($this->staff(Role::BranchManager, $b))->get('/admin/audit')->assertForbidden();
        $this->actingAs($this->staff(Role::SuperAdmin))->get('/admin/audit')->assertOk();
    }

    public function test_password_change_requires_the_current_password_and_a_strong_new_one(): void
    {
        $u = $this->staff(Role::Cashier, $this->branch());
        $this->actingAs($u)->put('/admin/password', ['current_password' => 'wrong', 'password' => 'NewPassw0rdStrong', 'password_confirmation' => 'NewPassw0rdStrong'])->assertSessionHasErrors('current_password');
        $this->put('/admin/password', ['current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->put('/admin/password', ['current_password' => 'password', 'password' => 'NewPassw0rdStrong', 'password_confirmation' => 'NewPassw0rdStrong'])->assertSessionHasNoErrors();
        $this->assertTrue(\Hash::check('NewPassw0rdStrong', $u->fresh()->password));
    }
}
