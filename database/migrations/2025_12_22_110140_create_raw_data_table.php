<?php
// database/migrations/xxxx_create_raw_data_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_data', function (Blueprint $table) {
            $table->id();
            
            // Caller assignment
            $table->foreignId('caller_id')->nullable()->constrained('callers')->onDelete('cascade');
            
            // Spreadsheet tracking (optional - for legacy/Google Sheets integration)
            $table->string('spreadsheet_id', 255)->nullable()->index();
            $table->string('tab_title', 191)->nullable()->index();
            
            // Contact data
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('number', 20)->index();
            
            // Call status tracking
            $table->string('status')->nullable()->default(null); // null or '' = pending
            $table->integer('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable()->index(); // For retry scheduling
            
            // Call history tracking
            $table->timestamp('last_called_at')->nullable()->index(); // Last call timestamp
            $table->integer('last_duration_sec')->nullable(); // Last call duration in seconds
            
            // Call results (legacy fields - kept for compatibility)
            $table->text('recordings_url')->nullable();
            
            $table->timestamps();

            // Optimized indexes for performance
            $table->index(['caller_id', 'status']); // For filtering by caller + status
            $table->index(['caller_id', 'spreadsheet_id']); // For spreadsheet queries
            $table->index(['caller_id', 'next_attempt_at']); // For retry scheduling
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_data');
    }
};
