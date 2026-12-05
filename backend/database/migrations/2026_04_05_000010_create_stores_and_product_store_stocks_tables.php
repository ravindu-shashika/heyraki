<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->boolean('is_online')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_store_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('size', 10);
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'store_id', 'size']);
        });

        $onlineId = DB::table('stores')->insertGetId([
            'name' => 'Online Warehouse',
            'slug' => 'online-warehouse',
            'address' => null,
            'city' => null,
            'is_online' => true,
            'is_active' => true,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $products = DB::table('products')->select('id', 'size_stocks', 'sizes', 'stock')->get();
        $now = now();

        foreach ($products as $product) {
            $stocks = json_decode($product->size_stocks ?? '[]', true);
            if (! is_array($stocks) || $stocks === []) {
                $sizes = json_decode($product->sizes ?? '[]', true);
                if (! is_array($sizes) || $sizes === []) {
                    continue;
                }
                $total = (int) ($product->stock ?? 0);
                $count = count($sizes);
                $base = intdiv($total, $count);
                $remainder = $total % $count;
                $stocks = [];
                foreach (array_values($sizes) as $index => $size) {
                    $stocks[(string) $size] = max(0, $base + ($index === $count - 1 ? $remainder : 0));
                }
            }

            foreach ($stocks as $size => $qty) {
                $size = (string) $size;
                if ($size === '') {
                    continue;
                }
                DB::table('product_store_stocks')->insert([
                    'product_id' => $product->id,
                    'store_id' => $onlineId,
                    'size' => $size,
                    'quantity' => max(0, (int) $qty),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_store_stocks');
        Schema::dropIfExists('stores');
    }
};
