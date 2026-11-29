<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('apply_credits')->default(0)->after('credits');
            $table->unsignedInteger('free_applies_left')->default(0)->after('apply_credits');
            $table->string('free_applies_month', 7)->nullable()->after('free_applies_left');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['apply_credits', 'free_applies_left', 'free_applies_month']);
        });
    }
};
