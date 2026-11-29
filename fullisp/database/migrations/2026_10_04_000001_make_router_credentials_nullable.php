<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A RADIUS-mode router is never reached over the MikroTik API: the RADIUS
     * driver talks to FreeRADIUS, and the connection check is a plain TCP
     * probe of the API port. The login was still mandatory, so the form asked
     * for credentials nothing would ever read.
     */
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->string('username')->nullable()->change();
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->string('username')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
    }
};
