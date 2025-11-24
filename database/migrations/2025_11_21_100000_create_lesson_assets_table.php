<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->string('source_path')->nullable();
            $table->string('manifest_path');
            $table->string('segment_prefix');
            $table->text('encrypted_key')->nullable();
            $table->string('key_nonce', 48)->nullable();
            $table->string('iv', 32)->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedInteger('file_size_mb')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->string('transcode_status', 30)->default('pending');
            $table->string('thumbnail_path')->nullable();
            $table->unsignedInteger('segment_count')->default(0);
            $table->text('transcode_log')->nullable();
            $table->timestamps();

            $table->unique('lesson_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_assets');
    }
};
