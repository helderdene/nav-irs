<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accidents', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 20)->unique();
            $table->date('accident_date');
            $table->enum('party_type', ['Individual', 'Pedestrian', 'Passenger']);
            $table->text('vehicles_involved')->nullable();
            $table->string('location', 300)->nullable();
            $table->foreignId('barangay_id')->constrained('barangays')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->string('ovr_number', 30)->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index('party_type');
            $table->index('accident_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accidents');
    }
};
