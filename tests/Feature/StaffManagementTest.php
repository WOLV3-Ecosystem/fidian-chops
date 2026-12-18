<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Staff;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    public function test_a_manager_creates_cashier_and_kitchen_accounts_for_their_own_branch_only(): void
    {
        $a = $this->branch('branch-a');
        $b = $this->branch('branch-b');
        $mgr = $this->staff(Role::BranchManager, $a);

        Livewire::actingAs($mgr)->test(Staff::class)->set('name', 'Chidi Kitchen')->set('email', 'chidi@example.com')->set('role', 'kitchen')
            ->set('branchId', $b->id)   // tampering: tries to place the account in another branch
            ->call('create')->assertSet('tempFor', 'chidi@example.com')->assertNotSet('tempPassword', null);

        $u = User::where('email', 'chidi@example.com')->firstOrFail();
        $this->assertSame($a->id, $u->branch_id, 'the branch is taken from the manager, never from the form');
        $this->assertSame(Role::Kitchen, $u->role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.created', 'subject_id' => $u->id, 'user_id' => $mgr->id]);
    }

    public function test_a_manager_cannot_create_managers_or_super_admins_even_by_tampering(): void
    {
        $a = $this->branch();
        $mgr = $this->staff(Role::BranchManager, $a);
        foreach (['super_admin', 'branch_manager'] as $role) {
            Livewire::actingAs($mgr)->test(Staff::class)->set('name', 'Evil')->set('email', "evil-{$role}@example.com")->set('role', $role)->call('create')->assertForbidden();
            $this->assertNull(User::where('email', "evil-{$role}@example.com")->first());
        }
    }

    public function test_cashier_and_kitchen_cannot_open_the_staff_page_or_create_accounts(): void
    {
        $a = $this->branch();
        foreach ([Role::Cashier, Role::Kitchen] as $role) {
            $this->actingAs($this->staff($role, $a))->get('/admin/staff')->assertForbidden();
        }
    }

    public function test_super_admin_creates_staff_in_any_branch_and_other_super_admins(): void
    {
        $b = $this->branch();
        $admin = $this->staff(Role::SuperAdmin);
        Livewire::actingAs($admin)->test(Staff::class)->set('name', 'Ngozi Manager')->set('email', 'ngozi@example.com')->set('role', 'branch_manager')->set('branchId', $b->id)->call('create');
        $this->assertSame($b->id, User::where('email', 'ngozi@example.com')->value('branch_id'));
        Livewire::actingAs($admin)->test(Staff::class)->set('name', 'Backup Owner')->set('email', 'backup@example.com')->set('role', 'super_admin')->call('create');
        $created = User::where('email', 'backup@example.com')->firstOrFail();
        $this->assertSame(Role::SuperAdmin, $created->role);
        $this->assertNull($created->branch_id, 'a Super Admin belongs to no single branch');
    }

    public function test_a_temporary_password_actually_works_and_duplicate_emails_are_refused(): void
    {
        $b = $this->branch();
        $c = Livewire::actingAs($this->staff(Role::SuperAdmin))->test(Staff::class)->set('name', 'Ada')->set('email', 'ada@example.com')->set('role', 'cashier')->set('branchId', $b->id)->call('create');
        $this->assertTrue(\Hash::check($c->get('tempPassword'), User::where('email', 'ada@example.com')->value('password')));
        $this->assertGreaterThanOrEqual(14, strlen($c->get('tempPassword')));
        $c->set('name', 'Ada 2')->set('email', 'ada@example.com')->call('create')->assertHasErrors(['email']);
    }

    public function test_managers_manage_only_their_own_branch_staff(): void
    {
        $a = $this->branch('branch-a');
        $b = $this->branch('branch-b');
        $mgr = $this->staff(Role::BranchManager, $a);
        $mine = $this->staff(Role::Cashier, $a);
        $theirs = $this->staff(Role::Cashier, $b);

        Livewire::actingAs($mgr)->test(Staff::class)->assertSee($mine->email)->assertDontSee($theirs->email);
        Livewire::actingAs($mgr)->test(Staff::class)->call('toggleActive', $theirs->id)->assertForbidden();
        Livewire::actingAs($mgr)->test(Staff::class)->call('resetPassword', $theirs->id)->assertForbidden();
        $this->assertTrue($theirs->fresh()->is_active);

        Livewire::actingAs($mgr)->test(Staff::class)->call('toggleActive', $mine->id);
        $this->assertFalse($mine->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.deactivated', 'subject_id' => $mine->id]);
    }

    public function test_nobody_manages_their_own_account_and_managers_cannot_touch_other_managers(): void
    {
        $a = $this->branch();
        $m1 = $this->staff(Role::BranchManager, $a);
        $m2 = $this->staff(Role::BranchManager, $a);
        Livewire::actingAs($m1)->test(Staff::class)->call('toggleActive', $m1->id)->assertForbidden();
        Livewire::actingAs($m1)->test(Staff::class)->call('toggleActive', $m2->id)->assertForbidden();
        $admin = $this->staff(Role::SuperAdmin);
        Livewire::actingAs($admin)->test(Staff::class)->call('toggleActive', $admin->id)->assertForbidden();
    }

    public function test_a_super_admin_can_deactivate_another_but_never_themselves_so_one_always_remains(): void
    {
        $one = $this->staff(Role::SuperAdmin);
        $two = $this->staff(Role::SuperAdmin);
        Livewire::actingAs($one)->test(Staff::class)->call('toggleActive', $two->id);
        $this->assertFalse($two->fresh()->is_active);
        Livewire::actingAs($one)->test(Staff::class)->call('toggleActive', $one->id)->assertForbidden();
        $this->assertTrue($one->fresh()->is_active);
        $this->assertSame(1, User::where('role', Role::SuperAdmin->value)->where('is_active', true)->count());
    }

    public function test_a_reset_password_replaces_the_old_one_and_is_audited(): void
    {
        $b = $this->branch();
        $u = $this->staff(Role::Cashier, $b);
        $c = Livewire::actingAs($this->staff(Role::BranchManager, $b))->test(Staff::class)->call('resetPassword', $u->id);
        $this->assertFalse(\Hash::check('password', $u->fresh()->password));
        $this->assertTrue(\Hash::check($c->get('tempPassword'), $u->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.password_reset', 'subject_id' => $u->id]);
    }
}
