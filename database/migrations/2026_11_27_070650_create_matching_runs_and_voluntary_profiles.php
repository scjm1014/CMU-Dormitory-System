<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('diversity_profile')->nullable();
        });
        Schema::table('dormitory_applications', function (Blueprint $table): void {
            $table->foreignId('recommendation_dormitory_id')->nullable()->constrained('dormitories')->restrictOnDelete();
        });
        Schema::create('matching_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dormitory_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->longText('result');
            $table->longText('reviews')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matching_runs');
        Schema::table('dormitory_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recommendation_dormitory_id');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('diversity_profile');
        });
    }
};
