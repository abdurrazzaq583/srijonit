<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('name', 150);
            $table->string('type', 30)->default('router'); // core_router, router, switch, olt, ap, server, node
            $table->string('ip_address', 100);
            $table->string('mac_address', 50)->nullable();
            $table->string('vendor', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('location', 150)->nullable();
            $table->unsignedBigInteger('parent_id')->nullable()->index();

            // icmp = ICMP ping, tcp = TCP connect probe
            $table->string('check_type', 10)->default('icmp');
            $table->unsignedInteger('tcp_port')->nullable();

            $table->boolean('is_monitored')->default(true);
            $table->string('status', 20)->default('unknown'); // up, down, unknown
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('last_up_at')->nullable();
            $table->timestamp('last_down_at')->nullable();

            // manual canvas position for the topology map
            $table->decimal('map_x', 10, 2)->nullable();
            $table->decimal('map_y', 10, 2)->nullable();

            $table->string('snmp_community', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['admin_id', 'status']);
            $table->index(['admin_id', 'ip_address']);
        });

        Schema::create('network_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('source_device_id')->index();
            $table->unsignedBigInteger('target_device_id')->index();
            $table->string('label', 100)->nullable();
            $table->string('medium', 30)->default('ethernet'); // fiber, ethernet, wireless
            $table->string('status', 20)->default('unknown'); // up, down, unknown
            $table->decimal('utilization', 5, 2)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->index(['admin_id', 'status']);
        });

        Schema::create('network_alerts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->unsignedBigInteger('device_id')->nullable()->index();
            $table->unsignedBigInteger('link_id')->nullable()->index();
            $table->string('event', 40); // device_down, device_up, link_down, link_up, pppoe_down, test
            $table->string('severity', 20)->default('critical'); // critical, warning, info
            $table->string('title', 190);
            $table->text('message')->nullable();
            $table->string('channel', 20)->default('telegram');
            $table->string('status', 20)->default('pending'); // pending, sent, failed, skipped
            $table->text('response')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['admin_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_alerts');
        Schema::dropIfExists('network_links');
        Schema::dropIfExists('network_devices');
    }
};
