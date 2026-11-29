<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('pin', 12)->nullable()->after('password');
            $table->timestamp('pin_set_at')->nullable()->after('pin');
            $table->string('active_session_id')->nullable()->after('mikrotik_bound');
            $table->integer('active_router_id')->nullable()->after('active_session_id');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['pin', 'pin_set_at', 'active_session_id', 'active_router_id']);
        });
    }
};
