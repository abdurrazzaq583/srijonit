<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->string('mac_address')->nullable()->after('ip_address');
            $table->string('gateway')->nullable()->after('address_pool');
            $table->string('dns_server')->nullable()->after('gateway');
            $table->string('dhcp_pool_start')->nullable()->after('dns_server');
            $table->string('dhcp_pool_end')->nullable()->after('dhcp_pool_start');
            $table->string('network')->nullable()->after('dhcp_pool_end');
            $table->string('login_url')->nullable()->after('dns_name');
            $table->boolean('mac_auth')->default(false)->after('login_url');
            $table->boolean('trial_enabled')->default(false)->after('mac_auth');
            $table->integer('trial_time')->default(30)->after('trial_enabled');
            $table->string('trial_bandwidth_up')->nullable()->after('trial_time');
            $table->string('trial_bandwidth_down')->nullable()->after('trial_bandwidth_up');
            $table->integer('idle_timeout')->nullable()->after('trial_bandwidth_down');
            $table->integer('session_timeout')->nullable()->after('idle_timeout');
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn([
                'mac_address', 'gateway', 'dns_server', 'dhcp_pool_start', 'dhcp_pool_end',
                'network', 'login_url', 'mac_auth', 'trial_enabled', 'trial_time',
                'trial_bandwidth_up', 'trial_bandwidth_down', 'idle_timeout', 'session_timeout',
            ]);
        });
    }
};
