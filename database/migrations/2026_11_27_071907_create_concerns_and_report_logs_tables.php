<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_concerns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_assignment_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 24);
            $table->text('subject');
            $table->string('category', 80);
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('status', 24);
            $table->string('priority', 12)->default('normal');
            $table->timestamp('resolved_at')->nullable();
            $table->index(['type', 'status']);
            $table->timestamps();
        });
        Schema::create('concern_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resident_concern_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 24);
            $table->text('remarks')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamps();
        });
        Schema::create('report_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 32);
            $table->string('format', 6);
            $table->json('filters');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_logs');
        Schema::dropIfExists('concern_updates');
        Schema::dropIfExists('resident_concerns');
    }
};
