<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->string('product_name')->nullable()->after('supplier_item_id');
            $table->decimal('price', 15, 2)->nullable()->after('product_name');
            $table->foreignId('unit_id')->nullable()->after('price')->constrained('units')->onDelete('set null');
        });

        Schema::table('supplier_items', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('unit_id')->constrained('categories')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
            $table->dropColumn(['product_name', 'price', 'unit_id']);
        });

        Schema::table('supplier_items', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropColumn('category_id');
        });
    }
};
