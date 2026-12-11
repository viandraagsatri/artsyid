<?php

namespace Database\Seeders;


use App\Models\CommissionMenu;
use App\Models\CommissionSample;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        CommissionMenu::factory()->count(20)->create();
        CommissionSample::factory()->count(50)->create();
    }
}
