<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('level');
            $table->string('offer_type', 20);           // semester, annual
            $table->string('semester', 10)->nullable(); // only for semester offers
            $table->unsignedInteger('price_cents')->default(0);
            $table->timestamps();
        });

        Schema::create('offer_module', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('offer_id')->constrained('offers')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['offer_id', 'module_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_module');
        Schema::dropIfExists('offers');
    }
};
