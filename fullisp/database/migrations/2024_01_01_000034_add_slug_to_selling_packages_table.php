<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('selling_packages', function (Blueprint $table) {
            $table->string('slug', 20)->nullable()->unique()->after('name');
        });

        $rows = DB::table('selling_packages')->whereNull('slug')->get(['id', 'name']);

        foreach ($rows as $row) {
            do {
                $slug = Str::lower(Str::random(10));
                $exists = DB::table('selling_packages')->where('slug', $slug)->exists();
            } while ($exists);

            DB::table('selling_packages')->where('id', $row->id)->update(['slug' => $slug]);
        }
    }

    public function down(): void
    {
        Schema::table('selling_packages', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
