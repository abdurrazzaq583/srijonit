<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('gender')->default('male');
            $table->string('university')->nullable();
            $table->string('department')->nullable();
            $table->string('city')->nullable();
            $table->string('thana')->nullable();
            $table->string('area_details')->nullable();
            $table->string('medium_experience')->nullable();
            $table->string('subjects')->nullable();
            $table->string('classes')->nullable();
            $table->string('expected_salary')->nullable();
            $table->decimal('rating', 2, 1)->default(0);
            $table->boolean('verified')->default(true);
            $table->text('voice_intro_text')->nullable();
            $table->string('photo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('city');
            $table->index('gender');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutors');
    }
};
