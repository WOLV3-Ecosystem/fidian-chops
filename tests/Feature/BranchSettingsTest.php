<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\BranchSettings;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class BranchSettingsTest extends TestCase
{
    public function test_a_manager_can_pause_orders_and_the_website_then_refuses_them(): void
    {
        $this->fakePaystack();
        $b = $this->branch();
        $this->menuFor($b);
        $mgr = $this->staff(Role::BranchManager, $b);

        Livewire::actingAs($mgr)->test(BranchSettings::class)->call('toggleAcceptingOrders');
        $this->assertFalse($b->fresh()->accepts_orders);
        $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]]))->assertStatus(409);
        $this->assertDatabaseHas('audit_logs', ['action' => 'branch.accepting_orders', 'user_id' => $mgr->id]);

        Livewire::actingAs($mgr)->test(BranchSettings::class)->call('toggleAcceptingOrders');
        $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]]))->assertOk();
    }

    public function test_a_manager_saves_fee_hours_and_inbox_and_the_menu_api_reflects_them(): void
    {
        $b = $this->branch();
        Livewire::actingAs($this->staff(Role::BranchManager, $b))->test(BranchSettings::class)
            ->set('deliveryFee', 700)->set('alertEmail', 'orders@branch.test')->set('hoursText', 'Mon-Sat 8am-9pm')->call('save')->assertHasNoErrors();
        $b->refresh();
        $this->assertSame(700, $b->delivery_fee_ngn);
        $this->assertSame('orders@branch.test', $b->alert_email);
        $this->getJson("/api/menu/{$b->slug}")->assertJsonPath('branch.hours', 'Mon-Sat 8am-9pm')->assertJsonPath('branch.delivery_fee', 700);
    }

    public function test_invalid_values_are_rejected(): void
    {
        $b = $this->branch();
        Livewire::actingAs($this->staff(Role::BranchManager, $b))->test(BranchSettings::class)
            ->set('deliveryFee', -1)->set('alertEmail', 'nope')->call('save')->assertHasErrors(['deliveryFee', 'alertEmail']);
    }

    public function test_cashier_and_kitchen_cannot_open_branch_settings(): void
    {
        $b = $this->branch();
        foreach ([Role::Cashier, Role::Kitchen] as $role) {
            $this->actingAs($this->staff($role, $b))->get('/admin/branch')->assertForbidden();
        }
    }

    public function test_a_manager_cannot_touch_another_branch_by_tampering(): void
    {
        $a = $this->branch('branch-a');
        $other = $this->branch('branch-b');
        Livewire::actingAs($this->staff(Role::BranchManager, $a))->test(BranchSettings::class)->set('branchId', $other->id)->assertForbidden();
        $this->assertTrue($other->fresh()->accepts_orders);
    }

    public function test_super_admin_recovery_command_only_works_for_super_admins(): void
    {
        $admin = $this->staff(Role::SuperAdmin);
        $admin->update(['is_active' => false]);
        $cashier = $this->staff(Role::Cashier, $this->branch());

        $this->artisan('admin:reset-password', ['email' => $cashier->email])->assertFailed();
        $this->artisan('admin:reset-password', ['email' => $admin->email])->assertSuccessful();
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertFalse(\Hash::check('password', $admin->fresh()->password));
        $this->assertTrue(User::find($cashier->id)->is_active);
    }
}
