<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('description', 160)->nullable();
            $table->string('type', 10);
            // Percent (1-100) or rupiah, depending on type.
            $table->unsignedInteger('value');
            $table->unsignedInteger('max_discount')->nullable();
            $table->unsignedInteger('min_purchase')->default(0);
            $table->unsignedInteger('quota')->nullable();
            // Reserved by unpaid orders too, released when they expire.
            $table->unsignedInteger('used_count')->default(0);
            $table->unsignedSmallInteger('per_phone_limit')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('promo_code_id')->nullable()->after('payment_method_id')->constrained()->nullOnDelete();
            // Copied like product_name, so history survives a deleted code.
            $table->string('promo_code', 32)->nullable()->after('payment_method_name');
            $table->unsignedInteger('discount')->default(0)->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_code_id');
            $table->dropColumn(['promo_code', 'discount']);
        });

        Schema::dropIfExists('promo_codes');
    }
};
