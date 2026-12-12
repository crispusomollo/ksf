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
        Schema::create('journal_entries', function (Blueprint $table) {
    $table->id();
    $table->foreignId('entity_id')->constrained('entities')->restrictOnDelete();
    $table->string('reference_number', 50)->unique();
    $table->string('description');
    $table->date('entry_date');
    $table->string('source_module', 30)->default('core'); // core, sacco, school, operations
    $table->enum('status', ['draft', 'posted'])->default('posted');
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
