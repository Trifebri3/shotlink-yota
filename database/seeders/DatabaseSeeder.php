<?php

namespace Database\Seeders;

use App\Models\LinkUser;
use App\Models\ShortLink;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = LinkUser::updateOrCreate(
            ['email' => 'trifebriansah321@gmail.com'],
            [
                'core_user_id' => (string) Str::uuid(),
                'yota_id' => 'YT-000001',
                'full_name' => 'Tri Febriansyah',
                'role' => 'super_admin',
            ]
        );

        $samples = [
            ['slug' => 'magang', 'target_url' => 'https://form.siyota.or.id/f/magang-siyota-2027', 'title' => 'Pendaftaran Magang SIYOTA 2027', 'workspace_type' => 'campaign', 'workspace_ref' => 'Recruitment 2027', 'utm_campaign' => 'magang2027'],
            ['slug' => 'volunteer', 'target_url' => 'https://hub.siyota.or.id/bergabung', 'title' => 'Rekrutmen Volunteer YOTA', 'workspace_type' => 'organization', 'workspace_ref' => 'YOTA Hub', 'utm_campaign' => 'volunteer'],
            ['slug' => 'yota2027', 'target_url' => 'https://siyota.or.id/transparansi-dampak', 'title' => 'Portal Transparansi & Dampak YOTA 2027', 'workspace_type' => 'project', 'workspace_ref' => 'PRJ-YSBA-2026', 'utm_campaign' => 'transparansi'],
        ];

        foreach ($samples as $s) {
            ShortLink::firstOrCreate(
                ['slug' => $s['slug']],
                [
                    ...$s,
                    'owner_core_user_id' => $user->core_user_id,
                    'owner_name' => $user->full_name,
                    'is_active' => true,
                ]
            );
        }
    }
}
