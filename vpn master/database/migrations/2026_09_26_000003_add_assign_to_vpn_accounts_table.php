<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vpn_accounts', function (Blueprint $table) {
            $table->string('company_name')->nullable()->after('verify_cert');
            $table->string('proprietor_name')->nullable()->after('company_name');
            $table->string('phone')->nullable()->after('proprietor_name');
        });
    }

    public function down(): void
    {
        Schema::table('vpn_accounts', function (Blueprint $table) {
            $table->dropColumn(['company_name', 'proprietor_name', 'phone']);
        });
    }
};