<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'size_stocks')) {
            Schema::table('products', function (Blueprint $table) {
                $table->json('size_stocks')->nullable()->after('sizes');
            });
        }

        if (! Schema::hasColumn('products', 'sizes')) {
            return;
        }

        $products = DB::table('products')->orderBy('id')->get();

        foreach ($products as $product) {
            $sizes = json_decode($product->sizes ?? '[]', true);
            if (! is_array($sizes)) {
                $sizes = [];
            }
            $sizes = array_values(array_filter($sizes, fn ($s) => is_string($s) && $s !== ''));

            $total = (int) ($product->stock ?? 0);
            $sizeStocks = [];

            if ($sizes !== []) {
                $count = count($sizes);
                $base = intdiv($total, $count);
                $remainder = $total % $count;

                foreach ($sizes as $index => $size) {
                    $qty = $base + ($index === $count - 1 ? $remainder : 0);
                    $sizeStocks[$size] = max(0, $qty);
                }
            }

            DB::table('products')->where('id', $product->id)->update([
                'size_stocks' => json_encode($sizeStocks === [] ? (object) [] : $sizeStocks),
                'sizes' => json_encode(array_keys($sizeStocks)),
                'stock' => array_sum($sizeStocks),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'size_stocks')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('size_stocks');
            });
        }
    }
};
