<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus rule nyasar: G033 "Proses booting sangat lambat" -> K004 "GPU/VGA
 * Bermasalah (Artifak Display)" (laptop, cf 0.85).
 *
 * Booting lambat tidak ada hubungannya dengan artefak GPU. G033 sudah punya
 * target yang benar (K019 OS Corrupt, K068 Virus, K071/K021 HDD), dan K004
 * dipicu gejala Display lain. Rule ini bikin keluhan booting lambat bisa
 * memunculkan "GPU rusak" yang ngawur.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rules') || !Schema::hasTable('symptoms') || !Schema::hasTable('diseases')) {
            return;
        }

        $g033 = DB::table('symptoms')->where('device_type', 'laptop')->where('code', 'G033')->value('id');
        $k004 = DB::table('diseases')->where('device_type', 'laptop')->where('code', 'K004')->value('id');

        if ($g033 && $k004) {
            DB::table('rules')->where('symptom_id', $g033)->where('disease_id', $k004)->delete();
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('rules') || !Schema::hasTable('symptoms') || !Schema::hasTable('diseases')) {
            return;
        }

        $g033 = DB::table('symptoms')->where('device_type', 'laptop')->where('code', 'G033')->value('id');
        $k004 = DB::table('diseases')->where('device_type', 'laptop')->where('code', 'K004')->value('id');

        if ($g033 && $k004) {
            DB::table('rules')->updateOrInsert(
                ['symptom_id' => $g033, 'disease_id' => $k004],
                ['cf_value' => 0.85, 'priority' => 2, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
};
