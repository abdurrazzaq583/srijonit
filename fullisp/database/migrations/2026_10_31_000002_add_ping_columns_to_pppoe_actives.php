<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pppoe_actives', function (Blueprint $table) {
            if (! Schema::hasColumn('pppoe_actives', 'ping_ms')) {
                $table->unsignedInteger('ping_ms')->nullable()->after('synced_at');
            }
            if (! Schema::hasColumn('pppoe_actives', 'is_reachable')) {
                $table->boolean('is_reachable')->nullable()->after('ping_ms');
            }
            if (! Schema::hasColumn('pppoe_actives', 'last_ping_at')) {
                $table->timestamp('last_ping_at')->nullable()->after('is_reachable');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pppoe_actives', function (Blueprint $table) {
            foreach (['last_ping_at', 'is_reachable', 'ping_ms'] as $column) {
                if (Schema::hasColumn('pppoe_actives', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
