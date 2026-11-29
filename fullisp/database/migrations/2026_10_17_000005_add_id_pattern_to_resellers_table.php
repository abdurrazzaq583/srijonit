<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resellers', function (Blueprint $table) {
            if (! Schema::hasColumn('resellers', 'id_prefix')) {
                $table->string('id_prefix')->nullable()->after('parent_id');
            }
            if (! Schema::hasColumn('resellers', 'id_infix')) {
                $table->string('id_infix')->nullable()->after('id_prefix');
            }
            if (! Schema::hasColumn('resellers', 'id_postfix')) {
                $table->string('id_postfix')->nullable()->after('id_infix');
            }
            if (! Schema::hasColumn('resellers', 'id_padding')) {
                $table->unsignedTinyInteger('id_padding')->default(4)->after('id_postfix');
            }
            if (! Schema::hasColumn('resellers', 'id_next')) {
                $table->unsignedBigInteger('id_next')->default(1)->after('id_padding');
            }
        });
    }

    public function down(): void
    {
        Schema::table('resellers', function (Blueprint $table) {
            foreach (['id_prefix', 'id_infix', 'id_postfix', 'id_padding', 'id_next'] as $col) {
                if (Schema::hasColumn('resellers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
