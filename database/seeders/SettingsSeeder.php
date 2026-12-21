<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'cuti_quota_days', 'value' => 12, 'group' => 'number'],
            ['key' => 'sick_without_letter_cuts_balance', 'value' => false, 'group' => 'bool'],
            ['key' => 'approval_threshold', 'value' => 1000000, 'group' => 'number'],
            ['key' => 'attendance_radius_default', 'value' => 150, 'group' => 'number'],
            ['key' => 'photo_retention_months', 'value' => 2, 'group' => 'number'],
            ['key' => 'late_tolerance_minutes', 'value' => 5, 'group' => 'number'],
            ['key' => 'early_tolerance_minutes', 'value' => 5, 'group' => 'number'],
            ['key' => 'auto_checkout_grace_minutes', 'value' => 30, 'group' => 'number'],
            ['key' => 'evaluation_criteria', 'value' => json_encode([
                'Kedisiplinan',
                'Kualitas Kerja',
                'Kerja Sama',
                'Inisiatif',
                'Kehadiran',
            ], JSON_UNESCAPED_UNICODE), 'group' => 'json'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                ['value' => (string) $setting['value'], 'group' => $setting['group']],
            );
        }
    }
}
