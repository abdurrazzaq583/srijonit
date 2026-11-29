<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vpn_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('password');
            $table->string('connect_to')->nullable();
            $table->string('fixed_ip')->nullable();
            $table->integer('api_port')->nullable();
            $table->integer('winbox_port')->nullable();
            $table->integer('web_port')->nullable();
            $table->integer('api_to')->default(8728);
            $table->integer('winbox_to')->default(8291);
            $table->integer('web_to')->default(80);
            $table->string('verify_cert')->default('OFF');
            $table->boolean('disabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vpn_accounts');
    }
};