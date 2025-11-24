<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_downloads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->string('device_id', 191);
            $table->string('license_token_hash', 64)->nullable();
            $table->uuid('license_jti')->nullable();
            $table->string('license_key_hash', 64)->nullable();
            $table->timestamp('license_expires_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamp('checksum_verified_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revocation_reason', 191)->nullable();
            $table->unsignedBigInteger('bytes_total')->nullable();
            $table->unsignedBigInteger('bytes_downloaded')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->string('network_state', 32)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'lesson_id', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_downloads');
    }
};
