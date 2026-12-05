<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teamwear_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('summary')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('fabric_details')->nullable();
            $table->string('gsm')->nullable();
            $table->string('fit')->nullable();
            $table->decimal('base_price', 12, 2)->nullable();
            $table->unsignedInteger('min_quantity')->default(10);
            $table->json('available_sizes')->nullable();
            $table->json('color_options')->nullable();
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teamwear_items');
    }
};
