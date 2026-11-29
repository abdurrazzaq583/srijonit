<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->enum('auth_mode', ['api', 'radius'])->default('api')->after('dns_name');
            $table->string('radius_server')->nullable()->after('auth_mode');
            $table->string('radius_port')->default('1812')->after('radius_server');
            $table->string('radius_secret')->nullable()->after('radius_port');
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn(['auth_mode', 'radius_server', 'radius_port', 'radius_secret']);
        });
    }
};
