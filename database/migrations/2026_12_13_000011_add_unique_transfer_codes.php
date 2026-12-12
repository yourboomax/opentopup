<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Manual transfers get a small unique amount on top (Rp 1 to 999), so
     * every unpaid order waits for a different total and a bank mutation
     * points at exactly one order.
     */
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->boolean('unique_code')->default(false)->after('instructions');
        });

        // Existing manual methods are the ones that need it.
        DB::table('payment_methods')->where('gateway', 'manual')->update(['unique_code' => true]);

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('unique_code')->default(0)->after('fee');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('unique_code');
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn('unique_code');
        });
    }
};
