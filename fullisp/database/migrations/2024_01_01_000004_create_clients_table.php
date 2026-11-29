<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $collate = Schema::getConnection()->getDriverName() !== 'sqlite';
        Schema::create('clients', function (Blueprint $table) use ($collate) {
            $table->id();
            $table->string('client_id')->unique();
            $username = $table->string('username');
            if ($collate) {
                $username->collation('utf8mb4_bin');
            }
            $username->unique();
            $table->string('password');
            $table->string('full_name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('mac_address')->nullable();
            $table->foreignId('package_id')->nullable()->constrained('packages');
            $table->foreignId('router_id')->nullable()->constrained('routers');
            $table->enum('registered_by', ['admin', 'self', 'voucher'])->default('admin');
            $table->string('registration_ip')->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended', 'expired'])->default('inactive');
            $table->foreignId('voucher_id')->nullable();
            $table->string('speed_profile')->nullable();
            $table->timestamp('expire_at')->nullable();
            $table->timestamp('last_login')->nullable();
            $table->bigInteger('total_usage')->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->boolean('is_active')->default(false);
            $table->boolean('mikrotik_bound')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
