<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_reports', function (Blueprint $table) {
            // bound_mac  = MAC stored in billing for this hotspot user (before login)
            // current_mac = MAC the router actually saw for this device
            $table->string('bound_mac', 24)->nullable()->after('username')->index();
            $table->string('current_mac', 24)->nullable()->after('bound_mac')->index();
            $table->string('mac_status', 20)->nullable()->after('current_mac')->index();
            $table->text('mac_message')->nullable()->after('mac_status');
        });
    }

    public function down(): void
    {
        Schema::table('doctor_reports', function (Blueprint $table) {
            $table->dropColumn(['bound_mac', 'current_mac', 'mac_status', 'mac_message']);
        });
    }
};
