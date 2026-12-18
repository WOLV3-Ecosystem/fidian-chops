<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Imports the approved menu. A dish that appears several times in the source data (different price or
 * branch list per entry) becomes ONE dish with a per-branch price override where the branch differs.
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = json_decode(file_get_contents(database_path('data/menu.json')), true);
        $branches = Branch::all()->keyBy('slug');

        DB::transaction(function () use ($menu, $branches) {
            foreach ($menu as $ci => $cat) {
                $category = Category::updateOrCreate(['slug' => $cat['id']], ['title' => $cat['title'], 'sort' => $ci]);

                $groups = [];
                foreach ($cat['items'] as $entry) {
                    $groups[$entry['name']][] = $entry;
                }

                $sort = 0;
                foreach ($groups as $name => $entries) {
                    $base = min(array_column($entries, 'from'));
                    $max = max(array_map(fn ($e) => $e['to'] ?? 0, $entries));

                    $item = MenuItem::updateOrCreate(
                        ['category_id' => $category->id, 'name' => $name],
                        ['base_price_ngn' => $base, 'range_max_ngn' => $max ?: null, 'is_active' => true, 'sort' => $sort++],
                    );

                    $sold = [];
                    foreach ($entries as $entry) {
                        $slugs = $entry['branches'] ?? $branches->keys()->all();
                        foreach ($slugs as $slug) {
                            if (! isset($branches[$slug])) {
                                continue;
                            }
                            $sold[$slug] = true;
                            BranchMenuItem::updateOrCreate(
                                ['branch_id' => $branches[$slug]->id, 'menu_item_id' => $item->id],
                                ['is_listed' => true, 'price_override_ngn' => $entry['from'] !== $base ? $entry['from'] : null],
                            );
                        }
                    }
                    foreach ($branches as $slug => $branch) {
                        if (! isset($sold[$slug])) {
                            BranchMenuItem::updateOrCreate(['branch_id' => $branch->id, 'menu_item_id' => $item->id], ['is_listed' => false]);
                        }
                    }
                }
            }
        });
    }
}
