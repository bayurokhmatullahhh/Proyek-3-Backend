<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('diagnosis_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->json('symptoms_input');
            $table->integer('age_at_check');
            $table->tinyInteger('pain_level');        // 1–10
            $table->integer('duration_days');
            $table->boolean('has_comorbidity')->default(false);
            $table->text('notes')->nullable();
            $table->enum('status', ['pending','completed','reviewed'])->default('pending');
            $table->timestamps();
            $table->index('patient_id');
            $table->index('status');
            $table->index('created_at');
        });
    }
    public function down(): void { Schema::dropIfExists('diagnosis_sessions'); }
};