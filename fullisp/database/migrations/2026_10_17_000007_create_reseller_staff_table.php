<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reseller_staff')) {
            return;
        }

        Schema::create('reseller_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $table->foreignId('reseller_id')->constrained('resellers')->cascadeOnDelete();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('password');
            $table->json('permissions')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamp('last_login')->nullable();
            $table->unsignedInteger('login_attempts')->default(0);
            $table->timestamp('lock_until')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['reseller_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_staff');
    }
};
