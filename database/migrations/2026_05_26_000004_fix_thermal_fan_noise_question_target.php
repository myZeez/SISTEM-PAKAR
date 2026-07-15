<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_questions') || !Schema::hasTable('symptoms')) {
            return;
        }

        $fanNoiseSymptomId = DB::table('symptoms')
            ->where('device_type', 'laptop')
            ->where('code', 'G048')
            ->value('id');

        if (!$fanNoiseSymptomId) {
            return;
        }

        DB::table('category_questions')
            ->where('device_type', 'laptop')
            ->where('category', 'Thermal')
            ->where('question', 'like', '%bunyi kasar%')
            ->update([
                'leads_to_symptom_id' => $fanNoiseSymptomId,
                'negative_symptom_id' => $fanNoiseSymptomId,
            ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('category_questions') || !Schema::hasTable('symptoms')) {
            return;
        }

        $hotSpotSymptomId = DB::table('symptoms')
            ->where('device_type', 'laptop')
            ->where('code', 'G182')
            ->value('id');

        if (!$hotSpotSymptomId) {
            return;
        }

        DB::table('category_questions')
            ->where('device_type', 'laptop')
            ->where('category', 'Thermal')
            ->where('question', 'like', '%bunyi kasar%')
            ->update([
                'leads_to_symptom_id' => $hotSpotSymptomId,
                'negative_symptom_id' => $hotSpotSymptomId,
            ]);
    }
};
