<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('router_id')->nullable();
            $table->unsignedBigInteger('pppoe_user_id')->nullable();
            $table->string('customer_type')->default('pppoe');
            $table->string('customer_name')->nullable();
            $table->string('username')->nullable();
            $table->decimal('monthly_fee', 12, 2)->default(500);
            $table->decimal('connection_fee', 12, 2)->default(0);
            $table->string('status')->default('active');
            $table->boolean('is_free')->default(false);
            $table->date('billing_started_at')->nullable();
            $table->timestamps();
            $table->unique(['admin_id', 'pppoe_user_id']);
        });

        Schema::create('billing_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('billing_account_id')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('payment_type')->default('monthly');
            $table->string('note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('category')->default('expense');
            $table->string('note')->nullable();
            $table->timestamp('spent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_expenses');
        Schema::dropIfExists('billing_payments');
        Schema::dropIfExists('billing_accounts');
    }
};
