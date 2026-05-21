<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('clinic_queue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')
                  ->nullable()
                  ->constrained('diagnosis_sessions')->nullOnDelete();
            $table->integer('queue_number');
            $table->date('queue_date');
            $table->enum('status', ['waiting','in_progress','done','cancelled'])
                  ->default('waiting');
            $table->enum('urgency_level', ['Urgent','Semi','Normal'])->default('Normal');
            $table->tinyInteger('priority_score')->default(3);
            $table->timestamp('registered_at')->nullable()->useCurrent();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
            $table->index(['clinic_id','queue_date']);
            $table->index('status');
            $table->index(['priority_score','registered_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('clinic_queue'); }
};