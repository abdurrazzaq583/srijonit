<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropIndex('vouchers_batch_id_index');
            $table->string('batch_id', 50)->nullable()->change();
            $table->index('batch_id');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropIndex('vouchers_batch_id_index');
            $table->unsignedBigInteger('batch_id')->nullable()->change();
            $table->index('batch_id');
        });
    }
};
