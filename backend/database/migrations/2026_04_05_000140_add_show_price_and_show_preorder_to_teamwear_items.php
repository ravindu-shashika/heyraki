<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teamwear_items', function (Blueprint $table) {
            $table->boolean('show_price')->default(true)->after('show_on_teamwear');
            $table->boolean('show_preorder')->default(true)->after('show_price');
        });
    }

    public function down(): void
    {
        Schema::table('teamwear_items', function (Blueprint $table) {
            $table->dropColumn(['show_price', 'show_preorder']);
        });
    }
};
