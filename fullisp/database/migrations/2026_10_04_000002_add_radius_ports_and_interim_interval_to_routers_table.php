<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Splits the RADIUS registration values a billing panel has to record per
     * NAS into the ones the operator actually types: the accounting and CoA
     * ports alongside the authentication port, and the interim accounting
     * interval the router should use.
     *
     * `interim_interval` is the RouterOS spelling (00:05:00) rather than a
     * number of seconds, because that is what gets typed into
     * /ip/hotspot/profile radius-interim-update and what the operator reads
     * back on the router.
     */
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            if (! Schema::hasColumn('routers', 'accounting_port')) {
                $table->unsignedSmallInteger('accounting_port')->nullable()->after('radius_port');
            }

            if (! Schema::hasColumn('routers', 'coa_port')) {
                $table->unsignedSmallInteger('coa_port')->nullable()->after('accounting_port');
            }

            if (! Schema::hasColumn('routers', 'interim_interval')) {
                $table->string('interim_interval', 8)->nullable()->after('coa_port');
            }
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn(['accounting_port', 'coa_port', 'interim_interval']);
        });
    }
};
