<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('access_points', function (Blueprint $table) {
            $table->unsignedBigInteger('reseller_id')->nullable()->index()->after('router_id');
            $table->string('server_name')->nullable()->after('reseller_id');
            $table->string('zone')->nullable()->index()->after('server_name');
            $table->string('remote_host')->nullable()->after('ip_address');
            $table->string('remote_port')->nullable()->default('80')->after('remote_host');
            $table->string('onu_mac')->nullable()->after('mac_address');
            $table->string('onu_power')->nullable()->after('onu_mac');
            $table->unsignedSmallInteger('check_interval_min')->default(10)->after('onu_power');
            $table->boolean('port_forward')->default(false)->after('check_interval_min');
            $table->timestamp('last_status_change')->nullable()->after('last_checked_at');

            $table->foreign('reseller_id')->references('id')->on('resellers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('access_points', function (Blueprint $table) {
            $table->dropForeign(['reseller_id']);
            $table->dropColumn([
                'reseller_id',
                'server_name',
                'zone',
                'remote_host',
                'remote_port',
                'onu_mac',
                'onu_power',
                'check_interval_min',
                'port_forward',
                'last_status_change',
            ]);
        });
    }
};
