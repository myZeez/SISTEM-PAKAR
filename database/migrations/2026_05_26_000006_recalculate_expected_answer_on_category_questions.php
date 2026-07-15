<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_questions') || !Schema::hasColumn('category_questions', 'expected_answer')) {
            return;
        }

        DB::table('category_questions')->update(['expected_answer' => null]);

        DB::table('category_questions')
            ->orderBy('id')
            ->select(['id', 'expected_keyword'])
            ->chunkById(200, function ($questions) {
                foreach ($questions as $question) {
                    $answer = $this->inferExpectedAnswer((string) $question->expected_keyword);

                    if ($answer) {
                        DB::table('category_questions')
                            ->where('id', $question->id)
                            ->update(['expected_answer' => $answer]);
                    }
                }
            }, 'id');
    }

    public function down(): void
    {
        if (!Schema::hasTable('category_questions') || !Schema::hasColumn('category_questions', 'expected_answer')) {
            return;
        }

        DB::table('category_questions')->update(['expected_answer' => null]);
    }

    private function inferExpectedAnswer(string $expectedKeyword): ?string
    {
        $phrases = collect(explode(',', Str::lower($expectedKeyword)))
            ->map(fn ($phrase) => trim($phrase))
            ->filter()
            ->values();

        $negativeExact = ['tidak', 'tdk', 'belum', 'no'];
        $negativePrefixes = [
            'belum ',
            'tidak pernah',
            'tidak tahu',
            'tidak yakin',
            'tidak cukup',
            'tidak aktif',
            'tidak bisa',
            'tidak ada',
            'ga pernah',
            'gak pernah',
            'ngga pernah',
            'nggak pernah',
            'ga tau',
            'gak tau',
            'nggak tau',
            'belum coba',
            'belum cek',
            'belum pasang',
            'belum ganti',
            'belum clear',
            'belum nyalakan',
            'belum pakai',
        ];

        if ($phrases->contains(fn ($phrase) => in_array($phrase, $negativeExact, true)
            || collect($negativePrefixes)->contains(fn ($prefix) => str_starts_with($phrase, $prefix)))) {
            return 'tidak';
        }

        $positiveExact = ['ya', 'iya', 'yes', 'ada', 'benar'];

        if ($phrases->contains(fn ($phrase) => in_array($phrase, $positiveExact, true))) {
            return 'ya';
        }

        return null;
    }
};
