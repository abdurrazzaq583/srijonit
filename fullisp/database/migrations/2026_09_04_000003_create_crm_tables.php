<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('name');
            $table->text('remarks')->nullable();
            $table->unsignedInteger('client_count')->default(0);
            $table->unsignedInteger('online_count')->default(0);
            $table->unsignedInteger('offline_count')->default(0);
            $table->unsignedInteger('active_count')->default(0);
            $table->unsignedInteger('inactive_count')->default(0);
            $table->timestamps();
            $table->index(['admin_id', 'branch_id']);
        });

        Schema::create('subzones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('zone_id')->index();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('zone_boxes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('zone_id')->index();
            $table->unsignedBigInteger('subzone_id')->nullable()->index();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zone_boxes');
        Schema::dropIfExists('subzones');
        Schema::dropIfExists('zones');
    }
};
