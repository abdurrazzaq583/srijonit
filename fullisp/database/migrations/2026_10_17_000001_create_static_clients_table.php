<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('static_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('ip_address');
            $table->string('mac_address')->nullable();
            $table->string('gateway')->nullable();
            $table->string('subnet_mask', 32)->nullable();
            $table->string('rate_limit')->nullable();
            $table->string('status', 20)->default('active');
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['admin_id', 'status']);
            $table->index(['admin_id', 'ip_address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('static_clients');
    }
};
