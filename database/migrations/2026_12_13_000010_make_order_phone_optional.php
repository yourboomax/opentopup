<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Order updates go out by email now, so email is the contact checkout
     * requires and the WhatsApp number became optional. Promo limits count
     * per buyer (email or number) instead of per number.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('contact_phone', 20)->nullable()->change();
        });

        Schema::table('promo_codes', function (Blueprint $table) {
            $table->renameColumn('per_phone_limit', 'per_buyer_limit');
        });
    }

    public function down(): void
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->renameColumn('per_buyer_limit', 'per_phone_limit');
        });

        DB::table('orders')->whereNull('contact_phone')->update(['contact_phone' => '']);

        Schema::table('orders', function (Blueprint $table) {
            $table->string('contact_phone', 20)->nullable(false)->change();
        });
    }
};
