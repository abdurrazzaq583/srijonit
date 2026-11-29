<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Per-reseller package pricing (Regular customer price vs Buy/cost price).
        Schema::table('reseller_selling_packages', function (Blueprint $table) {
            $table->decimal('regular_price', 12, 2)->nullable()->after('selling_package_id');
            $table->decimal('buy_price', 12, 2)->nullable()->after('regular_price');
            $table->boolean('is_active')->default(true)->after('buy_price');
        });

        // Invoice trail for hotspot users created by resellers.
        Schema::table('client_invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('reseller_id')->nullable()->index()->after('client_id');
            $table->decimal('cost_amount', 12, 2)->default(0)->after('amount');
            $table->string('payment_method', 20)->default('balance')->after('status');
        });

        // Zone label used by hotspot user creation + invoice reports.
        Schema::table('clients', function (Blueprint $table) {
            $table->string('zone')->nullable()->index()->after('hotspot_server');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('zone');
        });

        Schema::table('client_invoices', function (Blueprint $table) {
            $table->dropColumn(['reseller_id', 'cost_amount', 'payment_method']);
        });

        Schema::table('reseller_selling_packages', function (Blueprint $table) {
            $table->dropColumn(['regular_price', 'buy_price', 'is_active']);
        });
    }
};
