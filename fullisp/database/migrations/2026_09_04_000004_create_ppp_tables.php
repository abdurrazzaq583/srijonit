<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppp_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('router_id');
            $table->string('mikrotik_id')->nullable();
            $table->string('name');
            $table->string('local_address')->nullable();
            $table->string('remote_address')->nullable();
            $table->string('rate_limit')->nullable();
            $table->string('session_timeout')->nullable();
            $table->string('only_one')->default('yes');
            $table->timestamps();

            $table->foreign('admin_id')->references('id')->on('admins')->onDelete('cascade');
            $table->foreign('router_id')->references('id')->on('routers')->onDelete('cascade');
        });

        Schema::create('pppoe_users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('router_id');
            $table->unsignedBigInteger('profile_id')->nullable();
            $table->string('mikrotik_id')->nullable();
            $table->string('username');
            $table->string('password');
            $table->string('profile')->default('default');
            $table->string('local_address')->nullable();
            $table->string('remote_address')->nullable();
            $table->string('caller_id')->nullable();
            $table->string('comment')->nullable();
            $table->boolean('is_disabled')->default(false);
            $table->timestamps();

            $table->foreign('admin_id')->references('id')->on('admins')->onDelete('cascade');
            $table->foreign('router_id')->references('id')->on('routers')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pppoe_users');
        Schema::dropIfExists('ppp_profiles');
    }
};
