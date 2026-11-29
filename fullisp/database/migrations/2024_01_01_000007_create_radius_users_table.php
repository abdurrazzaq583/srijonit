<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radius_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('username')->unique();
            $table->string('password');
            $table->string('nas_ip_address')->nullable();
            $table->string('framed_ip_address')->nullable();
            $table->string('service_type')->nullable();
            $table->string('fwd_protocol')->nullable();
            $table->integer('max_simultaneous')->default(1);
            $table->timestamp('expiration')->nullable();
            $table->string('reply_message')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radius_users');
    }
};
