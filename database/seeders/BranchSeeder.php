<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $site = json_decode(file_get_contents(database_path('data/site.json')), true);
        foreach ($site['branches'] as $b) {
            Branch::updateOrCreate(['slug' => $b['id']], [
                'name' => $b['name'], 'short_name' => $b['short'], 'address' => $b['address'],
                'phone' => $b['phone'], 'whatsapp' => $b['whatsapp'],
            ]);
        }
    }
}
