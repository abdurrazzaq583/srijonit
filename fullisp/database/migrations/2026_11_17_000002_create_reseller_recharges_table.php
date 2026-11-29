<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reseller_recharges', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->index();
            $table->unsignedBigInteger('reseller_id')->index();
            $table->unsignedBigInteger('approver_id')->nullable()->index();
            $table->decimal('amount', 12, 2);
            $table->string('method', 40)->default('bKash');
            $table->string('sender')->nullable();
            $table->string('trx_id')->nullable()->index();
            $table->string('status', 20)->default('pending')->index();
            $table->string('notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('reseller_id')->references('id')->on('resellers')->cascadeOnDelete();
            $table->foreign('approver_id')->references('id')->on('resellers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_recharges');
    }
};
