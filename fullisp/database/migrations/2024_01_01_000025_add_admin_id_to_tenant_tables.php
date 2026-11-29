<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'routers',
        'packages',
        'clients',
        'vouchers',
        'transactions',
        'expenses',
        'expense_categories',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('admin_id')->nullable()->after('id');
                $t->index('admin_id');
            });
        }

        // Backfill existing data to the first ISP admin so nothing is orphaned.
        $firstAdminId = DB::table('admins')->orderBy('id')->value('id');
        if ($firstAdminId) {
            foreach ($this->tables as $table) {
                DB::table($table)->whereNull('admin_id')->update(['admin_id' => $firstAdminId]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('admin_id');
            });
        }
    }
};
