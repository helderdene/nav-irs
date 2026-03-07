<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Add missing columns required by the unified incident entry form:
     * - 'time' column on all 6 module tables
     * - 'notes' column on 5 tables (cctv_requests uses 'remarks')
     * - 'vehicle_type' column on apprehensions
     */
    public function up(): void
    {
        Schema::table('cctv_requests', function (Blueprint $table) {
            $table->string('time', 10)->nullable()->after('request_date');
        });

        Schema::table('violations', function (Blueprint $table) {
            $table->string('time', 10)->nullable()->after('violation_date');
            $table->text('notes')->nullable()->after('outcome');
        });

        Schema::table('accidents', function (Blueprint $table) {
            $table->string('time', 10)->nullable()->after('accident_date');
            $table->text('notes')->nullable()->after('ovr_number');
        });

        Schema::table('apprehensions', function (Blueprint $table) {
            $table->string('time', 10)->nullable()->after('apprehension_date');
            $table->text('notes')->nullable()->after('ctpmo_name');
            $table->string('vehicle_type', 100)->nullable()->after('violation_type');
        });

        Schema::table('waste_disposals', function (Blueprint $table) {
            $table->string('time', 10)->nullable()->after('incident_date');
            $table->text('notes')->nullable()->after('cenro_notes');
        });

        Schema::table('electrical_incidents', function (Blueprint $table) {
            $table->string('time', 10)->nullable()->after('incident_date');
            $table->text('notes')->nullable()->after('action_taken');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cctv_requests', function (Blueprint $table) {
            $table->dropColumn('time');
        });

        Schema::table('violations', function (Blueprint $table) {
            $table->dropColumn(['time', 'notes']);
        });

        Schema::table('accidents', function (Blueprint $table) {
            $table->dropColumn(['time', 'notes']);
        });

        Schema::table('apprehensions', function (Blueprint $table) {
            $table->dropColumn(['time', 'notes', 'vehicle_type']);
        });

        Schema::table('waste_disposals', function (Blueprint $table) {
            $table->dropColumn(['time', 'notes']);
        });

        Schema::table('electrical_incidents', function (Blueprint $table) {
            $table->dropColumn(['time', 'notes']);
        });
    }
};
