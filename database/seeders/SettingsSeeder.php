<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'izin_with_attachment_exempts_quota', 'value' => true, 'group' => 'bool'],
            ['key' => 'cuti_quota_days', 'value' => 12, 'group' => 'number'],
            ['key' => 'approval_threshold', 'value' => 1000000, 'group' => 'number'],
            ['key' => 'attendance_radius_default', 'value' => 150, 'group' => 'number'],
            ['key' => 'photo_retention_months', 'value' => 2, 'group' => 'number'],
            ['key' => 'item_photo_retention_months', 'value' => 12, 'group' => 'number'],
            ['key' => 'checkin_late_limit_minutes', 'value' => 30, 'group' => 'number'],
            ['key' => 'checkout_reason_grace_minutes', 'value' => 30, 'group' => 'number'],
            ['key' => 'checkout_max_days', 'value' => 7, 'group' => 'number'],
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
