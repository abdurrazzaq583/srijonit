<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['daily', 'weekly', 'monthly', 'timely', 'unlimited']);
            $table->integer('duration_value')->nullable()->comment('minutes');
            $table->decimal('price', 10, 2);
            $table->string('speed_limit')->nullable();
            $table->string('rate_limit_up')->nullable();
            $table->string('rate_limit_down')->nullable();
            $table->bigInteger('data_cap')->nullable();
            $table->string('user_profile')->nullable();
            $table->string('burst_limit')->nullable();
            $table->string('burst_threshold')->nullable();
            $table->string('burst_time')->nullable();
            $table->integer('priority')->default(0);
            $table->boolean('status')->default(true);
            $table->integer('total_sold')->default(0);
            $table->decimal('total_revenue', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
