<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        Schema::create('call_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // e.g., 'INTERESTED', 'NO_ANSWER'
            $table->string('label'); // Display name: 'Interested', 'No Answer'
            $table->string('icon')->nullable(); // Icon name or code (e.g., 'phone_missed', '📞')
            $table->string('color')->default('#000000'); // Hex color for UI
            $table->integer('order')->default(0); // Sort order
            $table->boolean('is_active')->default(true);
            $table->boolean('is_selectable')->default(true); // Can be selected in popup
            $table->boolean('is_connected')->default(false);
            $table->boolean('is_lead')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('call_statuses');
    }
};
