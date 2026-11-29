<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MySQL side of the log / traffic stack.
 *
 * MySQL remains the source of truth for relational data (users, packages,
 * routers, radacct, audit). High-volume NAT/flow logs and time-series samples
 * are also mirrored here so the application works without ClickHouse; when a
 * ClickHouse node is configured those tables only receive a rolling window.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nat_logs')) {
            Schema::create('nat_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->unsignedBigInteger('router_id')->nullable();
                $table->string('username', 100)->nullable();
                $table->string('event_type', 40)->default('nat');
                $table->timestamp('logged_at', 3)->nullable();
                $table->string('source_ip', 45)->nullable();
                $table->unsignedInteger('source_port')->nullable();
                $table->string('public_ip', 45)->nullable();
                $table->unsignedInteger('public_port_start')->nullable();
                $table->unsignedInteger('public_port_end')->nullable();
                $table->string('dest_ip', 45)->nullable();
                $table->unsignedInteger('dest_port')->nullable();
                $table->string('protocol', 20)->nullable();
                $table->string('action', 30)->nullable();
                $table->string('domain', 255)->nullable();
                $table->unsignedBigInteger('bytes')->default(0);
                $table->text('raw_message')->nullable();
                $table->timestamps();

                $table->index(['logged_at', 'source_ip'], 'nat_time_src_idx');
                $table->index(['admin_id', 'logged_at'], 'nat_admin_time_idx');
                $table->index(['public_ip', 'public_port_start'], 'nat_public_idx');
                $table->index(['username', 'logged_at'], 'nat_user_time_idx');
            });
        }

        if (! Schema::hasTable('snmp_interfaces')) {
            Schema::create('snmp_interfaces', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->string('device_type', 30)->default('network_device');
                $table->unsignedBigInteger('device_id');
                $table->unsignedInteger('if_index');
                $table->string('if_name', 128)->nullable();
                $table->string('if_descr', 255)->nullable();
                $table->string('if_alias', 255)->nullable();
                $table->unsignedBigInteger('if_speed')->default(0);
                $table->string('oper_status', 20)->default('unknown');
                $table->timestamps();

                $table->unique(['device_type', 'device_id', 'if_index'], 'snmp_if_unique');
            });
        }

        if (! Schema::hasTable('interface_traffic_samples')) {
            Schema::create('interface_traffic_samples', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->string('device_type', 30)->default('network_device');
                $table->unsignedBigInteger('device_id');
                $table->unsignedInteger('if_index');
                $table->timestamp('sampled_at')->nullable();
                $table->unsignedBigInteger('in_octets')->default(0);
                $table->unsignedBigInteger('out_octets')->default(0);
                $table->unsignedBigInteger('in_bps')->default(0);
                $table->unsignedBigInteger('out_bps')->default(0);
                $table->float('utilization')->nullable();

                $table->index(['device_type', 'device_id', 'if_index', 'sampled_at'], 'traffic_dev_if_time_idx');
                $table->index('sampled_at', 'traffic_time_idx');
            });
        }

        if (! Schema::hasTable('device_health_samples')) {
            Schema::create('device_health_samples', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->string('device_type', 30)->default('network_device');
                $table->unsignedBigInteger('device_id');
                $table->timestamp('sampled_at')->nullable();
                $table->float('cpu_percent')->nullable();
                $table->float('memory_percent')->nullable();
                $table->unsignedBigInteger('uptime_seconds')->nullable();
                $table->float('temperature')->nullable();
                $table->json('raw')->nullable();

                $table->index(['device_type', 'device_id', 'sampled_at'], 'health_dev_time_idx');
                $table->index('sampled_at', 'health_time_idx');
            });
        }

        if (! Schema::hasTable('admin_audit_logs')) {
            // Intentionally not created: the pre-existing `activity_logs`
            // table (ActivityLog model) is reused for the admin audit trail,
            // with method/path/status stored in its metadata JSON column.
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('device_health_samples');
        Schema::dropIfExists('interface_traffic_samples');
        Schema::dropIfExists('snmp_interfaces');
        Schema::dropIfExists('nat_logs');
    }
};
