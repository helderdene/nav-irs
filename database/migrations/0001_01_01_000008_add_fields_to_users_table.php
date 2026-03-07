<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->unique()->after('name');
            $table->foreignId('operator_id')->nullable()->after('password')
                ->constrained('operators')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('operator_id');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['operator_id']);
            $table->dropColumn(['username', 'operator_id', 'is_active', 'last_login_at']);
        });
    }
};
