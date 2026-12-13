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
        Schema::connection('sacco_pgsql')->create('sacco_members', function (Blueprint $table) {
            $table->id();
            $table->string('member_number', 30)->unique(); // e.g., SACCO-2026-0001
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('national_id', 30)->unique();
            $table->string('phone', 30)->index();
            $table->string('source_entity_code', 20)->nullable(); // e.g., CHURCH, SCHOOL, STAFF
            $table->decimal('share_capital_balance', 15, 2)->default(0);
            $table->decimal('deposits_balance', 15, 2)->default(0);
            $table->enum('status', ['active', 'dormant', 'suspended', 'exited'])->default('active');
            $table->date('joined_date');
            $table->timestamps();
        });

        Schema::connection('sacco_pgsql')->create('loan_products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // e.g., DEV-LOAN, EMERG-LOAN
            $table->string('name', 100);
            $table->decimal('annual_interest_rate', 5, 2);
            $table->unsignedInteger('max_months')->default(24);
            $table->decimal('deposit_multiplier', 4, 2)->default(3.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::connection('sacco_pgsql')->create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sacco_member_id')->constrained('sacco_members')->restrictOnDelete();
            $table->foreignId('loan_product_id')->constrained('loan_products')->restrictOnDelete();
            $table->string('loan_number', 30)->unique(); // e.g., LN-2026-0001
            $table->decimal('principal_amount', 15, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->unsignedInteger('term_months');
            $table->decimal('principal_balance', 15, 2);
            $table->date('applied_date');
            $table->date('disbursed_date')->nullable();
            $table->enum('status', ['pending_approval', 'approved', 'disbursed', 'cleared', 'rejected'])->default('pending_approval');
            $table->timestamps();
        });

        Schema::connection('sacco_pgsql')->create('sacco_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sacco_member_id')->constrained('sacco_members')->restrictOnDelete();
            $table->foreignId('loan_id')->nullable()->constrained('loans')->restrictOnDelete();
            $table->string('reference_number', 50)->unique();
            $table->enum('type', ['share_capital', 'deposit', 'loan_disbursement', 'loan_repayment', 'interest_charge']);
            $table->enum('payment_method', ['mpesa', 'bank_transfer', 'cash', 'payroll_deduction'])->default('mpesa');
            $table->decimal('amount', 15, 2);
            $table->date('transaction_date');
            $table->boolean('synced_to_core')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('sacco_pgsql')->dropIfExists('sacco_transactions');
        Schema::connection('sacco_pgsql')->dropIfExists('loans');
        Schema::connection('sacco_pgsql')->dropIfExists('loan_products');
        Schema::connection('sacco_pgsql')->dropIfExists('sacco_members');
    }

    //public function down(): void
    //{
        //Schema::dropIfExists('sacco_domain_tables');
    //}
};
