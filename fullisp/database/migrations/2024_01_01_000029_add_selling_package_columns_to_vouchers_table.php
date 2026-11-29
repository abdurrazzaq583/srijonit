<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->unsignedBigInteger('selling_package_id')->nullable()->after('package_id');
            $table->foreign('selling_package_id')->references('id')->on('selling_packages')->nullOnDelete();
            $table->decimal('bulk_price', 10, 2)->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropForeign(['selling_package_id']);
            $table->dropColumn(['selling_package_id', 'bulk_price']);
        });
    }
};
