<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pppoe_actives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->unsignedBigInteger('router_id')->nullable()->index();
            $table->unsignedBigInteger('client_id')->nullable()->index();
            $table->string('username', 150)->index();
            $table->string('profile', 150)->nullable();
            $table->string('service_name', 150)->nullable();
            $table->string('caller_id', 150)->nullable();
            $table->string('address', 45)->nullable();
            $table->string('uptime', 40)->nullable();
            $table->bigInteger('bytes_in')->default(0);
            $table->bigInteger('bytes_out')->default(0);
            $table->string('session_id', 100)->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('synced_at')->nullable();
            $table->timestamps();

            $table->index(['router_id', 'username']);
        });

        Schema::create('ai_alerts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->unsignedBigInteger('router_id')->nullable()->index();
            $table->unsignedBigInteger('client_id')->nullable()->index();
            $table->string('type', 40)->index();
            $table->string('severity', 20)->default('info');
            $table->string('title', 190)->nullable();
            $table->text('message')->nullable();
            $table->string('reference', 190)->nullable();
            $table->json('meta')->nullable();
            $table->string('status', 20)->default('open');
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
        });

        Schema::create('usage_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->unsignedBigInteger('router_id')->nullable()->index();
            $table->unsignedBigInteger('client_id')->nullable()->index();
            $table->string('username', 150)->index();
            $table->string('event', 20)->default('update');
            $table->bigInteger('bytes_in')->default(0);
            $table->bigInteger('bytes_out')->default(0);
            $table->boolean('pppoe')->default(true);
            $table->timestamps();

            $table->index(['client_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pppoe_actives');
        Schema::dropIfExists('ai_alerts');
        Schema::dropIfExists('usage_snapshots');
    }
};
