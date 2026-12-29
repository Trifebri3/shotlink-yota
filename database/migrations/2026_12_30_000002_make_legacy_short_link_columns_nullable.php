<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CURRENT_COLUMNS = [
        'short_links' => [
            'id', 'slug', 'target_url', 'title', 'workspace_type', 'workspace_ref',
            'owner_core_user_id', 'owner_name', 'utm_source', 'utm_medium', 'utm_campaign',
            'expires_at', 'max_clicks', 'is_active', 'clicks_count', 'created_at', 'updated_at',
        ],
        'link_clicks' => [
            'id', 'short_link_id', 'ip_hash', 'device_type', 'referer', 'clicked_at',
        ],
        'link_users' => [
            'id', 'core_user_id', 'yota_id', 'full_name', 'email', 'role',
            'remember_token', 'created_at', 'updated_at',
        ],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::CURRENT_COLUMNS as $table => $expectedColumns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columns = DB::select(
                'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$table]
            );

            foreach ($columns as $col) {
                $name = (string) $col->COLUMN_NAME;

                // Hanya ubah kolom legacy (di luar skema aktif) yang wajib isi tanpa default
                if (in_array($name, $expectedColumns, true)) {
                    continue;
                }

                if (strtoupper((string) $col->IS_NULLABLE) === 'NO' && $col->COLUMN_DEFAULT === null) {
                    $type = (string) $col->COLUMN_TYPE;
                    try {
                        DB::statement("ALTER TABLE `{$table}` MODIFY `{$name}` {$type} NULL DEFAULT NULL");
                    } catch (\Throwable) {
                        // Untuk kolom TEXT/BLOB yang tidak mendukung DEFAULT NULL pada beberapa versi MySQL
                        try {
                            DB::statement("ALTER TABLE `{$table}` MODIFY `{$name}` {$type} NULL");
                        } catch (\Throwable) {
                        }
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan constraint NOT NULL pada kolom legacy
    }
};
