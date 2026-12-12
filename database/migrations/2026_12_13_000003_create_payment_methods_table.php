<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('code', 40)->unique();
            $table->string('group', 30);
            $table->string('gateway', 40);
            // Channel code on the gateway side, for example "BRIVA" on Tripay.
            $table->string('gateway_code', 60)->nullable();
            $table->string('logo')->nullable();
            $table->unsignedInteger('fee_flat')->default(0);
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->unsignedInteger('min_amount')->default(0);
            $table->unsignedInteger('max_amount')->nullable();
            // Used by the manual driver to show where to transfer.
            $table->string('account_number', 60)->nullable();
            $table->string('account_name', 120)->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
