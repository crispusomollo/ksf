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
        Schema::create('entity_user_roles', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('entity_id')->nullable()->constrained('entities')->cascadeOnDelete(); // null = Group-wide role
    $table->enum('role', ['group_admin', 'entity_manager', 'finance_officer', 'auditor']);
    $table->timestamps();

    $table->unique(['user_id', 'entity_id', 'role']);
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entity_user_roles');
    }
};
