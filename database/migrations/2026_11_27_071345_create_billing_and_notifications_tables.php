<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('dormitory_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('description', 200);
            $table->unsignedBigInteger('amount_centavos');
            $table->date('due_date');
            $table->timestamps();
        });
        Schema::create('payment_methods', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 24)->unique();
            $table->text('instructions')->nullable();
            $table->string('qr_path')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bill_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('method', 24);
            $table->string('status', 24)->index();
            $table->text('transaction_reference');
            $table->string('reference_digest', 64);
            $table->string('proof_path')->nullable();
            $table->date('payment_date');
            $table->timestamp('reviewed_at')->nullable();
            $table->text('remarks')->nullable();
            $table->string('active_reference_digest', 64)->nullable()->virtualAs("CASE WHEN status <> 'rejected' THEN reference_digest ELSE NULL END");
            $table->unique(['method', 'active_reference_digest'], 'payment_method_active_reference_unique');
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('published_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('bills');
    }
};
