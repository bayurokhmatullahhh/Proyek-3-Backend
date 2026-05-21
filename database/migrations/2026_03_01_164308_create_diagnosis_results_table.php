<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('diagnosis_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')
                  ->constrained('diagnosis_sessions')->cascadeOnDelete();
            $table->tinyInteger('rank');              // 1, 2, 3
            $table->string('disease_name', 150);
            $table->decimal('probability_rf', 5, 2);
            $table->decimal('probability_nb', 5, 2)->nullable();
            $table->text('disease_description')->nullable();
            $table->json('precautions')->nullable();
            $table->string('model_version', 50)->default('v1.0');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index('session_id');
        });
    }
    public function down(): void { Schema::dropIfExists('diagnosis_results'); }
};
