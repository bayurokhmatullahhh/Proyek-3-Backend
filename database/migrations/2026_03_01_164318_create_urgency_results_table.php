<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('urgency_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')
                  ->unique()
                  ->constrained('diagnosis_sessions')->cascadeOnDelete();
            $table->enum('urgency_level', ['Urgent','Semi','Normal']);
            $table->decimal('confidence', 5, 2);
            $table->decimal('score_urgent', 5, 2)->nullable();
            $table->decimal('score_semi', 5, 2)->nullable();
            $table->decimal('score_normal', 5, 2)->nullable();
            $table->text('action_text')->nullable();
            $table->tinyInteger('queue_priority')->default(3);
            $table->string('model_version', 50)->default('v1.0');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index('urgency_level');
        });
    }
    public function down(): void { Schema::dropIfExists('urgency_results'); }
};