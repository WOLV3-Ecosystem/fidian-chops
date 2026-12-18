<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\MenuItem;
use Database\Seeders\BranchSeeder;
use Database\Seeders\MenuSeeder;
use Tests\TestCase;

class SeedDataTest extends TestCase
{
    public function test_the_approved_menu_is_imported_faithfully(): void
    {
        $this->seed([BranchSeeder::class, MenuSeeder::class]);
        $menu = json_decode(file_get_contents(database_path('data/menu.json')), true);

        $this->assertSame(3, Branch::count());
        $names = collect($menu)->flatMap(fn ($c) => collect($c['items'])->pluck('name'))->unique();
        $this->assertSame($names->count(), MenuItem::count(), 'one dish per distinct name');

        // every source entry is on the right branch's menu
        foreach ($menu as $cat) {
            foreach ($cat['items'] as $e) {
                $slugs = $e['branches'] ?? Branch::pluck('slug')->all();
                foreach ($slugs as $slug) {
                    $entry = BranchMenuItem::whereHas('branch', fn ($q) => $q->where('slug', $slug))->whereHas('item', fn ($q) => $q->where('name', $e['name']))->first();
                    $this->assertTrue($entry->is_listed, "{$e['name']} should be listed at {$slug}");
                    $this->assertSame($e['from'], $entry->effectivePrice(), "{$e['name']} price at {$slug}");
                }
            }
        }
    }

    public function test_branch_specific_differences_survive_the_import(): void
    {
        $this->seed([BranchSeeder::class, MenuSeeder::class]);
        $price = fn ($dish, $slug) => BranchMenuItem::whereHas('branch', fn ($q) => $q->where('slug', $slug))->whereHas('item', fn ($q) => $q->where('name', $dish))->first();

        $this->assertSame(3500, $price('Chinese Fried Rice', 'old-airport')->effectivePrice());
        $this->assertSame(3000, $price('Chinese Fried Rice', 'state-lowcost')->effectivePrice());
        $this->assertFalse($price('Chinese Fried Rice', 'jenta-mekeri')->is_listed);
        $this->assertTrue($price('Indomie and Egg', 'jenta-mekeri')->is_listed);
        $this->assertFalse($price('Indomie and Egg', 'old-airport')->is_listed);
        $this->assertSame(1000, $price('Sandwich', 'jenta-mekeri')->effectivePrice());
        $this->assertSame(1500, $price('Sandwich', 'old-airport')->effectivePrice());
        $this->assertTrue($price('Zayith Greek Yoghurt', 'old-airport')->is_listed);
        $this->assertFalse($price('Zayith Greek Yoghurt', 'state-lowcost')->is_listed);
    }

    public function test_ranged_dishes_are_flagged_as_not_payable_online_until_sizes_exist(): void
    {
        $this->seed([BranchSeeder::class, MenuSeeder::class]);
        $chicken = MenuItem::where('name', 'Chicken')->firstOrFail();
        $this->assertSame(3000, $chicken->base_price_ngn);
        $this->assertSame(5500, $chicken->range_max_ngn);
        $this->assertTrue($chicken->needsSize());
        $this->assertFalse(MenuItem::where('name', 'Jollof Rice')->firstOrFail()->needsSize());
    }

    public function test_seeding_twice_does_not_duplicate_anything(): void
    {
        $this->seed([BranchSeeder::class, MenuSeeder::class]);
        $dishes = MenuItem::count();
        $entries = BranchMenuItem::count();
        $this->seed([BranchSeeder::class, MenuSeeder::class]);
        $this->assertSame($dishes, MenuItem::count());
        $this->assertSame($entries, BranchMenuItem::count());
    }

    public function test_the_super_admin_seeder_refuses_weak_or_missing_passwords(): void
    {
        putenv('SUPERADMIN_EMAIL=owner@example.com');
        putenv('SUPERADMIN_PASSWORD=short');
        $_ENV['SUPERADMIN_EMAIL'] = 'owner@example.com';
        $_ENV['SUPERADMIN_PASSWORD'] = 'short';
        $this->seed(\Database\Seeders\SuperAdminSeeder::class);
        $this->assertSame(0, \App\Models\User::count());
    }
}
