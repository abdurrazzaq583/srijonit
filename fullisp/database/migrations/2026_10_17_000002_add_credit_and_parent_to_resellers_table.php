<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resellers', function (Blueprint $table) {
            $table->decimal('credit_limit', 12, 2)->default(0)->after('balance');
            $table->foreignId('parent_id')->nullable()->after('admin_id')->constrained('resellers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('resellers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('credit_limit');
        });
    }
};
