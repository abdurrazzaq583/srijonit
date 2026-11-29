<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->enum('reseller_commission_mode', ['percentage', 'fixed'])->default('percentage')->after('permissions');
            $table->decimal('default_admin_share', 5, 2)->default(50)->after('reseller_commission_mode');
            $table->decimal('default_reseller_share', 5, 2)->default(50)->after('default_admin_share');
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn(['reseller_commission_mode', 'default_admin_share', 'default_reseller_share']);
        });
    }
};
