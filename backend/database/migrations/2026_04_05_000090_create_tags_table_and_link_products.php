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
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            ['name' => 'STREET', 'slug' => 'street', 'sort_order' => 1],
            ['name' => 'ACTIVE', 'slug' => 'active', 'sort_order' => 2],
            ['name' => 'LIMITED', 'slug' => 'limited', 'sort_order' => 3],
        ];

        foreach ($defaults as $row) {
            DB::table('tags')->insert([
                ...$row,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('tag_id')
                ->nullable()
                ->after('fit')
                ->constrained('tags')
                ->nullOnDelete();
        });

        if (Schema::hasColumn('products', 'tag')) {
            $tagIds = DB::table('tags')->pluck('id', 'name');

            $legacyTags = DB::table('products')
                ->whereNotNull('tag')
                ->where('tag', '!=', '')
                ->distinct()
                ->pluck('tag');

            foreach ($legacyTags as $name) {
                $name = strtoupper(trim((string) $name));
                if ($name === '' || isset($tagIds[$name])) {
                    continue;
                }

                $id = DB::table('tags')->insertGetId([
                    'name' => $name,
                    'slug' => Str::slug($name) ?: 'tag-'.Str::lower(Str::random(6)),
                    'sort_order' => 100,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $tagIds[$name] = $id;
            }

            foreach ($tagIds as $name => $id) {
                DB::table('products')
                    ->whereRaw('UPPER(tag) = ?', [$name])
                    ->update(['tag_id' => $id]);
            }

            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('tag');
            });
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'tag')) {
                $table->string('tag')->default('STREET')->after('fit');
            }
        });

        if (Schema::hasColumn('products', 'tag_id')) {
            $rows = DB::table('products')
                ->leftJoin('tags', 'tags.id', '=', 'products.tag_id')
                ->select('products.id', 'tags.name')
                ->get();

            foreach ($rows as $row) {
                DB::table('products')
                    ->where('id', $row->id)
                    ->update(['tag' => $row->name ?: 'STREET']);
            }

            Schema::table('products', function (Blueprint $table) {
                $table->dropConstrainedForeignId('tag_id');
            });
        }

        Schema::dropIfExists('tags');
    }
};
