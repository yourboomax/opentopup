<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            // Restrict so a category cannot vanish while products still use it.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('publisher', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('accent_color', 7)->nullable();
            $table->string('account_fields', 30)->default('game_id');
            $table->string('provider', 40)->nullable();
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            // Set when the product was imported from a supplier catalog, so
            // the next sync updates it instead of creating a duplicate.
            $table->string('source', 40)->nullable();
            $table->string('source_id', 60)->nullable();
            $table->timestamps();

            $table->index(['category_id', 'is_active', 'sort_order']);
            $table->index(['is_active', 'is_popular']);
            $table->unique(['source', 'source_id']);
        });

        Schema::create('denominations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('group_name', 80)->nullable();
            $table->string('sku', 60)->nullable();
            $table->unsignedInteger('price');
            $table->unsignedInteger('original_price')->nullable();
            $table->unsignedInteger('cost_price')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denominations');
        Schema::dropIfExists('products');
    }
};
