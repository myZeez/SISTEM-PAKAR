<?php

namespace App\Livewire;

use App\Models\Brand;
use App\Models\Service;
use App\Models\Sparepart;
use App\Models\ServiceCategory;
use App\Models\ServiceSparepart;
use App\Models\User;
use App\Services\FonnteService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class ServiceProgress extends Component
{
    public $activeTab = 'Pending';
    public $services = [];
    public $selectedService = null;
    public $showDetailModal = false;
    public $type = 'REGULER'; // Default type

    // Status counts for badges
    public $statusCounts = [];

    // Form fields for service update
    public $serviceId;
    public $status;
    public $userId;
    public $diagnosisResult;
    public $rmaNumber; // Added RMA Number
    public $estimatedCost = 0;
    public $totalCost = 0;

    // Service Packages fields
    public $selectedServiceCategoryId = null;
    public $selectedServiceItems = [];
    public $availableCategories = [];
    public $availableServicesData = [];

    // Sparepart fields
    public $sparepartId;
    public $sparepartName = '';
    public $sparepartQty = 1;
    public $sparepartPrice = 0;
    public $spareparts = [];
    public $selectedSpareparts = [];
    public $useManualSparepart = true; // Default to manual input
    public bool $noPartsNeeded = false; // Hanya biaya jasa, tanpa sparepart

    // Garansi / Authorized specific
    public $brands = [];
    public $brandId = null;
    public bool $hasAdp = false;       // Ada biaya ADP dari brand?
    public $adpOriginalCost = 0;       // Biaya asli (brand cover 90%, user 10%)

    // Service description
    public $serviceDescription = '';

    // Additional findings
    public $additionalFindings = '';

    public $teknisis = [];

    // WhatsApp composer
    public bool $showWhatsAppModal = false;
    public ?int $whatsappServiceId = null;
    public string $whatsappMessage = '';

    protected $rules = [
        'status' => 'required|string',
        'userId' => 'nullable|exists:users,id',
        'diagnosisResult' => 'nullable|string',
        'estimatedCost' => 'nullable|numeric|min:0',
        'totalCost' => 'nullable|numeric|min:0',
    ];

        public function updatedSelectedServiceCategoryId($value)
    {
        if ($value) {
            $category = $this->availableCategories->firstWhere('id', $value);
            if ($category && $category->services_data) {
                $this->availableServicesData = is_string($category->services_data) ? json_decode($category->services_data, true) : $category->services_data;
            } else {
                $this->availableServicesData = [];
            }
        } else {
            $this->availableServicesData = [];
        }
    }

    public function updatedSelectedServiceItems()
    {
        $this->calculateServiceCost();
    }

    public function calculateServiceCost()
    {
        $cost = 0;
        $maxHardwareCost = 0;

        foreach ($this->selectedServiceItems as $itemStr) {
            if (preg_match('/^(.*?)\s*\((.*)\)$/', $itemStr, $matches)) {
                $itemLabel = strtolower(trim($matches[1]));
                $priceStr = preg_replace('/[^0-9]/', '', $matches[2]);
                $price = $priceStr === '' ? 0 : (int)$priceStr;

                // --- Fallback handling untuk data lawas (Tergantung spek) ---
                if ($price === 0) {
                    if (str_contains($itemLabel, 'upgrade ram') || str_contains($itemLabel, 'upgrade ssd')) {
                        $price = 200000;
                    } elseif (str_contains($itemLabel, 'rakit pc')) {
                        $price = 300000;
                    }
                }

                // Cek apakah item adalah bongkar/pasang hardware tambahan (flat rate)
                $isHardware = false;
                $hwKeywords = ['upgrade', 'pasang', 'ganti', 'rakit', 'tambah'];
                $excludeKw  = ['pasta', 'cleaning', 'bersih', 'instal', 'windows', 'software', 'aplikasi', 'flash', 'os'];

                foreach ($hwKeywords as $kw) {
                    if (str_contains($itemLabel, $kw)) {
                        $isHardware = true;
                        break;
                    }
                }
                foreach ($excludeKw as $ex) {
                    if (str_contains($itemLabel, $ex)) {
                        $isHardware = false;
                        break;
                    }
                }

                if ($isHardware) {
                    // Cukup ambil 1x biaya hardware terbesar
                    if ($price > $maxHardwareCost) {
                        $maxHardwareCost = $price;
                    }
                } else {
                    // Biaya software / maintenance / add-on diakumulasi normal
                    $cost += $price;
                }
            }
        }

        // Totalkan jasa non-hardware dengan single fee biaya pasang (hardware) terbesar
        $this->estimatedCost = $cost + $maxHardwareCost;
        $this->calculateTotalCost();

        // Save automatically back to service cost
        if ($this->selectedService) {
            $this->selectedService->update([
                'service_items' => $this->selectedServiceItems,
                'service_cost'  => $this->estimatedCost
            ]);
            $this->calculateTotalCost(); // to trigger total_cost update in DB
        }
    }

    public function updatedEstimatedCost()
    {
        if (is_numeric($this->estimatedCost)) {
            $this->calculateTotalCost();
            $this->selectedService->refresh();
        }
    }

    public function mount($type = 'REGULER')
    {
        $this->type = $type;
        $this->loadServices();
        $this->loadStatusCounts();
        $this->teknisis = User::where('role', 'teknisi')->where('is_active', true)->get();
        $this->spareparts = Sparepart::where('stock', '>', 0)->get();
        $this->brands = Brand::where('is_active', true)->orderBy('name')->get();
    }

    public function loadStatusCounts()
    {
        $query = Service::where('service_type', $this->type);

        $this->statusCounts = [
            'Pending' => (clone $query)->where('status', 'Pending')->count(),
            'Diagnosis' => (clone $query)->where('status', 'Diagnosis')->count(),
            'In Progress' => (clone $query)->where('status', 'In Progress')->count(),
            'Waiting Part' => (clone $query)->where('status', 'Waiting Part')->count(),
            'Done' => (clone $query)->where('status', 'Done')->count(),
            'Taken' => (clone $query)->where('status', 'Taken')->count(),
        ];
    }

    public function loadServices()
    {
        $this->services = Service::with(['customer', 'user'])
            ->where('service_type', $this->type)
            ->where('status', $this->activeTab)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getTabsProperty()
    {
        if ($this->type === 'AUTHORIZED') {
            return [
                'Pending' => 'Baru Masuk',
                'Diagnosis' => 'Proses',
                'Waiting Part' => 'Waiting Part Vendor',
                'Done' => 'Selesai',
                'Taken' => 'Diambil User'
            ];
        }

        return [
            'Pending' => 'Baru Masuk',
            'Diagnosis' => 'Proses',
            'In Progress' => 'Perbaikan',
            'Done' => 'Selesai',
            'Taken' => 'Diambil User'
        ];
    }

    public function switchTab($tab)
    {
        $this->activeTab = $tab;
        $this->loadServices();
        $this->loadStatusCounts();
    }

    public function openDetail($serviceId)
    {
        $this->selectedService = Service::with(['customer', 'user', 'serviceSpareparts.sparepart'])
            ->find($serviceId);

        if ($this->selectedService) {
            $this->serviceId       = $this->selectedService->id;
            $this->status          = $this->selectedService->status;
            $this->userId          = $this->selectedService->user_id;
            $this->diagnosisResult = $this->selectedService->diagnosis_result;
            $this->additionalFindings = $this->selectedService->recommendation;
            $this->rmaNumber       = $this->selectedService->rma_number;
            $this->estimatedCost   = $this->selectedService->estimated_cost;
            $this->selectedServiceItems = $this->selectedService->service_items ?? [];
            $this->availableCategories = ServiceCategory::where('is_active', true)->orderBy('order_column')->get();
            $this->totalCost       = $this->selectedService->total_cost;
            $this->selectedSpareparts = $this->selectedService->serviceSpareparts->toArray();
            $this->noPartsNeeded   = false;
            // Garansi fields
            $this->brandId         = $this->selectedService->brand_id;
            $this->hasAdp          = (bool) $this->selectedService->has_adp;
            $this->adpOriginalCost = $this->selectedService->adp_original_cost ?? 0;
            $this->showDetailModal = true;
        }
    }

    public function closeDetail()
    {
        $this->showDetailModal = false;
        $this->reset(['selectedService', 'serviceId', 'sparepartId', 'sparepartQty', 'sparepartPrice',
            'serviceDescription', 'additionalFindings', 'noPartsNeeded',
            'brandId', 'hasAdp', 'adpOriginalCost']);
    }

    public function updatedSparepartId($value)
    {
        if ($value) {
            $sparepart = Sparepart::find($value);
            if ($sparepart) {
                $this->sparepartName = $sparepart->name;
                $this->sparepartPrice = $sparepart->price;
                $this->sparepartQty = 1;
            }
        }
    }

    public function addSparepart()
    {
        // Validate based on input type
        if ($this->useManualSparepart) {
            $this->validate([
                'sparepartName' => 'required|string|max:255',
                'sparepartQty' => 'required|numeric|min:1',
                'sparepartPrice' => 'required|numeric|min:0',
            ]);

            $price = (int) $this->sparepartPrice;

            // Create manual sparepart entry
            $sparepart = Sparepart::create([
                'name' => $this->sparepartName,
                'code' => 'MAN-' . time() . '-' . rand(100, 999), // Generate unique code
                'stock' => 0, // Manual items don't affect stock
                'price' => $price,
            ]);

            ServiceSparepart::create([
                'service_id' => $this->serviceId,
                'sparepart_id' => $sparepart->id,
                'qty' => $this->sparepartQty,
                'price' => $price,
            ]);
        } else {
            $this->validate([
                'sparepartId' => 'required|exists:spareparts,id',
                'sparepartQty' => 'required|numeric|min:1',
                'sparepartPrice' => 'required|numeric|min:0',
            ]);

            $sparepart = Sparepart::find($this->sparepartId);

            if ($sparepart->stock < $this->sparepartQty) {
                session()->flash('error', 'Stok tidak mencukupi!');
                return;
            }

            // Add to service_spareparts
            ServiceSparepart::create([
                'service_id' => $this->serviceId,
                'sparepart_id' => $this->sparepartId,
                'qty' => $this->sparepartQty,
                'price' => (int) $this->sparepartPrice,
            ]);

            // Update sparepart stock
            $sparepart->decrement('stock', $this->sparepartQty);
        }

        // Recalculate total cost
        $this->noPartsNeeded = false; // Reset to false when adding part
        $this->calculateTotalCost();

        session()->flash('message', 'Sparepart berhasil ditambahkan!');
        $this->reset(['sparepartId', 'sparepartName', 'sparepartQty', 'sparepartPrice']);
        $this->openDetail($this->serviceId); // Refresh
    }

    public function removeSparepart($sparepartServiceId)
    {
        $serviceSparepart = ServiceSparepart::find($sparepartServiceId);

        if ($serviceSparepart) {
            // Return stock
            $serviceSparepart->sparepart->increment('stock', $serviceSparepart->qty);
            $serviceSparepart->delete();

            $this->calculateTotalCost();
            session()->flash('message', 'Sparepart berhasil dihapus!');
            $this->openDetail($this->serviceId); // Refresh
        }
    }

    public function calculateTotalCost()
    {
        $service = Service::find($this->serviceId);

        if ($service->service_type === 'AUTHORIZED') {
            // Garansi: free unless ADP
            if ($this->hasAdp) {
                $originalCost = (float) $this->adpOriginalCost;
                $userShare    = round($originalCost * 0.10); // user pays 10%
            } else {
                $userShare    = 0;
                $originalCost = 0;
            }

            $service->update([
                'total_cost'        => $userShare,
                'estimated_cost'    => $userShare,
                'adp_original_cost' => $originalCost,
                'has_adp'           => $this->hasAdp,
                'brand_id'          => $this->brandId,
            ]);
        } else {
            // Reguler: biaya jasa + sparepart
            $sparepartsCost = $this->noPartsNeeded ? 0 : ServiceSparepart::where('service_id', $this->serviceId)
                ->sum(DB::raw('qty * price'));

            $service->update([
                'total_cost'     => $sparepartsCost + $this->estimatedCost,
                'estimated_cost' => $this->estimatedCost,
            ]);
        }

        $this->totalCost = $service->fresh()->total_cost;
        if ($this->selectedService) {
            $this->selectedService->refresh();
        }
    }

    public function updatedHasAdp()
    {
        $this->calculateTotalCost();
    }

    public function updatedAdpOriginalCost()
    {
        if ($this->hasAdp) {
            $this->calculateTotalCost();
        }
    }

    public function updatedNoPartsNeeded()
    {
        if ($this->noPartsNeeded) {
            // Remove all existing spareparts if they check "no parts needed"
            if ($this->serviceId) {
                $serviceSpareparts = ServiceSparepart::where('service_id', $this->serviceId)->get();
                foreach ($serviceSpareparts as $serviceSparepart) {
                    $serviceSparepart->sparepart->increment('stock', $serviceSparepart->qty);
                    $serviceSparepart->delete();
                }
            }
        }
        $this->calculateTotalCost();
    }

    public function saveChanges(): void
    {
        $this->updateStatus($this->status);
    }

    public function updateStatus($newStatus)
    {
        $service = Service::find($this->serviceId);

        if ($service) {
            // First update the cost fields
            $this->calculateTotalCost();

            $completedAt = in_array($newStatus, ['Done', 'Taken'])
                ? ($service->completed_at ?? now())
                : null;

            $takenAt = $newStatus === 'Taken' ? now() : $service->taken_at;

            $updateData = [
                'status'           => $newStatus,
                'user_id'          => $this->userId,
                'diagnosis_result' => $this->diagnosisResult,
                'recommendation'   => $this->additionalFindings,
                'estimated_cost'   => $this->estimatedCost,
                'rma_number'       => $this->rmaNumber,
                'completed_at'     => $completedAt,
                'taken_at'         => $takenAt,
                'brand_id'         => $this->brandId,
            ];

            if ($service->service_type === 'AUTHORIZED') {
                $updateData['has_adp']           = $this->hasAdp;
                $updateData['adp_original_cost'] = $this->adpOriginalCost;
            }

            // Cek apakah status berubah atau ada deskripsi baru
            $statusChanged = $service->status !== $newStatus;
            $hasCustomDescription = !empty($this->serviceDescription);

            $service->update($updateData);

            // Create log hanya jika status berubah atau ada pesan deskripsi manual dari admin
            if ($statusChanged || $hasCustomDescription) {
                $service->serviceLogs()->create([
                    'user_id' => Auth::id(),
                    'status' => $newStatus,
                    'description' => $this->serviceDescription ?: "Status diubah menjadi {$newStatus}",
                ]);
            }

            session()->flash('message', 'Status berhasil diupdate. Klik Kirim WhatsApp untuk cek/edit pesan sebelum dikirim.');

            $this->closeDetail();
            $this->loadServices();
            $this->loadStatusCounts();
        }
    }

    public function openWhatsAppComposer(?int $serviceId = null): void
    {
        $service = $serviceId
            ? Service::with(['customer', 'user'])->find($serviceId)
            : ($this->selectedService ? $this->selectedService->fresh(['customer', 'user']) : null);

        if (!$service || !$service->customer || !$service->customer->phone) {
            session()->flash('error', 'Gagal menyiapkan WhatsApp: data customer/nomor belum lengkap.');
            return;
        }

        $this->whatsappServiceId = $service->id;
        $this->whatsappMessage = $this->buildWhatsAppMessage($this->applyCurrentFormToMessageService($service));
        $this->showWhatsAppModal = true;
    }

    public function closeWhatsAppComposer(): void
    {
        $this->showWhatsAppModal = false;
        $this->whatsappServiceId = null;
        $this->whatsappMessage = '';
    }

    public function sendEditedWhatsAppNotification(): bool
    {
        $this->validate([
            'whatsappMessage' => 'required|string|min:10',
        ], [
            'whatsappMessage.required' => 'Pesan WhatsApp wajib diisi.',
            'whatsappMessage.min' => 'Pesan WhatsApp terlalu pendek.',
        ]);

        $sent = $this->sendWhatsAppNotification($this->whatsappServiceId, true, $this->whatsappMessage);

        if ($sent) {
            $this->closeWhatsAppComposer();
        }

        return $sent;
    }

    public function sendWhatsAppNotification(?int $serviceId = null, bool $flashResult = true, ?string $customMessage = null): bool
    {
        $service = $serviceId
            ? Service::with(['customer', 'user'])->find($serviceId)
            : ($this->selectedService ? $this->selectedService->fresh(['customer', 'user']) : null);

        if (!$service || !$service->customer || !$service->customer->phone) {
            if ($flashResult) {
                session()->flash('error', 'Gagal kirim WhatsApp: data customer/nomor belum lengkap.');
            }

            return false;
        }

        $message = $customMessage ?: $this->buildWhatsAppMessage($service);

        try {
            $result = app(FonnteService::class)->sendMessage($service->customer->phone, $message);

            if ($flashResult) {
                if ($result['success']) {
                    session()->flash('message', 'Notifikasi WhatsApp berhasil dikirim.');
                } else {
                    session()->flash('error', 'Gagal kirim WhatsApp: ' . ($result['message'] ?? 'Unknown error'));
                }
            }

            return (bool) $result['success'];
        } catch (\Throwable $e) {
            Log::error('WhatsApp send failed', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
            ]);

            if ($flashResult) {
                session()->flash('error', 'Gagal kirim WhatsApp: ' . $e->getMessage());
            }

            return false;
        }
    }

    private function buildWhatsAppMessage(Service $service): string
    {
        $customer    = $service->customer;
        $nature      = $this->detectServiceNature($service);
        $isDone      = $service->status === 'Done';
        $teknisiName = $service->user ? $service->user->name : 'Belum ditentukan';

        $statusLabels = [
            'Pending'          => 'Menunggu Antrian',
            'Diagnosis'        => 'Sedang Didiagnosa',
            'In Progress'      => 'Sedang Diperbaiki',
            'Waiting Part'     => 'Menunggu Spare Part',
            'Waiting Approval' => 'Menunggu Persetujuan',
            'Done'             => 'Selesai - Siap Diambil',
            'Taken'            => 'Sudah Diambil',
        ];
        $statusLabel = $statusLabels[$service->status] ?? $service->status;

        $message  = $this->getTimeBasedGreeting() . ",\n\n";
        $message .= "Konfirmasi unit an. *{$customer->name}*\n\n";
        $message .= $this->getOpeningByNature($nature, $isDone);

        $message .= "*Informasi Servis*\n";
        $message .= "- Nomor Tiket : *{$service->ticket_number}*\n";
        $message .= "- Perangkat   : {$service->device_name}\n";
        $message .= "- Teknisi     : {$teknisiName}\n";
        $message .= "- Status      : *{$statusLabel}*\n\n";

        $items = $service->service_items ?? [];
        if (!empty($items)) {
            $message .= "*Paket Layanan*\n";
            foreach ($items as $item) {
                $label = is_array($item) ? ($item['label'] ?? '') : (string) $item;
                if ($label) {
                    $message .= "- {$label}\n";
                }
            }
            $message .= "\n";
        }

        $message .= $this->buildSparepartsSection($service, false);

        if ($service->diagnosis_result) {
            $message .= $this->getDiagnosisLabel($nature) . "\n";
            $message .= $service->diagnosis_result . "\n\n";
        }

        if ($service->recommendation) {
            $message .= "*Catatan Tambahan*\n";
            $message .= "{$service->recommendation}\n\n";
        }

        $message .= $this->buildCostSection($service, $nature, $isDone, false);
        $message .= $this->getClosingByNature($nature, $isDone);
        $message .= "Terima kasih telah mempercayai layanan *Cellcom*.";

        return $message;
    }

    private function buildLegacyWhatsAppMessage(Service $service): string
    {
        $customer    = $service->customer;
        $nature      = $this->detectServiceNature($service);
        $isDone      = $service->status === 'Done';
        $teknisiName = $service->user ? $service->user->name : 'Belum ditentukan';

        $statusLabels = [
            'Pending'          => 'Menunggu Antrian',
            'Diagnosis'        => 'Sedang Didiagnosa',
            'In Progress'      => 'Sedang Diperbaiki',
            'Waiting Part'     => 'Menunggu Spare Part',
            'Waiting Approval' => 'Menunggu Persetujuan',
            'Done'             => 'Selesai — Siap Diambil',
            'Taken'            => 'Sudah Diambil',
        ];
        $statusLabel = $statusLabels[$service->status] ?? $service->status;

        $natureEmoji = match ($nature) {
            'authorized'       => '🛡️',
            'hardware_repair'  => '🔩',
            'hardware_upgrade' => '⬆️',
            'software'         => '💻',
            'cleaning'         => '🧹',
            'mixed'            => '🔧',
            'diagnosis'        => '🔍',
            default            => '🔧',
        };

        $message  = "{$natureEmoji} *CELLCOM SERVICE CENTER*\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $message .= "Halo *{$customer->name}*,\n\n";
        $message .= $this->getLegacyOpeningByNature($nature, $isDone);

        $message .= "📋 *Informasi Servis*\n";
        $message .= "• Nomor Tiket : *{$service->ticket_number}*\n";
        $message .= "• Perangkat   : {$service->device_name}\n";
        $message .= "• Teknisi     : {$teknisiName}\n";
        $message .= "• Status      : *{$statusLabel}*\n\n";

        $items = $service->service_items ?? [];
        if (!empty($items)) {
            $message .= "🗂️ *Paket Layanan*\n";
            foreach ($items as $item) {
                $label = is_array($item) ? ($item['label'] ?? '') : (string) $item;
                if ($label) {
                    $message .= "• {$label}\n";
                }
            }
            $message .= "\n";
        }

        $message .= $this->buildSparepartsSection($service, true);

        if ($service->diagnosis_result) {
            $diagEmoji = match ($nature) {
                'hardware_repair', 'mixed' => '🔍',
                'software'                 => '💾',
                'authorized'               => '📄',
                default                    => '📝',
            };
            $message .= "{$diagEmoji} " . $this->getDiagnosisLabel($nature) . "\n";
            $message .= "{$service->diagnosis_result}\n\n";
        }

        if ($service->recommendation) {
            $message .= "💡 *Catatan Tambahan*\n";
            $message .= "{$service->recommendation}\n\n";
        }

        $message .= $this->buildCostSection($service, $nature, $isDone, true);
        $message .= $this->getLegacyClosingByNature($nature, $isDone);

        $message .= "━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "Terima kasih telah mempercayai layanan *Cellcom*.\n";
        $message .= "Hubungi kami jika ada pertanyaan lebih lanjut. 🙏";

        return $message;
    }

    private function detectServiceNature(Service $service): string
    {
        if ($service->service_type === 'AUTHORIZED') {
            return 'authorized';
        }

        $items = $service->service_items ?? [];

        if (empty($items)) {
            return 'diagnosis';
        }

        $hasRepair   = false;
        $hasUpgrade  = false;
        $hasSoftware = false;
        $hasCleaning = false;

        foreach ($items as $item) {
            $label = strtolower(is_array($item) ? ($item['label'] ?? '') : (string) $item);

            if (preg_match('/cleaning|bersih|cuci|debu/i', $label)) {
                $hasCleaning = true;
            } elseif (preg_match('/upgrade|tambah ram|tambah ssd|expand/i', $label)) {
                $hasUpgrade = true;
            } elseif (preg_match('/ganti|rusak|lcd|layar|keyboard|baterai|engsel|casing|motherboard|power|charger|port|konektor|speaker|mic|kamera|touchpad|fan|kipas|thermal|pasta|heatsink|rakit|pasang/i', $label)) {
                $hasRepair = true;
            } elseif (preg_match('/instal|install|windows|software|aplikasi|virus|driver|os|sistem|flash|konfigurasi|recovery|backup|restore/i', $label)) {
                $hasSoftware = true;
            }
        }

        if ($hasCleaning && !$hasRepair && !$hasUpgrade && !$hasSoftware) {
            return 'cleaning';
        }
        if (($hasRepair || $hasUpgrade) && $hasSoftware) {
            return 'mixed';
        }
        if ($hasRepair)   return 'hardware_repair';
        if ($hasUpgrade)  return 'hardware_upgrade';
        if ($hasSoftware) return 'software';
        if ($hasCleaning) return 'cleaning';

        return 'general';
    }

    private function getOpeningByNature(string $nature, bool $isDone): string
    {
        if ($isDone) {
            return match ($nature) {
                'authorized'       => "Kami informasikan bahwa unit Anda telah *selesai diklaim garansi resmi* dan siap untuk diambil.\n\n",
                'hardware_repair'  => "Perbaikan hardware pada unit Anda telah *selesai dikerjakan* dan siap untuk diambil.\n\n",
                'hardware_upgrade' => "Proses *upgrade hardware* pada unit Anda telah selesai dan siap untuk diambil.\n\n",
                'software'         => "Proses *instalasi dan konfigurasi software* pada unit Anda telah selesai dan siap untuk diambil.\n\n",
                'cleaning'         => "Proses *cleaning dan perawatan* unit Anda telah selesai dan siap untuk diambil.\n\n",
                'mixed'            => "*Perbaikan hardware dan instalasi software* pada unit Anda telah selesai dan siap untuk diambil.\n\n",
                default            => "Unit Anda telah *selesai dikerjakan* dan siap untuk diambil.\n\n",
            };
        }

        return match ($nature) {
            'authorized'       => "Berikut update proses *klaim garansi resmi* untuk unit Anda:\n\n",
            'hardware_repair'  => "Telah ditemukan *kerusakan hardware* pada unit Anda sebagai berikut:\n\n",
            'hardware_upgrade' => "Berikut konfirmasi *paket upgrade hardware* untuk unit Anda:\n\n",
            'software'         => "Berikut konfirmasi *paket software* untuk unit Anda:\n\n",
            'cleaning'         => "Berikut konfirmasi *layanan cleaning dan perawatan* untuk unit Anda:\n\n",
            'mixed'            => "Berikut konfirmasi *paket perbaikan dan layanan software* untuk unit Anda:\n\n",
            'diagnosis'        => "Telah dilakukan *pemeriksaan/diagnosa* pada unit Anda dengan hasil sebagai berikut:\n\n",
            default            => "Berikut update servis untuk unit Anda:\n\n",
        };
    }

    private function getLegacyOpeningByNature(string $nature, bool $isDone): string
    {
        if ($isDone) {
            return match ($nature) {
                'authorized'       => "Kabar baik! Unit Anda telah *selesai diklaim garansi resmi* dan siap untuk diambil. ✅\n\n",
                'hardware_repair'  => "Kabar baik! *Perbaikan hardware* pada unit Anda telah selesai dan siap untuk diambil. ✅\n\n",
                'hardware_upgrade' => "Kabar baik! Proses *upgrade hardware* pada unit Anda telah selesai dan siap untuk diambil. ✅\n\n",
                'software'         => "Kabar baik! Proses *instalasi software* pada unit Anda telah selesai dan siap untuk diambil. ✅\n\n",
                'cleaning'         => "Kabar baik! *Cleaning dan perawatan* unit Anda telah selesai dan siap untuk diambil. ✅\n\n",
                'mixed'            => "Kabar baik! *Perbaikan hardware dan instalasi software* pada unit Anda telah selesai dan siap untuk diambil. ✅\n\n",
                default            => "Kabar baik! Unit Anda telah *selesai dikerjakan* dan siap untuk diambil. ✅\n\n",
            };
        }

        return match ($nature) {
            'authorized'       => "Berikut update proses *klaim garansi resmi* untuk unit Anda:\n\n",
            'hardware_repair'  => "Berikut hasil pemeriksaan dan temuan *kerusakan hardware* pada unit Anda:\n\n",
            'hardware_upgrade' => "Berikut konfirmasi *paket upgrade hardware* untuk unit Anda:\n\n",
            'software'         => "Berikut konfirmasi *paket software* untuk unit Anda:\n\n",
            'cleaning'         => "Berikut konfirmasi *layanan cleaning dan perawatan* untuk unit Anda:\n\n",
            'mixed'            => "Berikut konfirmasi *paket perbaikan dan layanan software* untuk unit Anda:\n\n",
            'diagnosis'        => "Berikut hasil *pemeriksaan/diagnosa* pada unit Anda:\n\n",
            default            => "Berikut update terbaru servis perangkat Anda:\n\n",
        };
    }

    private function getDiagnosisLabel(string $nature): string
    {
        return match ($nature) {
            'authorized'       => '*Hasil Pemeriksaan Garansi*',
            'hardware_repair'  => '*Kerusakan / Hasil Diagnosis*',
            'hardware_upgrade' => '*Kondisi Unit*',
            'software'         => '*Kondisi Software / Sistem*',
            'cleaning'         => '*Kondisi Unit*',
            'mixed'            => '*Kerusakan / Kondisi Unit*',
            'diagnosis'        => '*Hasil Diagnosa*',
            default            => '*Informasi Teknis*',
        };
    }

    private function buildSparepartsSection(Service $service, bool $withEmoji): string
    {
        $spareparts = $service->serviceSpareparts->filter(fn ($sp) => $sp->sparepart !== null);

        if ($spareparts->isEmpty()) {
            return '';
        }

        $prefix  = $withEmoji ? '🔩 ' : '';
        $bullet  = $withEmoji ? '•' : '-';
        $message = "{$prefix}*Sparepart Digunakan*\n";

        foreach ($spareparts as $sp) {
            $name  = $sp->sparepart->name;
            $qty   = $sp->qty;
            $price = number_format($sp->qty * $sp->price, 0, ',', '.');
            $unit  = number_format($sp->price, 0, ',', '.');

            $message .= "{$bullet} {$name} ({$qty}x @ Rp {$unit}) = Rp {$price}\n";
        }

        $message .= "\n";

        return $message;
    }

    private function buildCostSection(Service $service, string $nature, bool $isDone, bool $withEmoji): string
    {
        $prefix = $withEmoji ? '💰 ' : '';

        if ($nature === 'authorized') {
            if ($service->has_adp && $service->total_cost > 0) {
                $msg  = "{$prefix}*Kontribusi Biaya ADP*\n";
                $msg .= "Rp " . number_format($service->total_cost, 0, ',', '.') . "\n";
                $msg .= "_10% kontribusi dari total klaim, 90% ditanggung garansi resmi._\n\n";
                return $msg;
            }
            return "_Unit Anda ditanggung *penuh* oleh garansi resmi._\n\n";
        }

        if (!($service->total_cost > 0)) {
            return '';
        }

        if ($isDone) {
            $msg  = "{$prefix}*Total Biaya*\n";
            $msg .= "Rp " . number_format($service->total_cost, 0, ',', '.') . "\n";
            $msg .= "_Biaya sudah *tetap* dan dapat dibayarkan saat pengambilan._\n\n";
            return $msg;
        }

        $disclaimer = match ($nature) {
            'hardware_repair'  => '_Biaya dapat berubah tergantung kondisi aktual komponen._',
            'hardware_upgrade' => '_Biaya dapat berubah tergantung ketersediaan komponen._',
            'software'         => '_Biaya sudah termasuk lisensi dan proses instalasi._',
            'cleaning'         => '_Biaya sudah tetap sesuai paket._',
            'mixed'            => '_Biaya dapat berubah tergantung kondisi aktual perangkat._',
            default            => '_Biaya dapat berubah sesuai kondisi aktual perangkat._',
        };

        $msg  = "{$prefix}*Estimasi Biaya*\n";
        $msg .= "Rp " . number_format($service->total_cost, 0, ',', '.') . "\n";
        $msg .= "{$disclaimer}\n\n";

        return $msg;
    }

    private function getClosingByNature(string $nature, bool $isDone): string
    {
        if ($isDone) {
            return "Silakan datang ke toko kami untuk mengambil unit Anda.\n"
                 . "Harap tunjukkan pesan ini atau nomor tiket saat pengambilan.\n\n";
        }

        return match ($nature) {
            'authorized'       => "Kami akan segera memproses klaim garansi untuk unit Anda. Mohon menunggu informasi selanjutnya.\n\n",
            'hardware_repair'  => "Mohon konfirmasi apakah perbaikan dapat segera dilanjutkan.\n\n",
            'hardware_upgrade' => "Mohon konfirmasi apakah upgrade dapat segera dikerjakan.\n\n",
            'software'         => "Mohon konfirmasi untuk melanjutkan proses instalasi software.\n\n",
            'cleaning'         => "Mohon konfirmasi untuk melanjutkan proses cleaning.\n\n",
            'mixed'            => "Mohon konfirmasi untuk melanjutkan proses perbaikan dan instalasi software.\n\n",
            'diagnosis'        => "Mohon konfirmasi apakah unit ingin dilanjutkan proses perbaikannya berdasarkan hasil diagnosa di atas.\n\n",
            default            => "Mohon konfirmasi untuk melanjutkan proses servis.\n\n",
        };
    }

    private function getLegacyClosingByNature(string $nature, bool $isDone): string
    {
        if ($isDone) {
            return "🏪 Silakan datang ke toko kami untuk mengambil unit Anda.\n"
                 . "📌 Harap tunjukkan pesan ini atau nomor tiket saat pengambilan.\n\n";
        }

        return match ($nature) {
            'authorized'       => "⏳ Kami akan memproses klaim garansi segera. Mohon menunggu informasi selanjutnya.\n\n",
            'hardware_repair'  => "❓ Mohon konfirmasi apakah perbaikan dapat segera dilanjutkan.\n\n",
            'hardware_upgrade' => "❓ Mohon konfirmasi apakah upgrade dapat segera dikerjakan.\n\n",
            'software'         => "❓ Mohon konfirmasi untuk melanjutkan proses instalasi software.\n\n",
            'cleaning'         => "❓ Mohon konfirmasi untuk melanjutkan proses cleaning.\n\n",
            'mixed'            => "❓ Mohon konfirmasi untuk melanjutkan proses perbaikan dan instalasi software.\n\n",
            'diagnosis'        => "❓ Mohon konfirmasi apakah unit ingin dilanjutkan perbaikannya berdasarkan hasil diagnosa di atas.\n\n",
            default            => "❓ Mohon konfirmasi untuk melanjutkan proses servis.\n\n",
        };
    }

    private function applyCurrentFormToMessageService(Service $service): Service
    {
        if ((int) $this->serviceId !== (int) $service->id) {
            return $service;
        }

        $service->status = $this->status ?: $service->status;
        $service->diagnosis_result = $this->diagnosisResult;
        $service->recommendation = $this->additionalFindings;
        $service->total_cost = $this->totalCost;

        if ($this->userId) {
            $service->setRelation('user', User::find($this->userId));
        }

        return $service;
    }

    private function getTimeBasedGreeting(): string
    {
        $hour = now()->hour;

        return match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    public function getStatusColor($status)
    {
        return match($status) {
            'Pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
            'Diagnosis' => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300',
            'In Progress' => 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-300',
            'Done' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
            'Taken' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
            default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
        };
    }

    public function getStatusesProperty()
    {
        if ($this->type === 'AUTHORIZED') {
            return [
                'Pending' => 'Baru Masuk',
                'Diagnosis' => 'Proses',
                'Waiting Part' => 'Waiting Part Vendor',
                'Done' => 'Ready (Selesai)',
                'Taken' => 'Diambil User'
            ];
        }

        return [
            'Pending' => 'Baru Masuk',
            'Diagnosis' => 'Proses Diagnosis',
            'In Progress' => 'Sedang Dikerjakan',
            'Done' => 'Selesai',
            'Taken' => 'Diambil User'
        ];
    }

    public function render()
    {
        return view('livewire.service-progress');
    }
}
