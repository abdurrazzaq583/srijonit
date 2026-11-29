<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropUnique('routers_ip_address_unique');
        });

        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('UPDATE routers SET name = name || "_" || id WHERE id NOT IN (SELECT min_id FROM (SELECT MIN(id) AS min_id FROM routers GROUP BY name) AS t)');
        } else {
            DB::statement('UPDATE routers SET name = CONCAT(name, "_", id) WHERE id NOT IN (SELECT min_id FROM (SELECT MIN(id) AS min_id FROM routers GROUP BY name) AS t)');
        }

        Schema::table('routers', function (Blueprint $table) {
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropUnique('routers_name_unique');
            $table->unique('ip_address');
        });
    }
};
