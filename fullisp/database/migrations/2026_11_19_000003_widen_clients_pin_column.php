<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Client::setPin() and the hotspot portal store PINs as bcrypt hashes
     * (60 chars), but the original column was only varchar(12). Widen it so
     * register / voucher / change-PIN / reset-PIN can actually persist.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('pin', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('pin', 12)->nullable()->change();
        });
    }
};
