<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('title');
            $table->string('status', 20)->default('published')->index()->after('slug');
            $table->decimal('compare_at_price', 10, 2)->nullable()->after('price');
            $table->boolean('is_featured')->default(false)->index()->after('compare_at_price');
            $table->timestamp('published_at')->nullable()->after('is_featured');
            $table->unsignedInteger('low_stock_threshold')->default(5)->after('quantity');
            $table->decimal('rating', 3, 2)->default(0)->after('low_stock_threshold');
            $table->unsignedInteger('reviews_count')->default(0)->after('rating');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'slug', 'status', 'compare_at_price', 'is_featured', 'published_at',
                'low_stock_threshold', 'rating', 'reviews_count',
            ]);
        });
    }
};
