<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('featured_announcement_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('announcement_type', 20);
            $table->unsignedBigInteger('announcement_id');
            $table->string('plan', 20);
            $table->decimal('amount', 8, 2);
            $table->string('status', 20)->default('pending');
            $table->string('payment_reference')->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['announcement_type', 'announcement_id', 'status'], 'featured_announcement_lookup_idx');
            $table->index(['seller_user_id', 'status'], 'featured_seller_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('featured_announcement_payments');
    }
};