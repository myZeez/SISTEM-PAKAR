<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fix tabrakan kode G196 (laptop).
 *
 * G196 = "Bass atau treble tidak terdengar" (Audio), tetapi keliru dipakai oleh:
 *   - pertanyaan Storage "booting jauh lebih lama" (leads_to_symptom_id)
 *   - keluhan boot_lama (problems_data komponen Performance)
 * Seharusnya G202 "Laptop booting lama saat load dari disk" (Storage).
 * G202 belum punya rule, jadi sekaligus ditambah rule ke kerusakan disk.
 */
return new class extends Migration
{
    private function laptopSymptomId(string $code): ?int
    {
        return DB::table('symptoms')->where('device_type', 'laptop')->where('code', $code)->value('id');
    }

    private function laptopDiseaseId(string $code): ?int
    {
        return DB::table('diseases')->where('device_type', 'laptop')->where('code', $code)->value('id');
    }

    private function repointBootLamaSeed(string $from, string $to): void
    {
        if (!Schema::hasTable('device_components')) {
            return;
        }

        $components = DB::table('device_components')->get();
        foreach ($components as $c) {
            $raw = $c->problems_data;
            if (!$raw) {
                continue;
            }
            $data = json_decode($raw, true);
            if (is_string($data)) {
                $data = json_decode($data, true); // legacy double-encoded
            }
            if (!is_array($data) || !isset($data['boot_lama']['symptoms'])) {
                continue;
            }
            $symptoms = (array) $data['boot_lama']['symptoms'];
            if (!in_array($from, $symptoms, true)) {
                continue;
            }
            $data['boot_lama']['symptoms'] = array_values(array_map(
                fn ($code) => $code === $from ? $to : $code,
                $symptoms
            ));
            DB::table('device_components')->where('id', $c->id)->update([
                'problems_data' => json_encode($data),
                'updated_at' => now(),
            ]);
        }
    }

    public function up(): void
    {
        if (!Schema::hasTable('category_questions') || !Schema::hasTable('symptoms') || !Schema::hasTable('rules')) {
            return;
        }

        $g196 = $this->laptopSymptomId('G196');
        $g202 = $this->laptopSymptomId('G202');
        if (!$g196 || !$g202) {
            return;
        }

        // 1) Re-point the Storage "booting lama" question away from the audio symptom
        DB::table('category_questions')
            ->where('device_type', 'laptop')
            ->where('category', 'Storage')
            ->where('leads_to_symptom_id', $g196)
            ->update(['leads_to_symptom_id' => $g202, 'updated_at' => now()]);

        DB::table('category_questions')
            ->where('device_type', 'laptop')
            ->where('category', 'Storage')
            ->where('negative_symptom_id', $g196)
            ->update(['negative_symptom_id' => $g202, 'updated_at' => now()]);

        // 2) Re-point the boot_lama complaint seed in problems_data
        $this->repointBootLamaSeed('G196', 'G202');

        // 3) Give G202 sensible rules (booting lama dari disk -> drive lambat/aus)
        $targets = ['K021' => 0.85, 'K091' => 0.70, 'K030' => 0.70];
        foreach ($targets as $code => $cf) {
            $diseaseId = $this->laptopDiseaseId($code);
            if (!$diseaseId) {
                continue;
            }
            DB::table('rules')->updateOrInsert(
                ['disease_id' => $diseaseId, 'symptom_id' => $g202],
                ['cf_value' => $cf, 'priority' => 1, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('category_questions') || !Schema::hasTable('symptoms') || !Schema::hasTable('rules')) {
            return;
        }

        $g196 = $this->laptopSymptomId('G196');
        $g202 = $this->laptopSymptomId('G202');
        if (!$g196 || !$g202) {
            return;
        }

        DB::table('category_questions')
            ->where('device_type', 'laptop')
            ->where('category', 'Storage')
            ->where('leads_to_symptom_id', $g202)
            ->update(['leads_to_symptom_id' => $g196, 'updated_at' => now()]);

        $this->repointBootLamaSeed('G202', 'G196');

        foreach (['K021', 'K091', 'K030'] as $code) {
            $diseaseId = $this->laptopDiseaseId($code);
            if (!$diseaseId) {
                continue;
            }
            DB::table('rules')->where('disease_id', $diseaseId)->where('symptom_id', $g202)->delete();
        }
    }
};
