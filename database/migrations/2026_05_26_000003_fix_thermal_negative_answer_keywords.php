<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_questions')) {
            return;
        }

        DB::table('category_questions')
            ->where('device_type', 'laptop')
            ->where('category', 'Thermal')
            ->where('question', 'like', '%dibersihkan bagian dalamnya%')
            ->update([
                'expected_keyword' => 'belum,belum pernah,tidak,tidak pernah,lama sekali,ga pernah,gak pernah,nggak pernah',
            ]);

        DB::table('category_questions')
            ->where('device_type', 'laptop')
            ->where('category', 'Thermal')
            ->where('question', 'like', '%thermal paste pada prosesor/GPU sudah pernah diganti%')
            ->update([
                'expected_keyword' => 'belum,belum pernah,tidak,tidak pernah,ga tau,tidak tahu,ga pernah,gak pernah,nggak pernah',
            ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('category_questions')) {
            return;
        }

        DB::table('category_questions')
            ->where('device_type', 'laptop')
            ->where('category', 'Thermal')
            ->where('question', 'like', '%dibersihkan bagian dalamnya%')
            ->update([
                'expected_keyword' => 'belum,belum pernah,tidak pernah,lama sekali,ga pernah',
            ]);

        DB::table('category_questions')
            ->where('device_type', 'laptop')
            ->where('category', 'Thermal')
            ->where('question', 'like', '%thermal paste pada prosesor/GPU sudah pernah diganti%')
            ->update([
                'expected_keyword' => 'belum,belum pernah,tidak pernah,ga tau,ga pernah',
            ]);
    }
};
