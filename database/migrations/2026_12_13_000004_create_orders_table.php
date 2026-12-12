<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice', 32)->unique();

            // Catalog rows may be edited or deleted later, so the order keeps
            // its own copy of names and prices and only loosely links back.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('denomination_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 120);
            $table->string('denomination_name', 120);
            $table->string('payment_method_name', 80);

            $table->json('account_data');
            $table->string('contact_phone', 20);
            $table->string('contact_email', 120)->nullable();

            $table->unsignedInteger('price');
            $table->unsignedInteger('fee')->default(0);
            $table->unsignedInteger('total');

            $table->string('status', 20)->index();

            $table->string('gateway', 40);
            $table->string('payment_reference', 120)->nullable()->index();
            $table->json('payment_data')->nullable();

            $table->string('provider', 40);
            $table->string('provider_reference', 120)->nullable();
            $table->string('serial_number')->nullable();
            $table->string('fulfillment_message')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->nullable();
            $table->string('message');
            $table->string('actor', 60)->default('system');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('webhook_calls', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('driver', 40);
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('signature_valid')->default(false);
            $table->boolean('processed')->default(false);
            $table->string('error')->nullable();
            $table->text('payload')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['type', 'driver', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_calls');
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('orders');
    }
};
