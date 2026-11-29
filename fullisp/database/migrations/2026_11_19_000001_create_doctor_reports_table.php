<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->unsignedBigInteger('client_id')->nullable()->index();
            $table->string('username', 100)->nullable()->index();
            $table->string('report_id', 60)->index();
            $table->timestamp('checked_at')->nullable();
            $table->string('layer', 40)->nullable()->index();
            $table->string('title', 190)->nullable();
            $table->text('summary')->nullable();
            $table->string('confidence', 20)->nullable();
            $table->json('device')->nullable();
            $table->json('network')->nullable();
            $table->json('checks')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            // One row per report id, so a phone retry does not duplicate a row.
            $table->unique(['report_id', 'username']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_reports');
    }
};
