<?php

namespace App\Modules\Settings\Database\Seeders;

use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = app(SettingsService::class);

        foreach ($settings->defaults() as $key => $definition) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                [
                    'value' => $definition['value'],
                    'type' => $definition['type'],
                    'group' => $definition['group'],
                ],
            );
        }
    }
}
