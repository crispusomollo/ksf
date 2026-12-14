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
    Schema::connection('property_pgsql')->create('properties', function (Blueprint $table) {
        $table->id();
        $table->string('code', 25)->unique(); // e.g., IMANI-PLAZA, MILIMANI-APTS
        $table->string('name', 120);
        $table->string('location', 120);
        $table->enum('type', ['commercial', 'residential', 'mixed_use', 'development_site']);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::connection('property_pgsql')->create('property_units', function (Blueprint $table) {
        $table->id();
        $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
        $table->string('unit_code', 30)->unique(); // e.g., IMANI-G01, APT-B4
        $table->string('tenant_name', 120)->nullable();
        $table->string('tenant_phone', 30)->nullable();
        $table->decimal('monthly_rent', 15, 2);
        $table->enum('status', ['vacant', 'occupied', 'maintenance'])->default('vacant');
        $table->timestamps();
    });

    Schema::connection('property_pgsql')->create('rent_payments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('property_unit_id')->constrained('property_units')->restrictOnDelete();
        $table->string('reference_number', 50)->unique(); // M-Pesa TransID or Bank Slip
        $table->string('billing_month', 10); // e.g., 2026-12
        $table->enum('payment_method', ['mpesa', 'bank_transfer', 'cheque', 'cash'])->default('mpesa');
        $table->decimal('amount', 15, 2);
        $table->date('paid_date');
        $table->boolean('synced_to_core')->default(false);
        $table->timestamps();
    });

    Schema::connection('property_pgsql')->create('construction_boqs', function (Blueprint $table) {
        $table->id();
        $table->foreignId('property_id')->constrained('properties')->restrictOnDelete();
        $table->string('boq_code', 30)->unique(); // e.g., BOQ-2026-001
        $table->string('milestone_name', 150); // e.g., Phase 1 Foundation & Substructure
        $table->string('contractor_name', 120);
        $table->decimal('budget_amount', 15, 2);
        $table->decimal('spent_amount', 15, 2)->default(0);
        $table->enum('status', ['active', 'completed', 'halted'])->default('active');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */

    public function down(): void
    {
        Schema::connection('property_pgsql')->dropIfExists('construction_boqs');
        Schema::connection('property_pgsql')->dropIfExists('rent_payments');
        Schema::connection('property_pgsql')->dropIfExists('property_units');
        Schema::connection('property_pgsql')->dropIfExists('properties');
        //Schema::dropIfExists('property_domain_tables');
    }
};
