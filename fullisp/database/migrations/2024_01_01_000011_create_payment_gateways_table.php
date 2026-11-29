<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $gates = ['bkash', 'rocket', 'nagad', 'manual', 'voucher', 'cash', 'card'];

    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('merchant_id')->nullable();
            $table->string('merchant_key')->nullable();
            $table->string('api_url')->nullable();
            $table->string('callback_url')->nullable();
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->decimal('fee_fixed', 10, 2)->default(0);
            $table->decimal('min_amount', 10, 2)->default(0);
            $table->decimal('max_amount', 10, 2)->default(99999);
            $table->boolean('status')->default(true);
            $table->json('config_data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
