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
        Schema::create('audit_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete();
    $table->string('action', 80); // e.g., 'journal.posted', 'auth.login', 'role.assigned'
    $table->string('auditable_type', 100)->nullable();
    $table->unsignedBigInteger('auditable_id')->nullable();
    $table->jsonb('metadata')->nullable();
    $table->string('ip_address', 45)->nullable();
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
