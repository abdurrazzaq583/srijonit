<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            if (! Schema::hasColumn('routers', 'status')) {
                $table->string('status', 20)->default('offline')->after('router_type');
            }
            if (! Schema::hasColumn('routers', 'last_sync')) {
                $table->timestamp('last_sync')->nullable()->after('status');
            }
            if (! Schema::hasColumn('routers', 'system_info')) {
                $table->json('system_info')->nullable()->after('last_sync');
            }
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            foreach (['status', 'last_sync', 'system_info'] as $column) {
                if (Schema::hasColumn('routers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
