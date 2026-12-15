<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payments are financial history: no soft deletes, order FK RESTRICT.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('status', 32)->default('pending')->index();
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('currency', 3)->default('VND');
            $table->string('gateway', 64)->nullable()->index();
            $table->string('gateway_transaction_id')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'status']);
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->string('gateway', 64);
            // NOT NULL + unique(gateway, gateway_transaction_id) makes webhook
            // replays idempotent: a duplicate callback violates the unique key.
            $table->string('gateway_transaction_id');
            $table->string('transaction_type', 64)->default('payment')->index();
            $table->string('status', 32)->default('pending')->index();
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('currency', 3)->default('VND');
            $table->json('raw_payload')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'gateway_transaction_id'], 'uq_payment_tx_gateway');
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->string('status', 32)->default('pending')->index();
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('currency', 3)->default('VND');
            $table->string('reason')->nullable();
            $table->string('gateway', 64)->nullable();
            $table->string('gateway_refund_id')->nullable()->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'status']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE payments ADD CONSTRAINT chk_payments_amount CHECK (amount >= 0)');
            DB::statement('ALTER TABLE payment_transactions ADD CONSTRAINT chk_payment_tx_amount CHECK (amount >= 0)');
            DB::statement('ALTER TABLE refunds ADD CONSTRAINT chk_refunds_amount CHECK (amount >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payments');
    }
};
