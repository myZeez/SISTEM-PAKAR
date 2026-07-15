<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceLog;
use App\Models\ServiceSparepart;
use App\Models\Sparepart;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mengisi data transaksi (servis) dummy yang realistis agar aplikasi
 * terlihat aktif/terpakai untuk keperluan demo.
 *
 * Yang dibuat:
 *  - Katalog sparepart diperbanyak
 *  - Customer diperbanyak
 *  - ~120 servis tersebar dalam 6 bulan terakhir dengan status, biaya,
 *    teknisi, brand, log status, dan pemakaian sparepart yang masuk akal.
 *
 * Catatan: seeder ini mengosongkan tabel services / service_logs /
 * service_spareparts setiap kali dijalankan, lalu mengisi ulang.
 * Teknisi & brand TIDAK disentuh.
 */
class TransactionDataSeeder extends Seeder
{
    /** Jumlah servis yang dibuat. */
    private int $targetServices = 120;

    /** Rentang waktu data (bulan ke belakang). */
    private int $monthsBack = 6;

    public function run(): void
    {
        $this->command->info('Membersihkan data servis lama...');
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        ServiceSparepart::truncate();
        ServiceLog::truncate();
        Service::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $spareparts  = $this->seedSpareparts();
        $customers   = $this->seedCustomers();
        $technicians = User::where('role', 'teknisi')->where('is_active', true)->get();
        $brands      = Brand::where('is_active', true)->get();
        $catalog     = $this->buildServiceCatalog();

        if ($technicians->isEmpty()) {
            $this->command->warn('Tidak ada teknisi aktif. Jalankan AdminUserSeeder dulu.');
            return;
        }

        $this->command->info("Membuat {$this->targetServices} data servis...");

        // Sebagian dijamin "aktif" (sedang dikerjakan) & bertanggal baru,
        // supaya papan kerja / dashboard tidak kosong dari pekerjaan berjalan.
        $activeStatuses = [
            'Pending', 'Diagnosis', 'Waiting Approval', 'In Progress',
            'In Progress', 'In Progress', 'Waiting Part', 'Diagnosis',
            'Waiting Approval', 'In Progress', 'Pending', 'In Progress',
        ];
        $activeCount = count($activeStatuses);
        $randomCount = $this->targetServices - $activeCount;

        $created = 0;
        for ($i = 0; $i < $randomCount; $i++) {
            $createdAt = $this->randomDateWithinRange();
            $this->makeService(
                $createdAt,
                $customers->random(),
                $technicians,
                $brands,
                $catalog,
                $spareparts,
            );
            $created++;
        }

        foreach ($activeStatuses as $forced) {
            $createdAt = Carbon::now()->subDays(rand(0, 3))->setTime(rand(8, 18), [0, 15, 30, 45][array_rand([0, 15, 30, 45])]);
            $this->makeService(
                $createdAt,
                $customers->random(),
                $technicians,
                $brands,
                $catalog,
                $spareparts,
                $forced,
            );
            $created++;
        }

        $this->command->info("Selesai. {$created} servis, {$customers->count()} customer, {$spareparts->count()} sparepart.");
    }

    /* ---------------------------------------------------------------------
     |  Master data pendukung
     * ------------------------------------------------------------------- */

    protected function seedSpareparts()
    {
        $items = [
            ['name' => 'LCD Laptop 14"',          'category' => 'Layar',     'stock' => 6,  'price' => 700000, 'supplier' => 'Maju Jaya Komputer'],
            ['name' => 'LCD Laptop 15.6"',        'category' => 'Layar',     'stock' => 5,  'price' => 850000, 'supplier' => 'Maju Jaya Komputer'],
            ['name' => 'RAM DDR4 8GB',            'category' => 'Memory',    'stock' => 12, 'price' => 350000, 'supplier' => 'Sinar Computer'],
            ['name' => 'RAM DDR4 16GB',           'category' => 'Memory',    'stock' => 8,  'price' => 620000, 'supplier' => 'Sinar Computer'],
            ['name' => 'SSD 256GB SATA',          'category' => 'Storage',   'stock' => 15, 'price' => 380000, 'supplier' => 'Sinar Computer'],
            ['name' => 'SSD 512GB NVMe',          'category' => 'Storage',   'stock' => 10, 'price' => 650000, 'supplier' => 'Sinar Computer'],
            ['name' => 'HDD 1TB',                 'category' => 'Storage',   'stock' => 7,  'price' => 550000, 'supplier' => 'Sumber Rejeki'],
            ['name' => 'Keyboard Laptop Internal','category' => 'Input',     'stock' => 9,  'price' => 250000, 'supplier' => 'Maju Jaya Komputer'],
            ['name' => 'Baterai Laptop',          'category' => 'Daya',      'stock' => 6,  'price' => 450000, 'supplier' => 'Power Cell'],
            ['name' => 'Adaptor / Charger 65W',   'category' => 'Daya',      'stock' => 14, 'price' => 180000, 'supplier' => 'Power Cell'],
            ['name' => 'Kipas / Fan Laptop',      'category' => 'Pendingin', 'stock' => 8,  'price' => 160000, 'supplier' => 'Sumber Rejeki'],
            ['name' => 'Thermal Paste',           'category' => 'Pendingin', 'stock' => 30, 'price' => 45000,  'supplier' => 'Sinar Computer'],
            ['name' => 'Engsel Laptop (Hinge)',   'category' => 'Casing',    'stock' => 5,  'price' => 120000, 'supplier' => 'Maju Jaya Komputer'],
            ['name' => 'Catridge Printer Hitam',  'category' => 'Printer',   'stock' => 11, 'price' => 145000, 'supplier' => 'Tinta Abadi'],
            ['name' => 'Tinta Printer Set Warna', 'category' => 'Printer',   'stock' => 13, 'price' => 110000, 'supplier' => 'Tinta Abadi'],
        ];

        foreach ($items as $idx => $item) {
            Sparepart::updateOrCreate(
                ['name' => $item['name']],
                [
                    'code'     => 'SP-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT),
                    'category' => $item['category'],
                    'stock'    => $item['stock'],
                    'price'    => $item['price'],
                    'supplier' => $item['supplier'],
                ]
            );
        }

        return Sparepart::all();
    }

    protected function seedCustomers()
    {
        $names = [
            'Andi Saputra', 'Siti Nurhaliza', 'Budi Santoso', 'Dewi Lestari', 'Rizky Pratama',
            'Putri Wulandari', 'Ahmad Fauzi', 'Maya Sari', 'Hendra Wijaya', 'Indah Permata',
            'Bayu Nugroho', 'Fitri Handayani', 'Joko Susilo', 'Ratna Komala', 'Eko Prasetyo',
            'Nur Aisyah', 'Dimas Aditya', 'Lia Marlina', 'Fajar Ramadhan', 'Yuni Astuti',
            'Teguh Iskandar', 'Sri Wahyuni', 'Galih Permadi', 'Mega Puspita', 'Rendi Kurniawan',
            'Vina Oktaviani', 'Arif Hidayat', 'Citra Anggraini', 'Surya Darma', 'Lukman Hakim',
        ];

        $streets = [
            'Jl. Perintis Kemerdekaan', 'Jl. Urip Sumoharjo', 'Jl. A.P. Pettarani', 'Jl. Sultan Alauddin',
            'Jl. Boulevard', 'Jl. Hertasning', 'Jl. Veteran', 'Jl. Pengayoman', 'Jl. Toddopuli',
            'Jl. Rappocini', 'Jl. Antang Raya', 'Jl. Daya', 'Jl. Tamalanrea', 'Jl. Cendrawasih',
        ];

        foreach ($names as $idx => $name) {
            // Nomor deterministik agar seeder idempotent (tidak duplikat saat diulang).
            $phone = '0852' . str_pad((string) (10000000 + $idx), 8, '0', STR_PAD_LEFT);
            Customer::firstOrCreate(
                ['phone' => $phone],
                [
                    'name'    => $name,
                    'address' => $streets[$idx % count($streets)] . ' No. ' . (($idx * 7) % 200 + 1) . ', Makassar',
                ]
            );
        }

        // Gabungkan dengan customer yang sudah ada sebelumnya.
        return Customer::all();
    }

    /* ---------------------------------------------------------------------
     |  Katalog layanan (diambil dari ServiceCategory agar selalu sinkron)
     * ------------------------------------------------------------------- */

    protected function buildServiceCatalog(): array
    {
        $catalog = [];
        foreach (ServiceCategory::all() as $cat) {
            $data = is_string($cat->services_data)
                ? json_decode($cat->services_data, true)
                : $cat->services_data;

            if (!is_array($data)) {
                continue;
            }

            foreach ($data as $item) {
                if (empty($item['label']) || empty($item['price'])) {
                    continue;
                }
                // Hanya pakai item dengan harga tunggal yang bisa diparse (hindari range "50.000 - 100.000").
                $priceNum = $this->parsePrice($item['price']);
                if ($priceNum <= 0) {
                    continue;
                }
                $catalog[$cat->slug][] = [
                    'string' => $item['label'] . ' (' . $item['price'] . ')',
                    'label'  => $item['label'],
                    'price'  => $priceNum,
                ];
            }
        }

        return $catalog;
    }

    /* ---------------------------------------------------------------------
     |  Pembuatan satu servis lengkap dengan log & sparepart
     * ------------------------------------------------------------------- */

    protected function makeService(Carbon $createdAt, Customer $customer, $technicians, $brands, array $catalog, $spareparts, ?string $forcedStatus = null, ?string $forcedType = null): void
    {
        $isAuthorized = $forcedType !== null
            ? ($forcedType === 'AUTHORIZED')
            : (rand(1, 100) <= 18); // ~18% garansi resmi
        $serviceType  = $isAuthorized ? 'AUTHORIZED' : 'REGULER';

        [$deviceName, $deviceKind] = $this->randomDevice($brands);
        $brand = $isAuthorized ? $brands->random() : (rand(1, 100) <= 55 ? $brands->random() : null);

        // Pilih 1-3 item layanan dari kategori yang sesuai jenis perangkat.
        $items = $this->pickServiceItems($catalog, $deviceKind);

        $serviceCost = $this->calculateServiceCost($items);

        // Sparepart yang dipakai (untuk pekerjaan hardware/upgrade).
        $usedParts = $this->pickSpareparts($items, $deviceKind, $spareparts);
        $partsTotal = $usedParts->sum(fn ($p) => $p['qty'] * $p['price']);

        $complaint = $this->buildComplaint($items, $deviceKind);

        // Tentukan status berdasarkan umur servis: yang lama cenderung sudah selesai.
        $status = $forcedStatus ?? $this->pickStatus($createdAt);

        $needsTechnician = !in_array($status, ['Pending']);
        $technician = $needsTechnician ? $technicians->random() : null;

        $estimatedCost = $serviceCost;
        $totalCost     = in_array($status, ['Pending', 'Diagnosis', 'Cancelled'])
            ? ($status === 'Cancelled' ? 0 : 0)
            : $serviceCost + $partsTotal;

        // ADP / klaim garansi
        $hasAdp = false;
        $adpOriginal = 0;
        if ($isAuthorized && rand(1, 100) <= 60) {
            $hasAdp = true;
            $adpOriginal = $serviceCost + $partsTotal > 0 ? $serviceCost + $partsTotal : rand(3, 15) * 100000;
            $estimatedCost = 0; // ditanggung garansi
            $totalCost = 0;
        }

        $service = Service::create([
            'ticket_number'     => 'SRV-' . $createdAt->format('Ymd') . '-' . strtoupper(Str::random(4)),
            'customer_id'       => $customer->id,
            'user_id'           => $technician?->id,
            'service_type'      => $serviceType,
            'brand_id'          => $brand?->id,
            'has_adp'           => $hasAdp,
            'adp_original_cost' => $adpOriginal,
            'rma_number'        => $isAuthorized ? 'RMA' . $createdAt->format('y') . rand(100000, 999999) : null,
            'device_name'       => $deviceName,
            'serial_number'     => strtoupper(Str::random(2)) . rand(100000000, 999999999),
            'complaint'         => $complaint,
            'status'            => $status,
            'diagnosis_result'  => $this->buildDiagnosis($status, $deviceKind),
            'service_items'     => array_column($items, 'string'),
            'estimated_cost'    => $estimatedCost,
            'total_cost'        => $totalCost,
            'service_cost'      => in_array($status, ['Pending', 'Diagnosis']) ? 0 : $serviceCost,
            'recommendation'    => $this->buildRecommendation($status),
        ]);

        $this->buildLogs($service, $status, $createdAt, $technician, $customer);
        $this->attachTimestamps($service, $status, $createdAt);

        // Catat sparepart yang dipakai bila sudah masuk tahap pengerjaan.
        if ($usedParts->isNotEmpty() && in_array($status, ['In Progress', 'Waiting Part', 'Done', 'Taken'])) {
            foreach ($usedParts as $part) {
                ServiceSparepart::create([
                    'service_id'   => $service->id,
                    'sparepart_id' => $part['id'],
                    'qty'          => $part['qty'],
                    'price'        => $part['price'],
                ]);
            }
        }
    }

    /* ---------------------------------------------------------------------
     |  Helper
     * ------------------------------------------------------------------- */

    private function randomDateWithinRange(): Carbon
    {
        $start = Carbon::now()->subMonths($this->monthsBack)->startOfDay();
        $end   = Carbon::now();
        $ts = rand($start->timestamp, $end->timestamp);

        return Carbon::createFromTimestamp($ts)
            ->setTime(rand(8, 19), [0, 15, 30, 45][array_rand([0, 15, 30, 45])]);
    }

    private function randomDevice($brands): array
    {
        $kind = ['laptop', 'laptop', 'laptop', 'pc', 'aio', 'printer'][array_rand([0, 1, 2, 3, 4, 5])];

        $laptopModels = ['VivoBook A416', 'IdeaPad Slim 3', 'Pavilion 14', 'Inspiron 3501', 'Aspire 5', 'TUF Gaming F15', 'ThinkPad E14', 'Modern 14'];
        $pcModels     = ['PC Rakitan Core i5', 'PC Rakitan Ryzen 5', 'PC Office Core i3', 'PC Gaming Ryzen 7'];
        $aioModels    = ['AIO V222', 'AIO 24-cb', 'AIO AeroCenter', 'AIO Aspire C24'];
        $printerModels = ['Epson L3110', 'Canon Pixma G2010', 'HP DeskJet 2336', 'Epson L120', 'Brother DCP-T420W'];

        switch ($kind) {
            case 'pc':
                return [$pcModels[array_rand($pcModels)], 'pc'];
            case 'aio':
                return [$brands->random()->name . ' ' . $aioModels[array_rand($aioModels)], 'aio'];
            case 'printer':
                return [$printerModels[array_rand($printerModels)], 'printer'];
            default:
                return [$brands->random()->name . ' ' . $laptopModels[array_rand($laptopModels)], 'laptop'];
        }
    }

    private function pickServiceItems(array $catalog, string $deviceKind): array
    {
        // Tentukan kategori yang relevan dengan jenis perangkat.
        if ($deviceKind === 'printer') {
            $slugs = ['printer', 'lainnya'];
        } elseif ($deviceKind === 'pc' || $deviceKind === 'aio') {
            $slugs = ['hardware', 'software', 'upgrade', 'lainnya'];
        } else {
            $slugs = ['hardware', 'software', 'upgrade', 'lainnya'];
        }

        $pool = [];
        foreach ($slugs as $slug) {
            if (!empty($catalog[$slug])) {
                $pool = array_merge($pool, $catalog[$slug]);
            }
        }

        if (empty($pool)) {
            return [];
        }

        $count = [1, 1, 2, 2, 3][array_rand([0, 1, 2, 3, 4])];
        $count = min($count, count($pool));

        $keys = (array) array_rand($pool, $count);
        $items = [];
        foreach ($keys as $k) {
            $items[] = $pool[$k];
        }

        return $items;
    }

    /**
     * Replikasi logika biaya dari ServiceForm: biaya hardware diambil 1x
     * (yang terbesar / flat rate), biaya software/maintenance diakumulasi.
     */
    private function calculateServiceCost(array $items): float
    {
        $total = 0;
        $maxHardware = 0;
        $hwKeywords = ['upgrade', 'pasang', 'ganti', 'rakit', 'tambah'];
        $excludeKw  = ['pasta', 'cleaning', 'bersih', 'instal', 'windows', 'software', 'aplikasi', 'flash', 'os'];

        foreach ($items as $item) {
            $label = strtolower($item['label']);
            $price = $item['price'];

            $isHardware = false;
            foreach ($hwKeywords as $kw) {
                if (str_contains($label, $kw)) {
                    $isHardware = true;
                    break;
                }
            }
            foreach ($excludeKw as $ex) {
                if (str_contains($label, $ex)) {
                    $isHardware = false;
                    break;
                }
            }

            if ($isHardware) {
                $maxHardware = max($maxHardware, $price);
            } else {
                $total += $price;
            }
        }

        return $total + $maxHardware;
    }

    private function pickSpareparts(array $items, string $deviceKind, $spareparts)
    {
        $used = collect();

        // Cari indikasi pekerjaan yang butuh part.
        $labels = strtolower(implode(' ', array_column($items, 'label')));

        $map = [
            'ram'        => ['RAM DDR4 8GB', 'RAM DDR4 16GB'],
            'ssd'        => ['SSD 256GB SATA', 'SSD 512GB NVMe'],
            'hdd'        => ['HDD 1TB', 'SSD 256GB SATA'],
            'fleksibel lcd' => ['LCD Laptop 14"', 'LCD Laptop 15.6"'],
            'engsel'     => ['Engsel Laptop (Hinge)'],
            'thermal'    => ['Thermal Paste'],
            'pasta'      => ['Thermal Paste'],
            'keyboard'   => ['Keyboard Laptop Internal'],
            'tinta'      => ['Tinta Printer Set Warna'],
            'catridge'   => ['Catridge Printer Hitam'],
        ];

        foreach ($map as $needle => $partNames) {
            if (str_contains($labels, $needle)) {
                $name = $partNames[array_rand($partNames)];
                $part = $spareparts->firstWhere('name', $name);
                if ($part && !$used->contains('id', $part->id)) {
                    $used->push([
                        'id'    => $part->id,
                        'qty'   => 1,
                        'price' => (float) $part->price,
                    ]);
                }
            }
        }

        return $used;
    }

    private function buildComplaint(array $items, string $deviceKind): string
    {
        $keluhan = [
            'laptop'  => ['Laptop lemot dan sering nge-hang', 'Sering mati sendiri saat dipakai', 'Layar berbayang / bergaris', 'Tidak bisa booting masuk Windows', 'Baterai cepat habis / tidak mengisi', 'Keyboard ada tombol yang tidak berfungsi', 'Laptop cepat panas dan kipas berisik'],
            'pc'      => ['PC tidak mau menyala', 'Sering blue screen', 'Lemot saat buka aplikasi berat', 'Minta upgrade biar lebih kencang'],
            'aio'     => ['Layar AIO tidak menyala', 'Sering restart sendiri', 'Lemot dan ingin tambah RAM'],
            'printer' => ['Hasil cetak bergaris / pudar', 'Tinta tidak keluar', 'Kertas sering nyangkut', 'Printer minta isi ulang tinta'],
        ];

        $base = $keluhan[$deviceKind][array_rand($keluhan[$deviceKind])];

        if (!empty($items)) {
            $lines = array_map(fn ($it) => '- ' . $it['string'], $items);
            return "Layanan Dipilih:\n" . implode("\n", $lines) . "\n\nKeluhan Tambahan: " . $base;
        }

        return $base;
    }

    private function buildDiagnosis(string $status, string $deviceKind): ?string
    {
        if (in_array($status, ['Pending', 'Diagnosis'])) {
            return null;
        }

        $diag = [
            'laptop'  => 'Hasil pengecekan: thermal paste kering & banyak debu di heatsink, perlu cleaning. Storage masih sehat.',
            'pc'      => 'Hasil pengecekan: RAM perlu ditambah, sistem operasi perlu install ulang.',
            'aio'     => 'Hasil pengecekan: performa lambat karena storage HDD, disarankan upgrade SSD.',
            'printer' => 'Hasil pengecekan: head printer tersumbat, perlu cleaning & isi ulang tinta.',
        ];

        return $diag[$deviceKind] ?? 'Pengecekan selesai, kerusakan teridentifikasi.';
    }

    private function buildRecommendation(string $status): ?string
    {
        if (!in_array($status, ['Done', 'Taken'])) {
            return null;
        }

        $rec = [
            'Disarankan cleaning rutin tiap 6 bulan sekali.',
            'Hindari menutup ventilasi saat dipakai di kasur/sofa.',
            'Backup data secara berkala untuk antisipasi.',
            'Gunakan charger original agar baterai awet.',
            'Matikan perangkat dengan benar, hindari force shutdown.',
        ];

        return $rec[array_rand($rec)];
    }

    /**
     * Distribusi status berdasarkan umur servis.
     */
    private function pickStatus(Carbon $createdAt): string
    {
        $ageDays = $createdAt->diffInDays(Carbon::now());

        if ($ageDays > 14) {
            // Sudah lama → hampir pasti selesai.
            return $this->weighted([
                'Taken'     => 70,
                'Done'      => 18,
                'Cancelled' => 12,
            ]);
        }

        if ($ageDays > 4) {
            return $this->weighted([
                'Taken'        => 30,
                'Done'         => 28,
                'In Progress'  => 22,
                'Waiting Part' => 8,
                'Cancelled'    => 6,
                'Pending'      => 6,
            ]);
        }

        // Masih baru → sebagian besar dalam proses.
        return $this->weighted([
            'Pending'          => 28,
            'Diagnosis'        => 20,
            'Waiting Approval' => 12,
            'In Progress'      => 22,
            'Waiting Part'     => 8,
            'Done'             => 10,
        ]);
    }

    protected function weighted(array $weights): string
    {
        $total = array_sum($weights);
        $roll = rand(1, $total);
        $acc = 0;
        foreach ($weights as $key => $w) {
            $acc += $w;
            if ($roll <= $acc) {
                return $key;
            }
        }

        return array_key_first($weights);
    }

    /**
     * Membangun riwayat log status sesuai progres servis.
     */
    private function buildLogs(Service $service, string $status, Carbon $createdAt, ?User $technician, Customer $customer): void
    {
        // Urutan lifecycle penuh.
        $flow = ['Pending', 'Diagnosis', 'Waiting Approval', 'In Progress', 'Waiting Part', 'Done', 'Taken'];

        if ($status === 'Cancelled') {
            $this->log($service, 'Pending', 'Servis baru diterima / dibuat', $createdAt, $technician?->id);
            $this->log($service, 'Cancelled', 'Servis dibatalkan oleh pelanggan.', (clone $createdAt)->addDays(rand(1, 3)), $technician?->id);
            return;
        }

        $stopIndex = array_search($status, $flow);
        if ($stopIndex === false) {
            $stopIndex = 0;
        }

        $desc = [
            'Pending'          => 'Servis baru diterima / dibuat',
            'Diagnosis'        => 'Teknisi melakukan pengecekan & diagnosa awal',
            'Waiting Approval' => 'Menunggu persetujuan biaya dari pelanggan',
            'In Progress'      => 'Pengerjaan servis dimulai',
            'Waiting Part'     => 'Menunggu kedatangan sparepart',
            'Done'             => 'Servis selesai dikerjakan, siap diambil',
            'Taken'            => 'Perangkat sudah diambil pelanggan',
        ];

        $cursor = clone $createdAt;
        for ($i = 0; $i <= $stopIndex; $i++) {
            $stage = $flow[$i];

            // Lewati Waiting Part bila bukan jalur akhirnya (agar tidak selalu muncul).
            if ($stage === 'Waiting Part' && $status !== 'Waiting Part' && rand(1, 100) <= 70) {
                continue;
            }

            if ($i > 0) {
                $cursor = (clone $cursor)->addHours(rand(2, 36));
            }

            $userId = $stage === 'Pending' ? ($technician?->id) : $technician?->id;
            $this->log($service, $stage, $desc[$stage], $cursor, $userId);
        }
    }

    private function log(Service $service, string $status, string $description, Carbon $at, ?int $userId): void
    {
        ServiceLog::create([
            'service_id'  => $service->id,
            'user_id'     => $userId,
            'status'      => $status,
            'description' => $description,
            'created_at'  => $at,
            'updated_at'  => $at,
        ]);
    }

    /**
     * Set created_at, completed_at, taken_at agar konsisten dengan log.
     */
    private function attachTimestamps(Service $service, string $status, Carbon $createdAt): void
    {
        $logs = $service->serviceLogs()->orderBy('created_at')->get();
        $lastAt = $logs->last()?->created_at ?? $createdAt;

        $completedAt = null;
        $takenAt = null;

        $doneLog = $logs->firstWhere('status', 'Done');
        if ($doneLog) {
            $completedAt = $doneLog->created_at;
        }

        if ($status === 'Taken') {
            $takenLog = $logs->firstWhere('status', 'Taken');
            $takenAt = $takenLog?->created_at;
        }

        $service->forceFill([
            'created_at'   => $createdAt,
            'updated_at'   => $lastAt,
            'completed_at' => $completedAt,
            'taken_at'     => $takenAt,
        ])->save();
    }

    private function parsePrice($price): int
    {
        // Ambil angka pertama saja; tolak format range (mengandung "-").
        $clean = preg_replace('/[Rp\s]/i', '', (string) $price);
        if (str_contains($clean, '-')) {
            return 0;
        }
        $clean = str_replace('.', '', $clean);

        return is_numeric($clean) ? (int) $clean : 0;
    }
}
