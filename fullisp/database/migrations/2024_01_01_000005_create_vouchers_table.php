<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_code')->unique();
            $table->string('scratch_code')->nullable();
            $table->foreignId('package_id')->constrained('packages');
            $table->foreignId('router_id')->nullable()->constrained('routers');
            $table->unsignedBigInteger('batch_id')->nullable()->index();
            $table->decimal('price', 10, 2);
            $table->enum('status', ['available', 'used', 'expired', 'disabled'])->default('available');
            $table->foreignId('used_by')->nullable()->constrained('clients');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('printed')->default(false);
            $table->integer('print_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('admins');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
