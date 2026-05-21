<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('symptoms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();           // snake_case
            $table->string('display_name', 150);             // Bahasa Indonesia
            $table->string('display_name_en', 150)->nullable();
            $table->string('category', 100)->nullable();
            $table->integer('severity_weight')->default(1);  // 1–7
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index('name');
            $table->index('category');
        });
    }
    public function down(): void { Schema::dropIfExists('symptoms'); }
};