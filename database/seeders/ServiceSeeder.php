<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;

class ServiceSeeder extends Seeder
{
    public function run()
    {
        // فئات رئيسية
        $ac = Service::create(['name_ar' => 'مكيفات', 'name_en' => 'AC', 'type' => 'main']);
        $plumbing = Service::create(['name_ar' => 'سباكة', 'name_en' => 'Plumbing', 'type' => 'main']);
        $electric = Service::create(['name_ar' => 'كهرباء', 'name_en' => 'Electricity', 'type' => 'main']);

        // فئات فرعية تحت مكيفات
        $split = Service::create(['name_ar' => 'سبليت', 'name_en' => 'Split', 'type' => 'sub', 'parent_id' => $ac->id]);
        $window = Service::create(['name_ar' => 'شباك', 'name_en' => 'Window', 'type' => 'sub', 'parent_id' => $ac->id]);
        $central = Service::create(['name_ar' => 'مركزي', 'name_en' => 'Central', 'type' => 'sub', 'parent_id' => $ac->id]);

        // فئات فرعية أخرى (اختياري)
        $pipes = Service::create(['name_ar' => 'مواسير', 'name_en' => 'Pipes', 'type' => 'sub', 'parent_id' => $plumbing->id]);
        $wiring = Service::create(['name_ar' => 'تمديدات', 'name_en' => 'Wiring', 'type' => 'sub', 'parent_id' => $electric->id]);

        // خدمات صيانة تحت سبليت
        Service::create(['name_ar' => 'مكيف لا يعمل', 'name_en' => 'Not Cooling', 'type' => 'maintenance', 'parent_id' => $split->id, 'price' => 150]);
        Service::create(['name_ar' => 'نقل وتركيب مكيف', 'name_en' => 'Move & Install', 'type' => 'maintenance', 'parent_id' => $split->id, 'price' => 300]);
        Service::create(['name_ar' => 'تسريب ماء', 'name_en' => 'Water Leak', 'type' => 'maintenance', 'parent_id' => $split->id, 'price' => 120]);

        // تحت شباك
        Service::create(['name_ar' => 'مكيف لا يعمل', 'name_en' => 'Not Cooling', 'type' => 'maintenance', 'parent_id' => $window->id, 'price' => 100]);

        // تحت مواسير
        Service::create(['name_ar' => 'انسداد', 'name_en' => 'Clog', 'type' => 'maintenance', 'parent_id' => $pipes->id, 'price' => 80]);
    }
}