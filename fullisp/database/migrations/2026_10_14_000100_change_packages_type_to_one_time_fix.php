<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Packages now describe a billing model with two values:
     *  - one_time : a single fixed period (voucher / self-register style)
     *  - fix      : recurring monthly on the same day-of-month
     *
     * The legacy enum (daily/weekly/monthly/timely/unlimited) is widened to a
     * plain string so the new values fit, then existing rows are mapped.
     */
    public function up(): void
    {
        // SQLite stores the original enum as a regular text column, so the new
        // values fit without altering its schema. Keep the wider type change
        // for MySQL, where the legacy enum rejects the new billing names.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE packages MODIFY type VARCHAR(20) NOT NULL DEFAULT 'one_time'");
        }

        DB::table('packages')->whereIn('type', ['monthly', 'unlimited'])->update(['type' => 'fix']);
        DB::table('packages')->whereIn('type', ['daily', 'weekly', 'timely'])->update(['type' => 'one_time']);
    }

    public function down(): void
    {
        DB::table('packages')->where('type', 'fix')->update(['type' => 'monthly']);
        DB::table('packages')->where('type', 'one_time')->update(['type' => 'daily']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE packages MODIFY type ENUM('daily','weekly','monthly','timely','unlimited') NOT NULL");
        }
    }
};
