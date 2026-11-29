<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->foreignId('router_id')->nullable()->after('id')->constrained('routers')->nullOnDelete();
            $table->decimal('duration_hours', 10, 2)->nullable()->after('duration_value');
            $table->string('speed_up')->nullable()->after('speed_limit');
            $table->string('speed_down')->nullable()->after('speed_up');
            $table->integer('device_limit')->nullable()->after('data_cap');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropForeign(['router_id']);
            $table->dropColumn(['router_id', 'duration_hours', 'speed_up', 'speed_down', 'device_limit']);
        });
    }
};
