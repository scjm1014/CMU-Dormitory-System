<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dormitories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->text('facilities')->nullable();
            $table->text('assignment_guidance')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dormitory_id')->constrained()->restrictOnDelete();
            $table->string('number', 60);
            $table->string('room_type', 100)->nullable();
            $table->unsignedSmallInteger('capacity');
            $table->boolean('is_active')->default(true);
            $table->unique(['dormitory_id', 'number']);
            $table->timestamps();
        });
        Schema::create('beds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('label', 60);
            $table->boolean('is_active')->default(true);
            $table->unique(['room_id', 'label']);
            $table->timestamps();
        });
        Schema::create('room_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bed_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('dormitory_application_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('ended_at')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('active_bed_id')->nullable()->virtualAs('CASE WHEN ended_at IS NULL THEN bed_id ELSE NULL END')->unique();
            $table->unsignedBigInteger('active_user_id')->nullable()->virtualAs('CASE WHEN ended_at IS NULL THEN user_id ELSE NULL END')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_assignments');
        Schema::dropIfExists('beds');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('dormitories');
    }
};
