<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('access_points', function (Blueprint $table) {
            $table->string('connection_type')->default('ssh')->after('ssh_port');
            $table->string('api_port')->nullable()->default('8728')->after('connection_type');
            $table->string('snmp_community')->nullable()->default('public')->after('api_port');
        });
    }

    public function down(): void
    {
        Schema::table('access_points', function (Blueprint $table) {
            $table->dropColumn(['snmp_community', 'api_port', 'connection_type']);
        });
    }
};
