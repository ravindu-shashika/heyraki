<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->where('type', 'division')
            ->update([
                'type' => 'category',
                'parent_id' => null,
            ]);

        DB::table('categories')
            ->where('type', 'gender')
            ->delete();
    }

    public function down(): void
    {
        // Irreversible: gender rows and parent links are not restored.
    }
};
