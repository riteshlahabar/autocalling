<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('call_status_audits', function (Blueprint $table) {
            $table->id();

            // Who marked the status
            $table->foreignId('caller_id')
    ->constrained('callers')
    ->cascadeOnDelete();

            // Which contact / lead
            $table->foreignId('raw_data_id')
                ->constrained('raw_data')
                ->cascadeOnDelete();

            // Status name (NO_ANSWER, INTERESTED, etc.)
            $table->string('status', 50);

            // Call duration in seconds
            $table->integer('duration_sec')->default(0);

            // When call ended
            $table->timestamp('ended_at')->nullable();

            $table->timestamps();

            // 🔍 Indexes for reports & speed
            $table->index(['raw_data_id']);
            $table->index(['caller_id']);
            $table->index(['status']);
            $table->index(['ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_status_audits');
    }
};
