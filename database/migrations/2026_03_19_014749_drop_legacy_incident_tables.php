<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('violations');
        Schema::dropIfExists('accidents');
        Schema::dropIfExists('apprehensions');
        Schema::dropIfExists('cctv_requests');
        Schema::dropIfExists('waste_disposals');
        Schema::dropIfExists('electrical_incidents');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tables recreated from original migration files if needed
    }
};
