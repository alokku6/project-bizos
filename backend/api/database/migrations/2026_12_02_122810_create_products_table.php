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
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();

            $table->foreignId('unit_id')
                ->nullable()
                ->constrained('units')
                ->nullOnDelete();

            $table->string('name', 200);
            $table->string('slug', 220);
            $table->string('sku', 100)->nullable();
            $table->string('barcode', 100)->nullable();

            $table->text('description')->nullable();

            $table->string('product_type', 30)->default('goods');
            $table->string('track_inventory', 20)->default('yes');

            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->decimal('mrp', 15, 2)->nullable();

            $table->decimal('opening_stock', 15, 3)->default(0);
            $table->decimal('minimum_stock', 15, 3)->default(0);

            $table->string('status', 20)->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['business_id', 'slug']);
            $table->unique(['business_id', 'sku']);
            $table->unique(['business_id', 'barcode']);

            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
