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
    // --- Shared Fleet Management ---
    Schema::create('vehicles', function (Blueprint $table) {
        $table->id();
        $table->string('registration_number', 20)->unique(); // e.g., KDA 412M
        $table->string('make_model', 100); // e.g., Toyota Hiace Van, Isuzu NQR Bus
        $table->foreignId('primary_entity_id')->constrained('entities')->restrictOnDelete();
        $table->unsignedInteger('current_odometer_km')->default(0);
        $table->date('insurance_expiry')->nullable();
        $table->date('ntsa_inspection_expiry')->nullable();
        $table->enum('status', ['available', 'on_trip', 'maintenance', 'grounded'])->default('available');
        $table->timestamps();
    });

    Schema::create('vehicle_trips', function (Blueprint $table) {
        $table->id();
        $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
        $table->foreignId('utilizing_entity_id')->constrained('entities')->restrictOnDelete(); // Entity paying/using the trip
        $table->string('trip_number', 30)->unique(); // e.g., TRIP-2026-0001
        $table->string('driver_name', 100);
        $table->string('destination', 150);
        $table->string('purpose', 200);
        $table->unsignedInteger('odometer_start_km');
        $table->unsignedInteger('odometer_end_km')->nullable();
        $table->date('trip_date');
        $table->enum('status', ['in_progress', 'completed'])->default('in_progress');
        $table->timestamps();
    });

    Schema::create('fuel_logs', function (Blueprint $table) {
        $table->id();
        $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
        $table->foreignId('charged_entity_id')->constrained('entities')->restrictOnDelete();
        $table->string('receipt_number', 50)->unique();
        $table->string('station_name', 100);
        $table->decimal('liters', 8, 2);
        $table->decimal('total_cost', 15, 2);
        $table->unsignedInteger('odometer_km');
        $table->decimal('computed_km_per_liter', 6, 2)->nullable(); // Audit efficiency metric
        $table->boolean('audit_flagged')->default(false);
        $table->date('fuel_date');
        $table->timestamps();
    });

    // --- Group Procurement & Spend Control ---
    Schema::create('suppliers', function (Blueprint $table) {
        $table->id();
        $table->string('code', 25)->unique(); // e.g., SUP-0001
        $table->string('name', 120);
        $table->string('kra_pin', 30)->nullable();
        $table->string('phone', 30)->nullable();
        $table->string('category', 60); // e.g., Fuel & Garage, Food & Catering, Construction, Stationery
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('purchase_requisitions', function (Blueprint $table) {
        $table->id();
        $table->string('requisition_number', 30)->unique(); // e.g., PR-2026-0001
        $table->foreignId('entity_id')->constrained('entities')->restrictOnDelete();
        $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
        $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
        $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
        $table->string('expense_account_code', 20)->default('5100'); // e.g., 5100 Operations
        $table->string('item_summary', 255);
        $table->decimal('estimated_amount', 15, 2);
        $table->date('needed_by_date');
        $table->enum('status', ['pending_approval', 'approved_lpo', 'received_posted', 'rejected'])->default('pending_approval');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_requisitions');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('fuel_logs');
        Schema::dropIfExists('vehicle_trips');
        Schema::dropIfExists('vehicles');
    }

};
