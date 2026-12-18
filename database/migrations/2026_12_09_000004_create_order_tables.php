<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->unique();
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->string('status')->default('pending_payment')->index();
            $t->string('customer_name');
            $t->string('customer_phone', 40);
            $t->string('customer_email');
            $t->string('fulfilment');                       // delivery | pickup
            $t->text('address')->nullable();
            $t->text('note')->nullable();
            $t->unsignedInteger('subtotal_ngn');
            $t->unsignedInteger('delivery_fee_ngn')->default(0);
            $t->unsignedInteger('total_ngn');
            $t->string('rider_name')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['branch_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_item_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('menu_item_size_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');                             // snapshot: survives later menu edits
            $t->string('size_label')->nullable();
            $t->unsignedInteger('unit_price_ngn');
            $t->unsignedSmallInteger('qty');
            $t->unsignedInteger('line_total_ngn');
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('provider')->default('paystack');
            $t->string('reference')->unique();
            $t->string('status')->default('pending');
            $t->unsignedBigInteger('amount_kobo');
            $t->string('currency', 3)->default('NGN');
            $t->string('provider_transaction_id')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::create('order_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('from_status')->nullable();
            $t->string('to_status');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('webhook_events', function (Blueprint $t) {
            $t->id();
            $t->string('provider');
            $t->string('body_hash', 64)->unique();          // identical replays are ignored
            $t->string('event')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['webhook_events', 'order_events', 'payments', 'order_items', 'orders'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
