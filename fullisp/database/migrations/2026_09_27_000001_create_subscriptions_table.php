<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();

            // The subscriber identity stays in `clients`; one client may hold
            // many subscriptions (hotspot + pppoe side by side).
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();

            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('service_type', 20)->index();

            $table->unsignedBigInteger('router_id')->nullable();
            $table->unsignedBigInteger('selling_package_id')->nullable();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->unsignedBigInteger('profile_id')->nullable();

            $table->string('username')->nullable();
            $table->string('remote_address', 64)->nullable();
            $table->string('local_address', 64)->nullable();
            $table->string('profile', 191)->nullable();
            $table->string('mikrotik_ref', 191)->nullable();

            $table->string('status', 20)->default('inactive')->index();
            $table->boolean('is_active')->default(false);

            $table->bigInteger('total_usage')->default(0);
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();

            $table->json('meta')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'service_type']);
            $table->index(['admin_id', 'status']);
            $table->index(['router_id', 'username']);
        });

        Schema::create('service_switches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->unsignedBigInteger('subscription_id')->nullable()->index();
            $table->unsignedBigInteger('admin_id')->nullable();

            $table->string('from_service_type', 20)->nullable();
            $table->string('to_service_type', 20);
            $table->string('status', 20)->default('pending')->index();
            $table->string('current_step', 50)->nullable();

            $table->json('steps')->nullable();
            $table->text('error')->nullable();
            $table->string('reason')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();

            $table->string('idempotency_key', 64)->unique();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_switches');
        Schema::dropIfExists('subscriptions');
    }
};
