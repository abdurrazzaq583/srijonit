<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reseller_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->index();
            $table->foreignId('reseller_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('selling_package_id')->constrained()->cascadeOnDelete();
            $table->enum('commission_mode', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('admin_share', 10, 2)->default(50);
            $table->decimal('reseller_share', 10, 2)->default(50);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_commissions');
    }
};
