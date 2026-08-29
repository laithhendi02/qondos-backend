<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingSeeder extends Seeder
{
    public function run()
    {
        Setting::create(['key' => 'maintenance_fee_percent', 'value' => '15']);
        Setting::create(['key' => 'special_fee_percent', 'value' => '15']);
        Setting::create(['key' => 'max_debt_limit', 'value' => '500']);
        Setting::create(['key' => 'max_distance_km', 'value' => '50']);
    }
}