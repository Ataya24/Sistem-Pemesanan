<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value')->nullable();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('project_number', 50)->unique('uq_projects_number');
            $table->string('project_name', 255);
            $table->string('customer_name', 255);
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->text('customer_address')->nullable();
            $table->string('quotation_number', 50)->nullable();
            $table->string('po_number', 50)->nullable();
            $table->date('po_date')->nullable()->index('idx_projects_po_date');
            $table->string('invoice_number', 50)->nullable();
            $table->date('delivery_date')->nullable();
            $table->decimal('total_payment_exclude_ppn', 15, 2)->default(0.00);
            $table->decimal('ppn_rate', 5, 2)->default(11.00);
            $table->decimal('dp_90_percent', 15, 2)->default(0.00);
            $table->date('dp_90_payment_date')->nullable();
            $table->decimal('pelunasan_10_percent', 15, 2)->default(0.00);
            $table->date('pelunasan_10_payment_date')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('current_stage', 32)->default('received')->index('idx_projects_stage');
            $table->date('due_date_settlement')->nullable();
            $table->dateTime('dp_received_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('part_name', 255);
            $table->integer('quantity')->default(1);
            $table->string('unit', 20)->default('PCS');
            $table->decimal('unit_price', 15, 2)->default(0.00);
            $table->decimal('amount', 15, 2)->default(0.00);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });

        Schema::create('project_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('stage', 32);
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['project_id', 'created_at'], 'idx_stages_project');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->enum('type', ['dp', 'pelunasan', 'lunas'])->default('dp');
            $table->decimal('amount', 15, 2)->default(0.00);
            $table->enum('status', ['unpaid', 'waiting', 'verified', 'rejected'])->default('unpaid')->index('idx_payments_status');
            $table->string('method', 64)->nullable()->default('transfer');
            $table->string('proof_path', 255)->nullable();
            $table->string('proof_original_name', 255)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->text('reject_reason')->nullable();
            $table->date('paid_at')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'type'], 'idx_payments_project');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->string('type', 48)->default('info');
            $table->string('title', 150)->nullable();
            $table->text('message');
            $table->string('link', 255)->nullable();
            $table->dateTime('read_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['user_id', 'read_at'], 'idx_notif_user');
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index('idx_logs_user');
            $table->string('action', 64);
            $table->string('entity', 64)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->text('meta')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent()->index('idx_logs_created');
            $table->index(['entity', 'entity_id'], 'idx_logs_entity');
        });

        Schema::create('password_resets', function (Blueprint $table) {
            $table->id();
            $table->string('identifier', 150);
            $table->string('ip', 45);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('success')->default(false);
            $table->timestamp('attempted_at')->useCurrent();
            $table->index(['ip', 'attempted_at'], 'idx_ip_time');
            $table->index(['user_id', 'success', 'attempted_at'], 'idx_user_success');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_resets');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('project_stages');
        Schema::dropIfExists('parts');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('settings');
    }
};
