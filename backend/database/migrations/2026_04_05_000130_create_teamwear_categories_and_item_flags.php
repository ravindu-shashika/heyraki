<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teamwear_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('teamwear_categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type'); // category | subcategory
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('teamwear_items', function (Blueprint $table) {
            $table->foreignId('teamwear_category_id')
                ->nullable()
                ->after('school_id')
                ->constrained('teamwear_categories')
                ->nullOnDelete();
            $table->boolean('show_on_catalog')->default(false)->after('is_active');
            $table->boolean('show_on_teamwear')->default(true)->after('show_on_catalog');
        });
    }

    public function down(): void
    {
        Schema::table('teamwear_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('teamwear_category_id');
            $table->dropColumn(['show_on_catalog', 'show_on_teamwear']);
        });

        Schema::dropIfExists('teamwear_categories');
    }
};
