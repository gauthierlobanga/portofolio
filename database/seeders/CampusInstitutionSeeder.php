<?php

namespace Database\Seeders;

use App\Models\CampusInstitution;
use App\Support\CampusInstitutionCatalog;
use Illuminate\Database\Seeder;

class CampusInstitutionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $order = 0;

        foreach (CampusInstitutionCatalog::defaults() as $index => $institution) {
            CampusInstitution::query()->firstOrCreate(
                ['slug' => $index],
                [
                    'label' => $institution['label'],
                    'description' => $institution['description'],
                    'logo_key' => $institution['logo'],
                    'sort_order' => $order++,
                    'is_active' => true,
                ],
            );
        }
    }
}
