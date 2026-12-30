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
        Schema::create('call_results', function (Blueprint $table) {
            // Primary Key
            $table->id();
            
            // Foreign Key - Links to callers table
            $table->foreignId('caller_id')
                  ->nullable()
                  ->constrained('callers')
                  ->nullOnDelete();
            
            // Service Day - Date for daily tracking
            $table->date('service_day');
            
            // Daily Summary Metrics
            $table->unsignedInteger('dialed_calls')->default(0);
            $table->unsignedInteger('connected_calls')->default(0);
            $table->unsignedInteger('leads')->default(0);
            $table->unsignedInteger('closures')->default(0);
            
            // Call Duration Metrics
            $table->unsignedInteger('total_call_time')->default(0); // Total time in seconds
            $table->decimal('avg_duration', 10, 2)->default(0); // Average duration in seconds
            
            // Status
            $table->enum('status', ['active', 'inactive'])->default('active');
            
            // Timestamps
            $table->timestamps();
            
            // Indexes for better query performance
            $table->index('caller_id');
            $table->index('service_day');
            $table->index('status');
            
            // Composite index for daily reports per caller
            $table->index(['caller_id', 'service_day']);
            
            // Unique constraint - one record per caller per day
            $table->unique(['caller_id', 'service_day']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('call_results');
    }
};
