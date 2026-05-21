<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('diseases', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('display_name', 150)->nullable();
            $table->text('description')->nullable();
            $table->json('precautions')->nullable();
            $table->enum('default_urgency', ['Urgent','Semi','Normal'])->default('Normal');
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }
    public function down(): void { Schema::dropIfExists('diseases'); }
};