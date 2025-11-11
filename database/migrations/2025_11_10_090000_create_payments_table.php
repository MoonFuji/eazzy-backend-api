<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('offer_id')->constrained('offers')->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('provider', 50)->default('mock');
            $table->string('reference', 100)->unique();
            $table->string('status', 25)->default('succeeded'); // initiated, succeeded, failed
            $table->timestamp('paid_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'offer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
