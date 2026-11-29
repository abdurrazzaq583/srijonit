<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $collate = Schema::getConnection()->getDriverName() !== 'sqlite';

        Schema::create('admins', function (Blueprint $table) use ($collate) {
            $table->id();
            $username = $table->string('username');
            if ($collate) {
                $username->collation('utf8mb4_bin');
            }
            $username->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('full_name');
            $table->enum('role', ['superadmin', 'admin', 'operator']);
            $table->string('phone')->nullable();
            $table->string('avatar')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamp('last_login')->nullable();
            $table->integer('login_attempts')->default(0);
            $table->timestamp('lock_until')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
