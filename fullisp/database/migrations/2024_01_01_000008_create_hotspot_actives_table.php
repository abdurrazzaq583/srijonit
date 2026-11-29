<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotspot_actives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients');
            $table->foreignId('router_id')->nullable()->constrained('routers');
            $table->string('username');
            $table->string('ip_address')->nullable();
            $table->string('mac_address')->nullable();
            $table->string('uptime')->nullable();
            $table->bigInteger('bytes_in')->default(0);
            $table->bigInteger('bytes_out')->default(0);
            $table->string('session_id')->nullable();
            $table->string('server_name')->nullable();
            $table->timestamp('started_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotspot_actives');
    }
};
