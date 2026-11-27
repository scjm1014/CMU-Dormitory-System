<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_forms', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('version')->unique();
            $table->unsignedInteger('revision')->default(0);
            $table->string('title');
            $table->json('sections');
            $table->timestamps();
        });

        Schema::create('dormitory_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('application_form_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->index();
            $table->longText('answers');
            $table->timestamps();
        });

        Schema::create('questionnaire_responses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dormitory_application_id')->constrained()->restrictOnDelete();
            $table->string('criterion', 24);
            $table->text('response');
            $table->text('importance');
            $table->unique(['dormitory_application_id', 'criterion'], 'questionnaire_application_criterion_unique');
        });

        Schema::create('application_status_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dormitory_application_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_status_changes');
        Schema::dropIfExists('questionnaire_responses');
        Schema::dropIfExists('dormitory_applications');
        Schema::dropIfExists('application_forms');
    }
};
