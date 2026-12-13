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
        Schema::connection('media_pgsql')->create('rate_cards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 25)->unique(); // e.g., TV-PRIME-30S, RADIO-MORN, DIG-BANNER
            $table->string('name', 120);
            $table->enum('channel', ['tv', 'radio', 'digital', 'livestream', 'production']);
            $table->string('unit_label', 40)->default('per spot'); // e.g., per 30s spot, per day, per event
            $table->decimal('unit_rate', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::connection('media_pgsql')->create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rate_card_id')->constrained('rate_cards')->restrictOnDelete();
            $table->string('campaign_number', 30)->unique(); // e.g., MEDIA-2026-0001
            $table->string('client_name', 120);
            $table->string('client_phone', 30)->nullable();
            $table->string('source_entity_code', 20)->nullable(); // e.g., 'CHURCH' or 'SCHOOL' for internal promos
            $table->unsignedInteger('quantity')->default(1); // Number of spots/days
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->enum('status', ['scheduled', 'airing', 'completed', 'cancelled'])->default('scheduled');
            $table->timestamps();
        });

        Schema::connection('media_pgsql')->create('campaign_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->restrictOnDelete();
            $table->string('reference_number', 50)->unique(); // M-Pesa TransID or Invoice Receipt
            $table->enum('payment_method', ['mpesa', 'cash', 'bank_transfer', 'cheque', 'internal_transfer'])->default('mpesa');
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
        Schema::connection('media_pgsql')->dropIfExists('campaign_payments');
        Schema::connection('media_pgsql')->dropIfExists('campaigns');
        Schema::connection('media_pgsql')->dropIfExists('rate_cards');
    }

};
