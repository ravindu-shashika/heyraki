<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teamwear_preorders', function (Blueprint $table) {
            $table->json('custom_collect_fields')->nullable()->after('collect_fields');
        });
    }

    public function down(): void
    {
        Schema::table('teamwear_preorders', function (Blueprint $table) {
            $table->dropColumn('custom_collect_fields');
        });
    }
};
