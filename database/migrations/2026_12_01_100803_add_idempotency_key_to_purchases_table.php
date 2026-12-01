<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Prevent duplicate purchases.
        Schema::table('purchases', function (Blueprint $table) {
            $table->uuid('idempotency_key')->nullable();

            $table->unique(
                ['user_id', 'idempotency_key'],
                'purchases_user_idempotency_unique'
            );
        });
    }

    public function down(): void
    {
        // Remove duplicate purchase protection.
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique('purchases_user_idempotency_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
