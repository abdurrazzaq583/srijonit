<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('router_ip', 45)->nullable();
            $table->string('severity', 50)->nullable();
            $table->text('message');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('router_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('router_name');
            $table->string('ip_address');
            $table->string('status');
            $table->timestamps();
            $table->foreign('admin_id')->references('id')->on('admins')->onDelete('cascade');
        });

        Schema::create('btrc_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('router_id')->nullable();
            $table->string('router_name')->nullable();
            $table->string('router_ip', 45)->nullable();
            $table->string('subscriber_username', 100)->nullable();
            $table->string('subscriber_ip', 45)->nullable();
            $table->string('subscriber_mac', 32)->nullable();
            $table->string('user_type', 30)->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_id', 100)->nullable();
            $table->string('mobile_no', 30)->nullable();
            $table->string('session_id', 100)->nullable();
            $table->string('zone_name')->nullable();
            $table->string('event_type', 50);
            $table->string('protocol', 20)->nullable();
            $table->string('source_ip', 45)->nullable();
            $table->unsignedInteger('source_port')->nullable();
            $table->string('public_nat_ip', 45)->nullable();
            $table->unsignedInteger('public_nat_port')->nullable();
            $table->string('destination_ip', 45)->nullable();
            $table->unsignedInteger('destination_port')->nullable();
            $table->string('domain', 255)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('status', 50)->nullable();
            $table->text('raw_message')->nullable();
            $table->timestamp('logged_at')->useCurrent();

            $table->index(['admin_id', 'logged_at']);
            $table->index(['subscriber_username', 'logged_at']);
            $table->index(['subscriber_ip', 'logged_at']);
            $table->index(['domain', 'logged_at']);
            $table->index(['destination_ip', 'logged_at']);
        });

        Schema::create('isp_connection_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('router_id');
            $table->string('username', 100)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('mac', 20)->nullable();
            $table->string('event_type', 50)->nullable();
            $table->string('status', 20)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['username', 'ip', 'created_at'], 'btrc_search_idx');
            $table->index(['router_id', 'created_at']);
            $table->index(['admin_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('isp_connection_logs');
        Schema::dropIfExists('btrc_activity_logs');
        Schema::dropIfExists('router_logs');
        Schema::dropIfExists('logs');
    }
};
