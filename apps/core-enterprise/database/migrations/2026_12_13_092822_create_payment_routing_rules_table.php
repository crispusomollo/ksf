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
        Schema::create('payment_routing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('prefix', 20)->unique(); // e.g., SACCO, SCH, CHURCH, MTN, PROP, MEDIA
            $table->foreignId('entity_id')->constrained('entities')->cascadeOnDelete();
            $table->foreignId('credit_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->string('source_module', 30)->default('core');
            $table->string('description', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_routing_rules');
    }
};
