<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Purchasing module (suppliers and supplier purchase orders) was removed from the application.
 * Drops its tables and its settings / numbering rows. down() recreates the empty tables only;
 * restore a database backup to get the data back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('supplier_companies');
        Schema::dropIfExists('suppliers');

        DB::table('settings')->whereIn('key', ['po_prefix', 'po_terms'])->delete();
        DB::table('order_sequences')->where('type', 'purchase_order')->delete();
    }

    public function down(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->string('contact_person')->nullable();
            $table->string('mobile', 15)->nullable();
            $table->string('email')->nullable();
            $table->string('gstin', 15)->nullable();
            $table->string('drug_license_details')->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
        });
        Schema::create('supplier_companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['supplier_id', 'company_id']);
        });
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number', 40)->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->date('po_date')->index();
            $table->date('expected_delivery_date')->nullable();
            $table->enum('status', ['draft', 'issued', 'cancelled'])->default('issued')->index();

            // Supplier snapshot
            $table->string('supplier_name');
            $table->text('supplier_address')->nullable();
            $table->string('supplier_gstin', 15)->nullable();

            // Indicative amounts only. No payment / ledger functionality.
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('gst_amount', 12, 2)->default(0);
            $table->decimal('other_charges', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);

            $table->string('batch_requirement')->nullable();
            $table->string('expiry_requirement')->nullable();
            $table->text('remarks')->nullable();
            $table->text('terms')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description');
            $table->string('pack_size', 100)->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('rate', 10, 2)->nullable();
            $table->decimal('gst_rate', 5, 2)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('gst_amount', 12, 2)->default(0);
            $table->timestamps();
        });
    }
};
