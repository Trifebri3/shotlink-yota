<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('short_links')) {
            $addedTargetUrl = false;
            $addedSlug = false;
            $addedClicksCount = false;

            Schema::table('short_links', function (Blueprint $table) use (&$addedTargetUrl, &$addedSlug, &$addedClicksCount) {
                if (! Schema::hasColumn('short_links', 'slug')) {
                    $table->string('slug', 100)->nullable()->index();
                    $addedSlug = true;
                }
                if (! Schema::hasColumn('short_links', 'target_url')) {
                    $table->text('target_url')->nullable();
                    $addedTargetUrl = true;
                }
                if (! Schema::hasColumn('short_links', 'title')) {
                    $table->string('title', 180)->nullable();
                }
                if (! Schema::hasColumn('short_links', 'workspace_type')) {
                    $table->string('workspace_type', 30)->default('personal')->index();
                }
                if (! Schema::hasColumn('short_links', 'workspace_ref')) {
                    $table->string('workspace_ref', 120)->nullable();
                }
                if (! Schema::hasColumn('short_links', 'owner_core_user_id')) {
                    $table->uuid('owner_core_user_id')->nullable()->index();
                }
                if (! Schema::hasColumn('short_links', 'owner_name')) {
                    $table->string('owner_name', 120)->nullable();
                }
                if (! Schema::hasColumn('short_links', 'utm_source')) {
                    $table->string('utm_source', 80)->nullable();
                }
                if (! Schema::hasColumn('short_links', 'utm_medium')) {
                    $table->string('utm_medium', 80)->nullable();
                }
                if (! Schema::hasColumn('short_links', 'utm_campaign')) {
                    $table->string('utm_campaign', 80)->nullable();
                }
                if (! Schema::hasColumn('short_links', 'expires_at')) {
                    $table->timestamp('expires_at')->nullable();
                }
                if (! Schema::hasColumn('short_links', 'max_clicks')) {
                    $table->unsignedInteger('max_clicks')->nullable();
                }
                if (! Schema::hasColumn('short_links', 'is_active')) {
                    $table->boolean('is_active')->default(true)->index();
                }
                if (! Schema::hasColumn('short_links', 'clicks_count')) {
                    $table->unsignedBigInteger('clicks_count')->default(0);
                    $addedClicksCount = true;
                }
                if (! Schema::hasColumn('short_links', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }
                if (! Schema::hasColumn('short_links', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });

            // Salin data dari kolom versi lama bila ada
            if ($addedTargetUrl) {
                foreach (['original_url', 'destination_url', 'url', 'long_url'] as $legacyCol) {
                    if (Schema::hasColumn('short_links', $legacyCol)) {
                        DB::statement("UPDATE `short_links` SET `target_url` = `{$legacyCol}` WHERE `target_url` IS NULL");
                        break;
                    }
                }
            }

            if ($addedSlug) {
                foreach (['code', 'short_code', 'alias', 'key'] as $legacyCol) {
                    if (Schema::hasColumn('short_links', $legacyCol)) {
                        DB::statement("UPDATE `short_links` SET `slug` = `{$legacyCol}` WHERE `slug` IS NULL");
                        break;
                    }
                }
            }

            if ($addedClicksCount) {
                foreach (['clicks', 'visits', 'hits'] as $legacyCol) {
                    if (Schema::hasColumn('short_links', $legacyCol)) {
                        DB::statement("UPDATE `short_links` SET `clicks_count` = COALESCE(`{$legacyCol}`, 0)");
                        break;
                    }
                }
            }

            // Pastikan kolom id bertipe CHAR(36) agar kompatibel dengan HasUuids
            if (DB::getDriverName() === 'mysql') {
                $this->ensureUuidColumn('short_links', 'id');
            }
        }

        if (Schema::hasTable('link_clicks')) {
            Schema::table('link_clicks', function (Blueprint $table) {
                if (! Schema::hasColumn('link_clicks', 'short_link_id')) {
                    $table->uuid('short_link_id')->nullable()->index();
                }
                if (! Schema::hasColumn('link_clicks', 'ip_hash')) {
                    $table->string('ip_hash', 64)->nullable();
                }
                if (! Schema::hasColumn('link_clicks', 'device_type')) {
                    $table->string('device_type', 30)->default('desktop');
                }
                if (! Schema::hasColumn('link_clicks', 'referer')) {
                    $table->string('referer', 300)->nullable();
                }
                if (! Schema::hasColumn('link_clicks', 'clicked_at')) {
                    $table->timestamp('clicked_at')->useCurrent()->index();
                }
            });

            if (DB::getDriverName() === 'mysql') {
                $this->ensureUuidColumn('link_clicks', 'id');
                $this->ensureUuidColumn('link_clicks', 'short_link_id', nullable: true);
            }
        }

        if (Schema::hasTable('link_users')) {
            Schema::table('link_users', function (Blueprint $table) {
                if (! Schema::hasColumn('link_users', 'core_user_id')) {
                    $table->uuid('core_user_id')->nullable()->index();
                }
                if (! Schema::hasColumn('link_users', 'yota_id')) {
                    $table->string('yota_id', 30)->default('')->index();
                }
                if (! Schema::hasColumn('link_users', 'full_name')) {
                    $table->string('full_name', 150)->default('');
                }
                if (! Schema::hasColumn('link_users', 'email')) {
                    $table->string('email', 190)->nullable();
                }
                if (! Schema::hasColumn('link_users', 'role')) {
                    $table->string('role', 40)->default('internal_user');
                }
                if (! Schema::hasColumn('link_users', 'remember_token')) {
                    $table->rememberToken();
                }
            });
        }
    }

    private function ensureUuidColumn(string $table, string $column, bool $nullable = false): void
    {
        try {
            $col = DB::selectOne(
                'SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$table, $column]
            );

            if (! $col) {
                return;
            }

            $type = strtolower((string) $col->DATA_TYPE);
            if (in_array($type, ['char', 'varchar'], true)) {
                return;
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            // Hapus foreign key yang menempel pada tabel/kolom ini jika menghalangi ALTER
            $fks = DB::select(
                'SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND ((TABLE_NAME = ? AND COLUMN_NAME = ?) OR (REFERENCED_TABLE_NAME = ? AND REFERENCED_COLUMN_NAME = ?)) AND CONSTRAINT_NAME <> \'PRIMARY\' AND REFERENCED_TABLE_NAME IS NOT NULL',
                [$table, $column, $table, $column]
            );

            foreach ($fks as $fk) {
                try {
                    DB::statement("ALTER TABLE `{$fk->TABLE_NAME}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
                } catch (\Throwable) {
                }
            }

            $nullSql = $nullable ? 'NULL' : 'NOT NULL';
            DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` CHAR(36) {$nullSql}");
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        } catch (\Throwable) {
            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            } catch (\Throwable) {
            }
        }
    }

    public function down(): void
    {
        // Tidak menghapus kolom untuk menjaga keamanan data produksi
    }
};
