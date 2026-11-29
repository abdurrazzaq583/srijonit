<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('selling_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->foreignId('base_package_id')->constrained('packages')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('bulk_price', 10, 2)->nullable();
            $table->integer('duration_value')->nullable()->comment('minutes');
            $table->integer('device_limit')->nullable();
            $table->boolean('status')->default(true);
            $table->integer('total_sold')->default(0);
            $table->decimal('total_revenue', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('selling_packages');
    }
};
