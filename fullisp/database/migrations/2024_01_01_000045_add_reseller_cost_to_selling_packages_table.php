<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('selling_packages', function (Blueprint $table) {
            $table->decimal('reseller_cost', 10, 2)->default(0)->after('bulk_price');
        });
    }

    public function down(): void
    {
        Schema::table('selling_packages', function (Blueprint $table) {
            $table->dropColumn('reseller_cost');
        });
    }
};
