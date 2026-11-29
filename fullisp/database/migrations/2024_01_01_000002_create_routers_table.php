<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('ip_address')->unique();
            $table->string('api_port')->default('8728');
            $table->string('username');
            $table->string('password');
            $table->string('location')->nullable();
            $table->string('hotspot_interface')->default('ether2');
            $table->string('hotspot_server')->default('hotspot1');
            $table->string('address_pool')->nullable();
            $table->string('dns_name')->nullable();
            $table->enum('status', ['online', 'offline', 'maintenance'])->default('offline');
            $table->timestamp('last_sync')->nullable();
            $table->json('system_info')->nullable();
            $table->integer('total_active_users')->default(0);
            $table->integer('total_registered_users')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routers');
    }
};
