<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('call_recordings', function (Blueprint $table) {
    $table->id();

    $table->unsignedBigInteger('raw_data_id');
    $table->string('file_name');
    $table->string('file_path'); // public/recordings/xxx.m4a
    $table->string('file_url');  // full URL
    $table->integer('duration')->nullable();
    $table->timestamps();

    $table->unique('raw_data_id'); // one recording per call (recommended)

    $table->foreign('raw_data_id')
          ->references('id')
          ->on('raw_data')
          ->onDelete('cascade');
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('call_recordings');
    }
};
