<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pppoe_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('pppoe_user_id');
            $table->unsignedBigInteger('router_id')->nullable();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('status', 20)->default('unpaid');
            $table->date('expire_date')->nullable();
            $table->date('billing_date')->nullable();
            $table->string('cycle_tag')->nullable();
            $table->string('invoice_no')->nullable()->index();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['pppoe_user_id', 'year', 'month']);
            $table->index(['admin_id', 'year', 'month']);
        });

        Schema::create('pppoe_invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('pppoe_invoice_id');
            $table->unsignedBigInteger('pppoe_user_id');
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('running_paid', 12, 2)->default(0);
            $table->decimal('running_due', 12, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->string('method', 30)->default('cash');
            $table->string('note')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamps();

            $table->index(['pppoe_invoice_id', 'paid_at']);
            $table->index(['pppoe_user_id', 'paid_at']);
        });

        Schema::create('pppoe_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->unique();
            $table->date('activation_date')->nullable();
            $table->string('invoicing_method', 20)->default('prorata');
            $table->unsignedTinyInteger('cycle_day')->default(1);
            $table->string('pppoe_prefix')->default('');
            $table->string('pppoe_suffix')->default('');
            $table->string('default_password')->default('123456');
            $table->string('client_id_mode', 30)->default('suggest_editable');
            $table->string('id_prefix')->default('CL-');
            $table->string('id_suffix')->default('');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pppoe_settings');
        Schema::dropIfExists('pppoe_invoice_payments');
        Schema::dropIfExists('pppoe_invoices');
    }
};
