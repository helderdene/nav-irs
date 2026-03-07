<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('violations', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 20)->unique();
            $table->date('violation_date');
            $table->string('violation_type', 100);
            $table->string('vehicle_type', 100)->nullable();
            $table->string('plate_number', 20)->nullable();
            $table->string('location', 300)->nullable();
            $table->foreignId('barangay_id')->constrained('barangays')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->string('enforcer_name', 100)->nullable();
            $table->boolean('has_ovr')->default(false);
            $table->string('ovr_number', 30)->nullable();
            $table->text('action_taken')->nullable();
            $table->enum('outcome', ['Resolved', 'Unresolved', 'Pending'])->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index('violation_type');
            $table->index('violation_date');
            $table->index('has_ovr');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('violations');
    }
};
