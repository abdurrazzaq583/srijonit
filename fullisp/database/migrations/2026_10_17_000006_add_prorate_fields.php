<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'disabled_at')) {
                $table->timestamp('disabled_at')->nullable()->after('last_login');
            }
        });

        Schema::table('resellers', function (Blueprint $table) {
            if (! Schema::hasColumn('resellers', 'prorate_days')) {
                $table->boolean('prorate_days')->default(false)->after('id_next');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (Schema::hasColumn('clients', 'disabled_at')) {
                $table->dropColumn('disabled_at');
            }
        });

        Schema::table('resellers', function (Blueprint $table) {
            if (Schema::hasColumn('resellers', 'prorate_days')) {
                $table->dropColumn('prorate_days');
            }
        });
    }
};
