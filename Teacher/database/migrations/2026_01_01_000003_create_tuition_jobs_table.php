<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tuition_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('student_class')->nullable();
            $table->string('medium')->nullable();
            $table->string('subjects')->nullable();
            $table->string('days')->nullable();
            $table->string('city')->nullable();
            $table->string('thana')->nullable();
            $table->string('specific_location')->nullable();
            $table->string('salary')->nullable();
            $table->string('preferred_gender')->default('যেকোনো শিক্ষক');
            $table->string('preferred_uni')->nullable();
            $table->string('parent_name')->nullable();
            $table->string('parent_phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('city');
            $table->index('medium');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tuition_jobs');
    }
};
