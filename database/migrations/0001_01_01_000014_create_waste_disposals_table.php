<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waste_disposals', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 20)->unique();
            $table->date('incident_date');
            $table->string('location', 300)->nullable();
            $table->foreignId('barangay_id')->constrained('barangays')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->text('action_taken')->nullable();
            $table->text('cenro_notes')->nullable();
            $table->timestamp('cleanup_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index('incident_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_disposals');
    }
};
