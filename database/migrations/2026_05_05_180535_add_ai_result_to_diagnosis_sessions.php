<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('diagnosis_sessions', function (Blueprint $table) {
        $table->string('top_disease')->nullable();
        $table->string('urgency')->nullable();
        $table->float('confidence')->nullable();
    });
}

public function down()
{
    Schema::table('diagnosis_sessions', function (Blueprint $table) {
        $table->dropColumn(['top_disease', 'urgency', 'confidence']);
    });
}
};
