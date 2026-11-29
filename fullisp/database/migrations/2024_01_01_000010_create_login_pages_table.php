<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_pages', function (Blueprint $table) {
            $table->id();
            $table->string('field_name')->unique();
            $table->text('field_value')->nullable();
            $table->enum('field_type', ['text', 'color', 'image', 'html', 'select', 'boolean'])->default('text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_pages');
    }
};
