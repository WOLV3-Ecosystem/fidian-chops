<?php

namespace Tests\Feature;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Livewire\Admin\Reports;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsAndHeadersTest extends TestCase
{
    public function test_security_headers_are_sent_and_staff_pages_are_never_cached(): void
    {
        $r = $this->get('/admin/login');
        $r->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->assertNull($this->get('http://localhost/admin/login')->headers->get('Strict-Transport-Security'), 'no HSTS over plain http');
        $this->assertStringContainsString('max-age=31536000', (string) $this->get('https://localhost/admin/login')->headers->get('Strict-Transport-Security'));
    }

    private function sales(): array
    {
        $a = $this->branch('branch-a');
        $b = $this->branch('branch-b');
        $mk = function ($branch, $status, $total, $f = Fulfilment::Pickup, $when = null) {
            $o = $this->order($branch, $status, $f, $total);
            $o->update(['paid_at' => $when ?? now()]);

            return $o;
        };
        $mk($a, OrderStatus::Completed, 4000);
        $mk($a, OrderStatus::Paid, 6000, Fulfilment::Delivery);
        $mk($a, OrderStatus::Cancelled, 9000);                 // not a sale
        $mk($a, OrderStatus::Refunded, 3000);                  // refunded, not a sale
        $mk($a, OrderStatus::Completed, 7000, when: now()->subDays(40));   // outside the default range
        $mk($b, OrderStatus::Completed, 2500);

        return [$a, $b];
    }

    public function test_the_numbers_are_right_and_only_count_real_sales(): void
    {
        [$a, $b] = $this->sales();
        $c = Livewire::actingAs($this->staff(Role::SuperAdmin))->test(Reports::class);
        $c->assertSee('₦12,500')->assertSee('Refunded: ₦3,000')->assertSee('Cancelled orders: 1');   // 4000 + 6000 + 2500
        $c->set('branchId', $a->id)->assertSee('₦10,000')->assertSee('Reports · Branch-a');
        $c->set('branchId', null)->set('from', now()->subDays(60)->toDateString())->assertSee('₦19,500');   // adds the 7,000 order
    }

    public function test_a_manager_sees_only_their_own_branch_and_cannot_widen_the_filter(): void
    {
        [$a, $b] = $this->sales();
        $mgr = $this->staff(Role::BranchManager, $a);
        Livewire::actingAs($mgr)->test(Reports::class)->assertSee('₦10,000')->assertDontSee('₦12,500');
        Livewire::actingAs($mgr)->test(Reports::class)->set('branchId', $b->id)->assertForbidden();
        Livewire::actingAs($mgr)->test(Reports::class)->set('branchId', null)->assertForbidden();
    }

    public function test_cashier_and_kitchen_have_no_reports(): void
    {
        $a = $this->branch();
        foreach ([Role::Cashier, Role::Kitchen] as $role) {
            Livewire::actingAs($this->staff($role, $a))->test(Reports::class)->assertForbidden();
            $this->actingAs($this->staff($role, $a))->get('/admin/reports')->assertForbidden();
        }
    }

    public function test_top_dishes_and_date_validation(): void
    {
        [$a] = $this->sales();
        $c = Livewire::actingAs($this->staff(Role::BranchManager, $a))->test(Reports::class);
        $c->assertSee('Jollof Rice');
        $c->set('from', 'garbage')->assertSee('Choose a valid date range');
        $c->set('from', now()->toDateString())->set('to', now()->subDay()->toDateString())->assertSee('Choose a valid date range');
        $c->call('preset', 'today')->assertDontSee('Choose a valid date range');
    }
}
