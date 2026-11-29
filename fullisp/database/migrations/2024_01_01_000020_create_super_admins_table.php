<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $collate = Schema::getConnection()->getDriverName() !== 'sqlite';
        Schema::create('super_admins', function (Blueprint $table) use ($collate) {
            $table->id();
            $username = $table->string('username');
            if ($collate) {
                $username->collation('utf8mb4_bin');
            }
            $username->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('full_name');
            $table->string('phone')->nullable();
            $table->string('avatar')->nullable();
            $table->timestamp('last_login')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('super_admins');
    }
};
