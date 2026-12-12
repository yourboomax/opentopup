<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('denominations', function (Blueprint $table) {
            $table->unsignedInteger('flash_price')->nullable()->after('original_price');
            $table->timestamp('flash_starts_at')->nullable()->after('flash_price');
            $table->timestamp('flash_ends_at')->nullable()->after('flash_starts_at');
            // Null means unlimited. Sold counts unpaid orders as well and is
            // given back when they expire.
            $table->unsignedInteger('flash_stock')->nullable()->after('flash_ends_at');
            $table->unsignedInteger('flash_sold')->default(0)->after('flash_stock');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('flash_sale')->default(false)->after('discount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('flash_sale');
        });

        Schema::table('denominations', function (Blueprint $table) {
            $table->dropColumn(['flash_price', 'flash_starts_at', 'flash_ends_at', 'flash_stock', 'flash_sold']);
        });
    }
};
