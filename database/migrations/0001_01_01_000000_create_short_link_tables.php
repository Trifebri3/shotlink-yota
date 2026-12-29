<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('user_id', 36)->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        } elseif (DB::getDriverName() === 'mysql') {
            try {
                DB::statement('ALTER TABLE `sessions` MODIFY `user_id` VARCHAR(36) NULL');
            } catch (\Throwable) {
            }
        }

        if (! Schema::hasTable('link_users')) {
            Schema::create('link_users', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('core_user_id')->unique();
                $table->string('yota_id', 30)->index();
                $table->string('full_name', 150);
                $table->string('email', 190)->unique();
                $table->string('role', 40)->default('internal_user');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('short_links')) {
            Schema::create('short_links', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('slug', 100)->unique();
                $table->text('target_url');
                $table->string('title', 180)->nullable();
                $table->string('workspace_type', 30)->default('personal')->index(); // personal | organization | project | campaign
                $table->string('workspace_ref', 120)->nullable();
                $table->uuid('owner_core_user_id')->nullable()->index();
                $table->string('owner_name', 120)->nullable();
                $table->string('utm_source', 80)->nullable();
                $table->string('utm_medium', 80)->nullable();
                $table->string('utm_campaign', 80)->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->unsignedInteger('max_clicks')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedBigInteger('clicks_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('link_clicks')) {
            Schema::create('link_clicks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('short_link_id')->constrained('short_links')->cascadeOnDelete();
                $table->string('ip_hash', 64)->nullable();
                $table->string('device_type', 30)->default('desktop');
                $table->string('referer', 300)->nullable();
                $table->timestamp('clicked_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('link_clicks');
        Schema::dropIfExists('short_links');
        Schema::dropIfExists('link_users');
        Schema::dropIfExists('sessions');
    }
};
