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
        DB::statement('ALTER TABLE entity_user_roles DROP CONSTRAINT IF EXISTS entity_user_roles_role_check');
        DB::statement("ALTER TABLE entity_user_roles ADD CONSTRAINT entity_user_roles_role_check CHECK (role::text = ANY (ARRAY['group_admin', 'entity_manager', 'finance_officer', 'cashier', 'clerk', 'auditor']::text[]))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entity_user_roles', function (Blueprint $table) {
            //
        });
    }
};
