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
        Schema::connection('prayer_mtn_pgsql')->create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // e.g., COTTAGE-A, DORM-1, MAIN-HALL
            $table->string('name', 120);
            $table->enum('type', ['cottage', 'dormitory', 'conference_hall', 'campsite']);
            $table->unsignedInteger('capacity');
            $table->decimal('rate_per_night', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::connection('prayer_mtn_pgsql')->create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained('facilities')->restrictOnDelete();
            $table->string('booking_reference', 30)->unique(); // e.g., MTN-2026-0001
            $table->string('guest_or_group_name', 120);
            $table->string('phone', 30);
            $table->string('source_entity_code', 20)->nullable(); // e.g., 'CHURCH' if a church youth retreat
            $table->unsignedInteger('guests_count')->default(1);
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->enum('status', ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled'])->default('pending');
            $table->timestamps();
        });

        Schema::connection('prayer_mtn_pgsql')->create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->string('reference_number', 50)->unique(); // M-Pesa TransID or Receipt #
            $table->enum('payment_method', ['mpesa', 'cash', 'bank_transfer', 'internal_transfer'])->default('mpesa');
            $table->decimal('amount', 15, 2);
            $table->date('paid_date');
            $table->boolean('synced_to_core')->default(false);
            $table->timestamps();
        });
    }
    
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('prayer_mtn_pgsql')->dropIfExists('booking_payments');
        Schema::connection('prayer_mtn_pgsql')->dropIfExists('bookings');
        Schema::connection('prayer_mtn_pgsql')->dropIfExists('facilities');
    }

};
