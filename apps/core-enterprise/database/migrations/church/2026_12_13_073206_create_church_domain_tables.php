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
        Schema::connection('church_pgsql')->create('congregations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // e.g., MAIN-HQ, KSM-TOWN, NYALENDA
            $table->string('name', 120);
            $table->string('location', 120)->nullable();
            $table->unsignedBigInteger('pastor_employee_id')->nullable(); // References core_enterprise_db.employees.id
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::connection('church_pgsql')->create('ministries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->constrained('congregations')->cascadeOnDelete();
            $table->string('name', 100); // e.g., Youth, Men's Fellowship, Women of Faith, Choir, Home Cell
            $table->enum('type', ['ministry', 'home_cell', 'department'])->default('ministry');
            $table->timestamps();
        });

        Schema::connection('church_pgsql')->create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->constrained('congregations')->restrictOnDelete();
            $table->foreignId('ministry_id')->nullable()->constrained('ministries')->nullOnDelete();
            $table->string('member_number', 30)->unique(); // e.g., CH-2026-0001
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('phone', 30)->nullable()->index();
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->date('date_joined')->nullable();
            $table->date('baptism_date')->nullable();
            $table->enum('membership_status', ['active', 'visitor', 'transferred', 'inactive'])->default('active');
            $table->timestamps();
        });

        Schema::connection('church_pgsql')->create('pledges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->constrained('congregations')->restrictOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('project_name', 120); // e.g., Sanctuary Expansion 2026
            $table->decimal('target_amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->enum('status', ['open', 'fulfilled', 'cancelled'])->default('open');
            $table->timestamps();
        });

        Schema::connection('church_pgsql')->create('givings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('congregation_id')->constrained('congregations')->restrictOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->foreignId('pledge_id')->nullable()->constrained('pledges')->nullOnDelete();
            $table->string('reference_number', 50)->unique(); // M-Pesa TransID or Cash Receipt #
            $table->enum('category', ['tithe', 'offering', 'thanksgiving', 'welfare', 'project_pledge', 'missions']);
            $table->enum('payment_method', ['mpesa', 'cash', 'bank_transfer', 'cheque'])->default('mpesa');
            $table->decimal('amount', 15, 2);
            $table->date('given_date');
            $table->boolean('synced_to_core')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('church_pgsql')->dropIfExists('givings');
        Schema::connection('church_pgsql')->dropIfExists('pledges');
        Schema::connection('church_pgsql')->dropIfExists('members');
        Schema::connection('church_pgsql')->dropIfExists('ministries');
        Schema::connection('church_pgsql')->dropIfExists('congregations');
    }
    
};
