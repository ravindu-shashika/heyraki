<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teamwear_items', function (Blueprint $table) {
            $table->json('size_chart')->nullable()->after('color_options');
        });

        Schema::create('teamwear_preorders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teamwear_item_id')->constrained('teamwear_items')->cascadeOnDelete();
            $table->string('organizer_name');
            $table->string('organizer_phone', 20);
            $table->string('event_name')->nullable();
            $table->text('notes')->nullable();
            $table->string('color')->nullable();
            $table->unsignedInteger('quantity');
            $table->json('collect_fields');
            $table->string('share_token', 64)->unique();
            $table->string('status', 20)->default('open');
            $table->timestamps();
        });

        Schema::create('teamwear_preorder_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teamwear_preorder_id')->constrained('teamwear_preorders')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 20);
            $table->json('answers')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teamwear_preorder_members');
        Schema::dropIfExists('teamwear_preorders');

        Schema::table('teamwear_items', function (Blueprint $table) {
            $table->dropColumn('size_chart');
        });
    }
};
