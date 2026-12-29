<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            // One persistent cart per retailer.
            $table->foreignId('retailer_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['cart_id', 'product_id']);
        });

        Schema::create('order_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);              // order | purchase_order
            $table->string('financial_year', 9);     // 2026-27
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['type', 'financial_year']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('retailer_id')->constrained()->restrictOnDelete();
            $table->dateTime('order_date')->index();
            $table->enum('status', [
                'pending', 'awaiting_retailer_confirmation', 'confirmed', 'processing',
                'dispatched', 'completed', 'rejected', 'cancelled',
            ])->default('pending')->index();

            // Retailer snapshot at the time of ordering
            $table->string('retailer_code', 20);
            $table->string('store_name');
            $table->string('mobile', 15);
            $table->string('gst_number', 15)->nullable();
            $table->text('delivery_address');
            $table->string('city', 100)->nullable()->index();

            $table->text('remarks')->nullable();
            $table->text('admin_remarks')->nullable();
            $table->unsignedInteger('total_items')->default(0);
            $table->boolean('is_modified')->default(false);
            $table->boolean('stock_reserved')->default(false);
            $table->string('idempotency_key', 64);
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['retailer_id', 'idempotency_key']);
            $table->index(['retailer_id', 'status']);
            $table->index(['status', 'order_date']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();

            // Product snapshot
            $table->string('sku', 50);
            $table->string('product_name');
            $table->string('company_name');
            $table->string('category_name')->nullable();
            $table->string('generic_name')->nullable();
            $table->string('strength', 100)->nullable();
            $table->string('pack_size', 100);
            $table->string('order_unit', 20);
            $table->decimal('rate', 10, 2)->nullable();   // informational only

            $table->unsignedInteger('requested_qty');
            $table->unsignedInteger('confirmed_qty')->nullable();
            $table->unsignedInteger('free_qty')->default(0);
            $table->string('scheme_text')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'order_id']);
            $table->index('company_id');
        });

        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });

        Schema::create('order_item_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('requested_qty');
            $table->unsignedInteger('previous_qty')->nullable();
            $table->unsignedInteger('new_qty');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_revisions');
        Schema::dropIfExists('order_status_logs');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('order_sequences');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
