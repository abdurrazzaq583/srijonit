<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // A "MAC fresh" reset records when the device lock was cleared, so
            // the periodic MAC sync only binds devices seen on sessions that
            // started after the reset - otherwise the old MAC would be re-bound
            // straight away from stale accounting rows.
            $table->timestamp('mac_reset_at')->nullable()->after('mac_address');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('mac_reset_at');
        });
    }
};
