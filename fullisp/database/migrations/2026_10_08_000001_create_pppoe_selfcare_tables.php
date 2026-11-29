<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pppoe_support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('pppoe_user_id')->constrained('pppoe_users')->cascadeOnDelete();
            $table->string('subject');
            $table->text('message');
            $table->string('status', 20)->default('open');
            $table->text('admin_reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->index(['admin_id', 'status']);
        });

        Schema::create('pppoe_selfcare_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('pppoe_user_id')->constrained('pppoe_users')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('requested_value')->nullable();
            $table->unsignedSmallInteger('requested_days')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('admin_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['admin_id', 'status']);
            $table->index(['pppoe_user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pppoe_selfcare_requests');
        Schema::dropIfExists('pppoe_support_tickets');
    }
};
