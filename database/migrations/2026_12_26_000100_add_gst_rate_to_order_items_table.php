<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * GST rate of each order line, saved when the order is placed (like the rate), so the order PDF's
 * totals do not change if a product's GST is edited later. Existing priced lines take the
 * product's current GST rate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('gst_rate', 5, 2)->nullable()->after('rate');
        });

        DB::table('order_items')->whereNotNull('order_items.rate')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->update(['order_items.gst_rate' => DB::raw('products.gst_rate')]);
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('gst_rate');
        });
    }
};
