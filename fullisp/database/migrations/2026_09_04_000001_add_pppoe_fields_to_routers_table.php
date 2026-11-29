<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            if (! Schema::hasColumn('routers', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->index();
            }
            if (! Schema::hasColumn('routers', 'auto_check_unit')) {
                $table->string('auto_check_unit')->nullable();
            }
            if (! Schema::hasColumn('routers', 'sync_time')) {
                $table->integer('sync_time')->default(5);
            }
            if (! Schema::hasColumn('routers', 'router_type')) {
                $table->string('router_type')->default('BOTH');
            }
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn(['branch_id', 'auto_check_unit', 'sync_time', 'router_type']);
        });
    }
};
