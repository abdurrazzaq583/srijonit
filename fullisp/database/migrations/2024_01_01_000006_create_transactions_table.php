<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id')->unique();
            $table->foreignId('client_id')->nullable()->constrained('clients');
            $table->enum('type', ['recharge', 'package_purchase', 'voucher_purchase', 'refund', 'adjustment']);
            $table->enum('method', ['bkash', 'rocket', 'nagad', 'manual', 'voucher', 'cash', 'card']);
            $table->decimal('amount', 10, 2);
            $table->decimal('fee', 10, 2)->default(0);
            $table->decimal('net_amount', 10, 2)->default(0);
            $table->foreignId('package_id')->nullable()->constrained('packages');
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers');
            $table->string('payment_ref')->nullable();
            $table->string('sender_number')->nullable();
            $table->string('receiver_number')->nullable();
            $table->enum('status', ['pending', 'completed', 'failed', 'refunded'])->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('admins');
            $table->json('gateway_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
