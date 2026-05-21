<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('lifestyle_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->decimal('sleep_hours', 4, 1);
            $table->tinyInteger('stress_level');              // 1–10
            $table->enum('physical_activity', ['rendah','sedang','tinggi']);
            $table->decimal('work_hours', 4, 1);
            $table->integer('commute_minutes')->default(0);
            $table->enum('bmi_category', ['Normal','Overweight','Obese'])->nullable();
            $table->enum('risk_level', ['Low','Medium','High'])->nullable();
            $table->decimal('risk_confidence', 5, 2)->nullable();
            $table->tinyInteger('lifestyle_cluster')->nullable();
            $table->json('dominant_factors')->nullable();
            $table->json('recommendations')->nullable();
            $table->string('model_version', 50)->default('v1.0');
            $table->timestamps();
            $table->index('patient_id');
            $table->index('risk_level');
        });
    }
    public function down(): void { Schema::dropIfExists('lifestyle_data'); }
};