<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pppoe_invoice_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('billing_payment_id')->nullable()->after('pppoe_user_id');
            $table->index('billing_payment_id');
        });
    }

    public function down(): void
    {
        Schema::table('pppoe_invoice_payments', function (Blueprint $table) {
            $table->dropIndex(['billing_payment_id']);
            $table->dropColumn('billing_payment_id');
        });
    }
};
