<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reseller_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->index();
            $table->foreignId('reseller_id')->constrained('resellers')->cascadeOnDelete();
            $table->string('subject');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->enum('status', ['open', 'pending', 'answered', 'closed'])->default('open');
            $table->text('message');
            $table->timestamps();
        });

        Schema::create('reseller_ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('reseller_tickets')->cascadeOnDelete();
            $table->enum('author_type', ['reseller', 'admin']);
            $table->unsignedBigInteger('author_id')->nullable();
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_ticket_replies');
        Schema::dropIfExists('reseller_tickets');
    }
};
