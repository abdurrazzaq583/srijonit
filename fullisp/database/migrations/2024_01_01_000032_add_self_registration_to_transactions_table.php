<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('selling_package_id')->nullable()->after('package_id')->constrained('selling_packages');
            $table->enum('type', ['recharge', 'package_purchase', 'voucher_purchase', 'self_registration', 'refund', 'adjustment'])->change();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->enum('registered_by', ['admin', 'self', 'voucher', 'self_registration'])->default('admin')->change();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->enum('registered_by', ['admin', 'self', 'voucher'])->default('admin')->change();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('type', ['recharge', 'package_purchase', 'voucher_purchase', 'refund', 'adjustment'])->change();
            $table->dropForeign(['selling_package_id']);
            $table->dropColumn('selling_package_id');
        });
    }
};
