<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apprehensions', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 20)->unique();
            $table->date('apprehension_date');
            $table->string('violation_type', 100);
            $table->string('plate_number', 20)->nullable();
            $table->string('ovr_number', 30)->nullable();
            $table->string('location', 300)->nullable();
            $table->foreignId('barangay_id')->constrained('barangays')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->string('ctpmo_name', 100)->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index('violation_type');
            $table->index('apprehension_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apprehensions');
    }
};
