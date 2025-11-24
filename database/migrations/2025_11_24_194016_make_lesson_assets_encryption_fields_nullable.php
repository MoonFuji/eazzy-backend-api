<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_assets', function (Blueprint $table): void {
            $table->text('encrypted_key')->nullable()->change();
            $table->string('key_nonce', 48)->nullable()->change();
            $table->string('iv', 32)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('lesson_assets', function (Blueprint $table): void {
            $table->text('encrypted_key')->nullable(false)->change();
            $table->string('key_nonce', 48)->nullable(false)->change();
            $table->string('iv', 32)->nullable(false)->change();
        });
    }
};
