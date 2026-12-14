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
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 25)->unique(); // e.g., GRADE-1, JSS-7, TVET-ICT, TVET-ELEC
            $table->string('name', 120);
            $table->decimal('term_fee_amount', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->restrictOnDelete();
            $table->string('admission_number', 30)->unique(); // e.g., SCH-2026-0001 or INST-2026-0001
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('guardian_name', 120)->nullable();
            $table->string('guardian_phone', 30)->index();
            $table->decimal('fee_balance', 15, 2)->default(0);
            $table->enum('status', ['active', 'graduated', 'transferred', 'suspended'])->default('active');
            $table->date('admitted_date');
            $table->timestamps();
        });

        Schema::create('fee_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('invoice_number', 30)->unique(); // e.g., INV-2026-0001
            $table->string('term_label', 40); // e.g., Term 1 2026, Semester 1 2026
            $table->decimal('amount_billed', 15, 2);
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->date('billed_date');
            $table->timestamps();
        });

        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('fee_invoice_id')->nullable()->constrained('fee_invoices')->nullOnDelete();
            $table->string('reference_number', 50)->unique(); // M-Pesa TransID or Bank Slip
            $table->enum('payment_method', ['mpesa', 'bank_transfer', 'cash', 'bursary'])->default('mpesa');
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
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('fee_invoices');
        Schema::dropIfExists('students');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('education_domain_tables');
    }
};
