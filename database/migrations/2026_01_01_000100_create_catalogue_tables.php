<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('group', 50)->default('general')->index();
            $table->timestamps();
        });

        Schema::create('retailers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('retailer_code', 20)->unique();
            $table->string('store_name');
            $table->string('owner_name');
            $table->string('contact_person')->nullable();
            $table->string('mobile', 15)->index();
            $table->string('alternate_mobile', 15)->nullable();
            $table->string('email')->nullable();
            $table->string('gst_number', 15)->nullable();
            $table->string('drug_license_1', 60)->nullable();
            $table->string('drug_license_2', 60)->nullable();
            $table->date('drug_license_expiry')->nullable()->index();
            $table->string('drug_license_document')->nullable();   // private disk path
            $table->string('gst_certificate')->nullable();         // private disk path
            $table->boolean('license_verified')->default(false)->index();
            $table->timestamp('license_verified_at')->nullable();
            $table->foreignId('license_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('address');
            $table->string('city', 100)->index();
            $table->string('district', 100)->nullable()->index();
            $table->string('state', 100)->default('West Bengal');
            $table->string('pincode', 6);
            $table->text('admin_remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('store_name');
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 20)->unique();
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'display_order']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('icon', 60)->nullable();   // Bootstrap icon class
            $table->string('image')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'display_order']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 50)->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('generic_name')->nullable();
            $table->string('strength', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('pack_size', 100);
            $table->enum('order_unit', ['box', 'strip', 'bottle', 'tube', 'packet', 'sachet', 'piece', 'vial', 'carton']);
            $table->unsignedInteger('min_order_qty')->default(1);
            $table->unsignedInteger('max_order_qty')->nullable();
            $table->decimal('mrp', 10, 2)->nullable();
            $table->decimal('wholesale_rate', 10, 2)->nullable();
            $table->string('hsn_code', 20)->nullable();
            $table->decimal('gst_rate', 5, 2)->nullable();
            $table->string('scheme_details')->nullable();
            $table->enum('availability', ['in_stock', 'out_of_stock', 'coming_soon', 'temporarily_unavailable'])->default('in_stock');
            $table->boolean('track_quantity')->default(false);
            $table->unsignedInteger('available_quantity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_new_arrival')->default(false);
            $table->unsignedInteger('display_order')->default(0);
            // Restriction: medicines that may only be ordered by retailers holding a valid, verified drug licence.
            $table->boolean('requires_drug_license')->default(true);
            $table->string('restriction_note')->nullable();
            $table->timestamps();
            $table->softDeletes();   // soft delete == archive

            $table->index('name');
            $table->index('generic_name');
            $table->index(['company_id', 'is_active']);
            $table->index(['category_id', 'is_active']);
            $table->index(['availability', 'is_active']);
            $table->index(['is_featured', 'is_active']);
        });

        Schema::create('product_schemes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('min_order_qty');
            $table->unsignedInteger('free_qty')->default(0);
            $table->text('description')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'ends_at']);
        });

        Schema::create('product_availability_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('old_availability', 30)->nullable();
            $table->string('new_availability', 30);
            $table->unsignedInteger('old_quantity')->nullable();
            $table->unsignedInteger('new_quantity')->nullable();
            $table->string('source', 30)->default('manual');   // manual, bulk, import, order
            $table->string('remarks')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('desktop_image');
            $table->string('mobile_image')->nullable();
            $table->string('description')->nullable();
            $table->enum('link_type', ['none', 'company', 'product', 'category', 'offers'])->default('none');
            $table->unsignedBigInteger('link_id')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
        Schema::dropIfExists('product_availability_logs');
        Schema::dropIfExists('product_schemes');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('retailers');
        Schema::dropIfExists('settings');
    }
};
