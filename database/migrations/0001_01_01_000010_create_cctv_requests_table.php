<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cctv_requests', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 20)->unique();
            $table->date('request_date');
            $table->string('case_type', 100);
            $table->string('case_type_other', 200)->nullable();
            $table->string('requesting_party', 200);
            $table->string('location', 300)->nullable();
            $table->foreignId('barangay_id')->constrained('barangays')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->enum('result', ['POSITIVE', 'NEGATIVE', 'PENDING'])->default('PENDING');
            $table->text('remarks')->nullable();
            $table->enum('status', ['open', 'for_approval', 'approved', 'closed'])->default('open');
            $table->string('csp_number', 50)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index('result');
            $table->index('status');
            $table->index('request_date');
            $table->index('case_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cctv_requests');
    }
};
