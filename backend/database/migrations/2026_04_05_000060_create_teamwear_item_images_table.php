<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teamwear_item_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teamwear_item_id')->constrained('teamwear_items')->cascadeOnDelete();
            $table->string('path');
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $items = DB::table('teamwear_items')->whereNotNull('image_path')->get(['id', 'image_path']);
        foreach ($items as $item) {
            DB::table('teamwear_item_images')->insert([
                'teamwear_item_id' => $item->id,
                'path' => $item->image_path,
                'is_primary' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teamwear_item_images');
    }
};
