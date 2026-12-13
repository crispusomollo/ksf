<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('employees', function (Blueprint $table) {
        if (! Schema::hasColumn('employees', 'user_id')) {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('primary_entity_id')->constrained('entities')->restrictOnDelete();
            $table->string('staff_number', 30)->unique();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('phone', 30)->nullable();
            $table->string('job_title', 100);
            $table->decimal('basic_salary', 15, 2)->default(0);
            $table->enum('status', ['active', 'on_leave', 'terminated'])->default('active');
        }
    });

    Schema::table('audit_logs', function (Blueprint $table) {
        if (! Schema::hasColumn('audit_logs', 'action')) {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete();
            $table->string('action', 80);
            $table->string('auditable_type', 100)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
        }
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees_and_audit_logs', function (Blueprint $table) {
            //
        });
    }
};
