<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->unsignedBigInteger('isp_id')->nullable()->unique()->after('id');
            $table->string('address')->nullable()->after('phone');
            $table->integer('user_limit')->default(100)->after('address');
            $table->decimal('advance_balance', 12, 2)->default(0)->after('user_limit');
            $table->decimal('monthly_fee', 10, 2)->default(0)->after('advance_balance');
            $table->date('billing_start_date')->nullable()->after('monthly_fee');
            $table->boolean('approved')->default(true)->after('billing_start_date');
            $table->unsignedBigInteger('approved_by')->nullable()->after('approved');
            $table->json('permissions')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn([
                'isp_id', 'address', 'user_limit', 'advance_balance', 'monthly_fee',
                'billing_start_date', 'approved', 'approved_by', 'permissions',
            ]);
        });
    }
};
