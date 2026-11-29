<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::query()->updateOrCreate(['key' => 'credits'], ['value' => '100']);
        Setting::query()->updateOrCreate(['key' => 'apply_fee'], ['value' => '10']);
        Setting::query()->updateOrCreate(['key' => 'unlock_fee'], ['value' => '15']);
        Setting::query()->updateOrCreate(['key' => 'site_name'], ['value' => 'টিউশনসেবা']);
    }
}
