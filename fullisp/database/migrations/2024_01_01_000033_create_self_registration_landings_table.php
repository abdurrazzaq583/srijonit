<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('self_registration_landings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('page_name')->default('WiFi Self Registration');
            $table->string('support_phone')->nullable();
            $table->text('guide_text')->nullable();
            $table->string('guide_video_url')->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('require_otp')->default(true);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('self_registration_landings');
    }
};
