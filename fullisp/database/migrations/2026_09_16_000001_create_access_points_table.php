<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_points', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->unsignedBigInteger('router_id')->nullable()->index();
            $table->string('name');
            $table->string('model')->nullable();
            $table->string('ip_address');
            $table->string('ssh_port')->default('22');
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('location')->nullable();
            $table->string('mac_address')->nullable();
            $table->enum('status', ['online', 'offline', 'maintenance'])->default('offline');
            $table->timestamp('last_checked_at')->nullable();
            $table->json('system_info')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('router_id')->references('id')->on('routers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_points');
    }
};
