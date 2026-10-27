<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->timestamp('suspended_at')->nullable();
            $table->foreignId('suspended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('suspension_reason', 500)->nullable();
        });

        foreach (['products', 'services'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->timestamp('admin_suspended_at')->nullable();
                $table->foreignId('admin_suspended_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('admin_suspension_reason', 500)->nullable();
            });
        }

        Schema::create('admin_action_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 50);
            $table->string('subject_type', 30);
            $table->unsignedBigInteger('subject_id');
            $table->json('details')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id', 'created_at'], 'admin_audit_subject_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_action_logs');

        foreach (['products', 'services'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('admin_suspended_by');
                $table->dropColumn(['admin_suspended_at', 'admin_suspension_reason']);
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('suspended_by');
            $table->dropColumn(['is_admin', 'suspended_at', 'suspension_reason']);
        });
    }
};
