<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('role', 30)->default('customer')->after('password');
            $table->text('address')->nullable()->after('role');
            $table->string('area')->nullable()->after('address');
            $table->boolean('is_active')->default(true)->after('area');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'role', 'address', 'area', 'is_active', 'last_login_at',
            ]);
        });
    }
};