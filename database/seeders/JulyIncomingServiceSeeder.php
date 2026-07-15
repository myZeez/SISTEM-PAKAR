<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;

/**
 * Menambahkan unit servis yang "masuk" pada 1-15 Juli 2026.
 *
 * Berbeda dengan TransactionDataSeeder (yang mengosongkan & mengisi ulang
 * seluruh data), seeder ini hanya MENAMBAH data pada rentang tanggal
 * tersebut tanpa menyentuh data lain. Aman dijalankan ulang: data Juli
 * 1-15 yang lama akan dibersihkan dulu, lalu diisi 93 unit baru.
 *
 * Komposisi: 28 garansi (AUTHORIZED) + 65 reguler (REGULER) = 93 unit.
 * Karena ini unit yang baru masuk, statusnya didominasi tahap berjalan
 * (Pending, Diagnosis, In Progress, dll) dengan sebagian kecil sudah selesai.
 */
class JulyIncomingServiceSeeder extends TransactionDataSeeder
{
    private int $authorizedCount = 28;
    private int $regulerCount    = 65;

    public function run(): void
    {
        $start = Carbon::create(2026, 7, 1, 0, 0, 0);
        $end   = Carbon::create(2026, 7, 15, 23, 59, 59);

        $this->command->info('Membersihkan data servis 1-15 Juli 2026 (jika ada)...');
        $old = Service::whereBetween('created_at', [$start, $end])->get();
        foreach ($old as $svc) {
            $svc->serviceLogs()->delete();
            $svc->serviceSpareparts()->delete();
            $svc->delete();
        }

        // Master data (idempotent — tidak menduplikasi).
        $spareparts  = $this->seedSpareparts();
        $customers   = $this->seedCustomers();
        $technicians = User::where('role', 'teknisi')->where('is_active', true)->get();
        $brands      = Brand::where('is_active', true)->get();
        $catalog     = $this->buildServiceCatalog();

        if ($technicians->isEmpty()) {
            $this->command->warn('Tidak ada teknisi aktif. Jalankan AdminUserSeeder dulu.');
            return;
        }

        // Susun rencana tipe lalu acak urutannya.
        $typePlan = array_merge(
            array_fill(0, $this->authorizedCount, 'AUTHORIZED'),
            array_fill(0, $this->regulerCount, 'REGULER'),
        );
        shuffle($typePlan);

        $total = count($typePlan);
        $this->command->info("Menambahkan {$total} unit masuk (1-15 Juli 2026)...");

        // Distribusi status untuk unit yang baru masuk (mayoritas berjalan).
        $statusWeights = [
            'Pending'          => 24,
            'Diagnosis'        => 16,
            'Waiting Approval' => 12,
            'In Progress'      => 24,
            'Waiting Part'     => 8,
            'Done'             => 11,
            'Taken'            => 5,
        ];

        foreach ($typePlan as $type) {
            $createdAt = Carbon::create(2026, 7, rand(1, 15))
                ->setTime(rand(8, 19), [0, 15, 30, 45][array_rand([0, 15, 30, 45])]);

            $status = $this->weighted($statusWeights);

            $this->makeService(
                $createdAt,
                $customers->random(),
                $technicians,
                $brands,
                $catalog,
                $spareparts,
                $status,
                $type,
            );
        }

        $authorized = Service::whereBetween('created_at', [$start, $end])->where('service_type', 'AUTHORIZED')->count();
        $reguler    = Service::whereBetween('created_at', [$start, $end])->where('service_type', 'REGULER')->count();
        $this->command->info("Selesai. Garansi: {$authorized}, Reguler: {$reguler}, Total: " . ($authorized + $reguler));
    }
}
