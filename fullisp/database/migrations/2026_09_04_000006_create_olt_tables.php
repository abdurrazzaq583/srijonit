<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('olt_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('vendor', 60);
            $table->unsignedSmallInteger('pon_ports')->default(8);
            $table->string('username');
            $table->text('password');
            $table->string('host');
            $table->unsignedInteger('port')->default(23);
            $table->string('last_connection_status')->nullable();
            $table->timestamp('last_connected_at')->nullable();
            $table->timestamps();
            $table->index(['admin_id', 'branch_id']);
        });

        Schema::create('olt_users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('olt_device_id');
            $table->string('client_id')->nullable();
            $table->string('client_name')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('mac_address', 40)->nullable();
            $table->string('olt_name')->nullable();
            $table->string('pon_port')->nullable();
            $table->string('onu_id')->nullable();
            $table->string('rx_power')->nullable();
            $table->string('tx_power')->nullable();
            $table->string('vlan')->nullable();
            $table->string('distance')->nullable();
            $table->string('voltage')->nullable();
            $table->string('temperature')->nullable();
            $table->string('onu_model')->nullable();
            $table->string('onu_vendor')->nullable();
            $table->string('status', 30)->nullable();
            $table->string('dereg_reason')->nullable();
            $table->text('raw_payload')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->index(['admin_id', 'branch_id']);
            $table->index(['olt_device_id', 'mac_address']);
            $table->index(['status', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('olt_users');
        Schema::dropIfExists('olt_devices');
    }
};
