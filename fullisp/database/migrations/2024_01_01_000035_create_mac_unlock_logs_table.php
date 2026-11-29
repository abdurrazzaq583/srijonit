<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mac_unlock_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('phone')->nullable();
            $table->string('old_mac', 17)->nullable();
            $table->string('new_mac', 17)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('verification_method', 10)->default('none')->comment('otp | none');
            $table->unsignedBigInteger('router_id')->nullable()->index();
            $table->string('radius_server')->nullable();
            $table->string('status', 10)->default('success')->comment('success | failed | blocked');
            $table->string('failure_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mac_unlock_logs');
    }
};
