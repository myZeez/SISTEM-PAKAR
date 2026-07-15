<div>
    <style>
        .complaint-workspace-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
        }

        @media (min-width: 1024px) {
            .complaint-workspace-grid {
                grid-template-columns: minmax(360px, 0.88fr) minmax(420px, 1.12fr);
                align-items: start;
            }

            .complaint-form-pane {
                position: sticky;
                top: 1rem;
            }
        }
    </style>

    <x-slot name="header">
        <div class="flex items-start gap-3 min-w-0">
            <a href="{{ route('expert-system.devices') }}" class="flex h-10 w-10 flex-shrink-0 items-center justify-center text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 bg-white dark:bg-gray-800 rounded-full shadow-sm border border-gray-200 dark:border-gray-700 transition">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <div class="flex min-w-0 items-center gap-2">
                    <span class="flex-shrink-0 text-2xl">{!! $deviceType->icon !!}</span>
                    <p class="page-header-title truncate">Komponen: {{ $deviceType->name }}</p>
                </div>
                <p class="page-header-subtitle truncate">Kelola bagian perangkat, keluhan pelanggan, dan pintu masuk diagnosis.</p>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="w-full mx-auto">
            @if(!$showComplaintModal)
            <div class="flex justify-end mb-4">
                <button wire:click="openModal" class="bg-gradient-to-r from-primary-600 to-primary-800 text-white px-5 py-2.5 rounded-xl font-bold flex items-center gap-2 shadow hover:shadow-lg transition duration-200">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Tambah Komponen
                </button>
            </div>
            @endif
            @if (session()->has('message'))
                <x-flash-alert type="success" :message="session('message')" />
            @endif
            @if (session()->has('error'))
                <x-flash-alert type="error" :message="session('error')" />
            @endif

            @if($showComplaintModal && $complaintComponent)
            <div class="space-y-6">
                <div class="flex flex-col gap-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <button type="button" wire:click="closeComplaintModal" class="mb-3 inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                            </svg>
                            Kembali ke Komponen
                        </button>
                        <h3 class="truncate text-xl font-bold text-gray-900 dark:text-white">Keluhan Pelanggan: {{ $complaintComponent->name }}</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Keluhan adalah pilihan yang muncul setelah pelanggan memilih komponen. Ini bukan hasil kerusakan.</p>
                    </div>
                    <span class="w-fit rounded-lg bg-gray-100 dark:bg-gray-700 px-3 py-1 text-xs font-bold text-gray-700 dark:text-gray-300">
                        {{ is_array($complaintComponent->problems_data) ? count($complaintComponent->problems_data) : 0 }} keluhan
                    </span>
                </div>

                <div class="complaint-workspace-grid">
                    <div class="complaint-list-pane">
                        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm">
                            <div class="border-b border-gray-200 dark:border-gray-700 px-5 py-4">
                                <p class="font-bold text-gray-900 dark:text-white">Daftar Keluhan</p>
                            </div>
                            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse(($complaintComponent->problems_data ?? []) as $key => $problem)
                                    <div class="p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="font-bold text-gray-900 dark:text-white">{{ $problem['label'] ?? $key }}</p>
                                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $problem['desc'] ?? '-' }}</p>
                                                <div class="mt-3 flex flex-wrap gap-1.5">
                                                    @foreach(($problem['symptoms'] ?? []) as $code)
                                                        <span class="rounded bg-primary-50 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 px-2 py-0.5 text-[11px] font-semibold">{{ $code }}</span>
                                                    @endforeach
                                                    @if(empty($problem['symptoms']))
                                                        <span class="text-xs text-amber-600 dark:text-amber-400">Belum ada gejala awal</span>
                                                    @endif
                                                </div>
                                                @if(!empty($problem['engine_category']))
                                                    <p class="mt-2 text-xs text-gray-400 dark:text-gray-500">Kategori engine: {{ $problem['engine_category'] }}</p>
                                                @endif
                                                @if(!empty($problem['question_filter']))
                                                    <p class="mt-2 text-xs text-gray-400 dark:text-gray-500">Pertanyaan: urutan {{ implode(', ', $problem['question_filter']) }}</p>
                                                @endif
                                            </div>
                                            <div class="flex shrink-0 flex-col gap-2 sm:flex-row">
                                                <button type="button" wire:click="editComplaint('{{ $key }}')" class="rounded-lg bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:text-blue-300">Edit</button>
                                                <button type="button" wire:click="deleteComplaint('{{ $key }}')" data-confirm="Keluhan ini tidak akan tampil lagi di halaman pelanggan. Lanjutkan?" data-confirm-title="Hapus keluhan?" data-confirm-label="Hapus keluhan" class="rounded-lg bg-red-50 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-100 dark:bg-red-900/30 dark:text-red-300">Hapus</button>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                        Belum ada keluhan. Tambahkan keluhan seperti "Tidak mengisi", "Cepat habis", atau "Tidak tampil".
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="complaint-form-pane">
                        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5 shadow-sm">
                            <p class="mb-4 font-bold text-gray-900 dark:text-white">{{ $isEditComplaint ? 'Edit Keluhan' : 'Tambah Keluhan' }}</p>

                            <form wire:submit.prevent="saveComplaint" class="space-y-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Nama Keluhan Pelanggan</label>
                                    <input type="text" wire:model="complaintLabel" placeholder="Contoh: Charger Tidak Mengisi" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Bahasa awam yang dipilih pelanggan, bukan nama kerusakan teknis.</p>
                                    @error('complaintLabel') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Deskripsi Singkat</label>
                                    <input type="text" wire:model="complaintDescription" placeholder="Contoh: Charger dipasang tapi tidak ngecas" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Subteks yang tampil di kartu keluhan pelanggan.</p>
                                    @error('complaintDescription') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Gejala Awal</label>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Pilih gejala awal yang paling menggambarkan keluhan ini. Kode akan disimpan otomatis.</p>
                                    <div class="mt-2 grid max-h-64 grid-cols-1 gap-2 overflow-y-auto rounded-xl border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-700/40 sm:grid-cols-2 xl:grid-cols-3">
                                        @forelse($complaintComponent->symptoms as $symptom)
                                            <label class="flex min-h-[86px] cursor-pointer items-start gap-2 rounded-lg border p-2.5 transition {{ in_array($symptom->code, $complaintSymptomCodes ?? [], true) ? 'border-primary-400 bg-primary-50 dark:border-primary-500 dark:bg-primary-900/30' : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700' }}">
                                                <input type="checkbox" wire:model.live="complaintSymptomCodes" value="{{ $symptom->code }}" class="mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-900">
                                                <span class="min-w-0">
                                                    <span class="line-clamp-2 block text-xs font-bold leading-4 text-gray-900 dark:text-white">{{ $symptom->name }}</span>
                                                    <span class="mt-1 inline-flex rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">{{ $symptom->code }}</span>
                                                    <span class="ml-1 text-[10px] text-gray-400 dark:text-gray-500">{{ $symptom->category }}</span>
                                                </span>
                                            </label>
                                        @empty
                                            <div class="rounded-lg border border-dashed border-gray-300 bg-white p-4 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                                Belum ada gejala di komponen ini. Tambahkan gejala dulu dari menu Hasil Diagnosis.
                                            </div>
                                        @endforelse
                                    </div>
                                    @error('complaintSymptomCodes') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                    @error('complaintSymptomCodes.*') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Sumber Pertanyaan</label>
                                    <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition {{ $complaintQuestionMode === 'existing' ? 'border-primary-500 bg-primary-50 dark:border-primary-500 dark:bg-primary-900/30' : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700' }}">
                                            <input type="radio" wire:model.live="complaintQuestionMode" value="existing" class="mt-1 text-primary-600 focus:ring-primary-500 dark:bg-gray-900 dark:border-gray-700">
                                            <span>
                                                <span class="block text-sm font-bold text-gray-900 dark:text-white">Pakai Pertanyaan Relevan</span>
                                                <span class="block text-xs text-gray-500 dark:text-gray-400 mt-1">Centang pertanyaan yang sudah ada.</span>
                                            </span>
                                        </label>
                                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition {{ $complaintQuestionMode === 'new' ? 'border-primary-500 bg-primary-50 dark:border-primary-500 dark:bg-primary-900/30' : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700' }}">
                                            <input type="radio" wire:model.live="complaintQuestionMode" value="new" class="mt-1 text-primary-600 focus:ring-primary-500 dark:bg-gray-900 dark:border-gray-700">
                                            <span>
                                                <span class="block text-sm font-bold text-gray-900 dark:text-white">Buat Pertanyaan Baru</span>
                                                <span class="block text-xs text-gray-500 dark:text-gray-400 mt-1">Bisa dibuat lebih dari satu.</span>
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                @php
                                    $selectedQuestionOrders = array_map('intval', $complaintQuestionOrders ?? []);
                                    $selectedComplaintQuestions = $complaintComponent->categoryQuestions
                                        ->filter(fn ($question) => in_array((int) $question->order, $selectedQuestionOrders, true))
                                        ->sortBy('order');
                                @endphp
                                <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 dark:border-blue-800 dark:bg-blue-900/20">
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="font-bold text-blue-900 dark:text-blue-100">Pertanyaan yang Dipakai Keluhan Ini</p>
                                        <span class="rounded bg-white px-2 py-0.5 text-xs font-bold text-blue-700 dark:bg-blue-900/40 dark:text-blue-200">{{ $selectedComplaintQuestions->count() }} pertanyaan</span>
                                    </div>
                                    <div class="mt-3 space-y-2">
                                        @forelse($selectedComplaintQuestions as $question)
                                            <div class="rounded-lg border border-blue-100 bg-white p-3 dark:border-blue-800 dark:bg-gray-800">
                                                <span class="inline-flex rounded bg-gray-100 px-2 py-0.5 text-[11px] font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-300">Urutan {{ $question->order }}</span>
                                                <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $question->question }}</p>
                                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Membuktikan: {{ $question->symptom->name ?? '-' }}</p>
                                                <div class="mt-2 flex flex-wrap gap-1">
                                                    <span class="rounded bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">Bobot {{ $question->question_weight ?? 60 }}</span>
                                                    @if($question->expected_answer)
                                                        <span class="rounded bg-primary-50 px-2 py-0.5 text-[10px] font-bold text-primary-700 dark:bg-primary-900/30 dark:text-primary-300">Tombol: {{ strtoupper($question->expected_answer) }}</span>
                                                    @endif
                                                    @if($question->positive_route)
                                                        <span class="rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">Ya: {{ $question->positive_route }}</span>
                                                    @endif
                                                    @if($question->negative_route)
                                                        <span class="rounded bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">Tidak: {{ $question->negative_route }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @empty
                                            <p class="text-sm text-blue-800 dark:text-blue-200">Belum ada pertanyaan dipilih. Pilih dari pertanyaan relevan atau buat pertanyaan baru.</p>
                                        @endforelse
                                    </div>
                                </div>

                                @if($complaintQuestionMode === 'existing')
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Pertanyaan Relevan</label>
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Centang pertanyaan yang harus muncul setelah pelanggan memilih keluhan ini. Boleh lebih dari satu.</p>
                                        <div class="mt-2 max-h-64 overflow-y-auto rounded-xl border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-700/40">
                                            @forelse($complaintComponent->categoryQuestions->sortBy('order') as $question)
                                                <label class="mb-2 flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition last:mb-0 {{ in_array((int) $question->order, $selectedQuestionOrders, true) ? 'border-emerald-400 bg-emerald-50 dark:border-emerald-500 dark:bg-emerald-900/30' : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700' }}">
                                                    <input type="checkbox" wire:model.live="complaintQuestionOrders" value="{{ (int) $question->order }}" class="mt-1 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 dark:border-gray-600 dark:bg-gray-900">
                                                    <span class="min-w-0">
                                                        <span class="inline-flex rounded bg-gray-100 px-2 py-0.5 text-[11px] font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-300">Urutan {{ $question->order }}</span>
                                                        <span class="mt-1 block text-sm font-semibold leading-5 text-gray-900 dark:text-white">{{ $question->question }}</span>
                                                        <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">Membuktikan: {{ $question->symptom->name ?? '-' }}</span>
                                                        <span class="mt-2 flex flex-wrap gap-1">
                                                            <span class="rounded bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">Bobot {{ $question->question_weight ?? 60 }}</span>
                                                            @if($question->expected_answer)
                                                                <span class="rounded bg-primary-50 px-2 py-0.5 text-[10px] font-bold text-primary-700 dark:bg-primary-900/30 dark:text-primary-300">Tombol: {{ strtoupper($question->expected_answer) }}</span>
                                                            @endif
                                                            @if($question->positive_route)
                                                                <span class="rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">Ya: {{ $question->positive_route }}</span>
                                                            @endif
                                                            @if($question->negative_route)
                                                                <span class="rounded bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">Tidak: {{ $question->negative_route }}</span>
                                                            @endif
                                                        </span>
                                                    </span>
                                                </label>
                                            @empty
                                                <div class="rounded-lg border border-dashed border-gray-300 bg-white p-4 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                                    Belum ada pertanyaan di komponen ini. Pilih mode Buat Pertanyaan Baru.
                                                </div>
                                            @endforelse
                                        </div>
                                        @error('complaintQuestionOrders') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                        @error('complaintQuestionOrders.*') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                    </div>
                                @else
                                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-800 dark:bg-emerald-900/20">
                                        <p class="font-bold text-emerald-900 dark:text-emerald-100">Buat Pertanyaan Baru</p>
                                        <p class="mt-1 text-xs text-emerald-800 dark:text-emerald-200">Setelah dibuat, pertanyaan otomatis masuk ke daftar pertanyaan relevan keluhan ini. Ulangi jika keluhan perlu beberapa pertanyaan.</p>

                                        <div class="mt-4 space-y-4">
                                            <div>
                                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Pertanyaan ke Pelanggan</label>
                                                <textarea wire:model="newQuestionText" rows="2" placeholder="Contoh: Apakah layar masih terlihat samar jika disinari senter?" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm"></textarea>
                                                @error('newQuestionText') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                            </div>

                                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                                <div>
                                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Jawaban Ya Membuktikan Gejala</label>
                                                    <select wire:model="newQuestionSymptomId" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                                        <option value="">Pilih gejala</option>
                                                        @foreach($complaintComponent->symptoms as $symptom)
                                                            <option value="{{ $symptom->id }}">{{ $symptom->name }} ({{ $symptom->code }})</option>
                                                        @endforeach
                                                    </select>
                                                    @error('newQuestionSymptomId') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                                </div>

                                                <div>
                                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Arahkan ke Hasil Diagnosis</label>
                                                    <select wire:model="newQuestionDiseaseId" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                                        <option value="">Opsional</option>
                                                        @foreach($complaintComponent->diseases as $disease)
                                                            <option value="{{ $disease->id }}">{{ $disease->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Jika dipilih, gejala otomatis dihubungkan ke hasil diagnosis ini.</p>
                                                    @error('newQuestionDiseaseId') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                                <div>
                                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Jawaban Positif</label>
                                                    <input type="text" wire:model="newQuestionExpectedKeyword" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Untuk tombol Ya/Tidak biasanya cukup: ya,iya,ada,benar</p>
                                                    @error('newQuestionExpectedKeyword') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                                </div>

                                                <div>
                                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Tombol Pembukti</label>
                                                    <select wire:model="newQuestionExpectedAnswer" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                                        <option value="">Otomatis</option>
                                                        <option value="ya">Ya</option>
                                                        <option value="tidak">Tidak</option>
                                                    </select>
                                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Pilih Tidak untuk pertanyaan seperti “sudah pernah diganti?”.</p>
                                                    @error('newQuestionExpectedAnswer') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                                </div>

                                                <div>
                                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Kekuatan Gejala</label>
                                                    <select wire:model="newQuestionCf" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                                        <option value="0.4">Rendah (40%)</option>
                                                        <option value="0.6">Cukup (60%)</option>
                                                        <option value="0.8">Kuat (80%)</option>
                                                        <option value="1.0">Pasti (100%)</option>
                                                    </select>
                                                    @error('newQuestionCf') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                                <div>
                                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Bobot Pertanyaan</label>
                                                    <input type="number" min="1" max="100" wire:model="newQuestionWeight" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Pertanyaan kunci isi 80-100.</p>
                                                    @error('newQuestionWeight') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Jalur Jika Positif</label>
                                                    <input type="text" wire:model="newQuestionPositiveRoute" placeholder="internal_display" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Contoh: panel_lcd, backlight.</p>
                                                    @error('newQuestionPositiveRoute') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Jalur Jika Negatif</label>
                                                    <input type="text" wire:model="newQuestionNegativeRoute" placeholder="physical_damage_rejected" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Fokus pindah, tapi masih satu kategori.</p>
                                                    @error('newQuestionNegativeRoute') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Ditolak Jika Negatif</label>
                                                    <select wire:model="newQuestionNegativeSymptomId" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                                        <option value="">Sama dengan gejala tujuan</option>
                                                        @foreach($complaintComponent->symptoms as $symptom)
                                                            <option value="{{ $symptom->id }}">{{ $symptom->name }} ({{ $symptom->code }})</option>
                                                        @endforeach
                                                    </select>
                                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Jawaban Tidak akan menolak gejala ini.</p>
                                                    @error('newQuestionNegativeSymptomId') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                                </div>
                                                <div class="xl:col-span-2">
                                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Tag Jalur Pertanyaan</label>
                                                    <input type="text" wire:model="newQuestionBranchTags" placeholder="internal_display, backlight, panel_lcd" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Dipakai engine untuk memilih pertanyaan yang paling nyambung.</p>
                                                    @error('newQuestionBranchTags') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                                </div>
                                            </div>

                                            <button type="button" wire:click="saveComplaintQuestion" class="w-full rounded-xl px-5 py-3 text-sm font-bold text-white shadow-md transition hover:shadow-lg" style="background-color:#059669;color:#ffffff;">
                                                Simpan Pertanyaan Baru
                                            </button>
                                            <p class="text-xs text-emerald-800 dark:text-emerald-200">Jika ini keluhan baru, klik Simpan Keluhan setelah selesai menambah pertanyaan agar daftar pertanyaan tersimpan ke keluhan.</p>
                                        </div>
                                    </div>
                                @endif

                                @if(!empty($complaintSymptomCodes))
                                    <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-700 p-3">
                                        <p class="mb-2 text-xs font-bold text-gray-600 dark:text-gray-300">Gejala terpilih</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($complaintSymptomCodes as $code)
                                                <span class="rounded bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 px-2 py-0.5 text-[11px] font-semibold">{{ $code }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <div class="flex flex-col gap-3 border-t border-gray-200 pt-4 dark:border-gray-700 sm:flex-row">
                                    <button type="submit" class="w-full rounded-xl bg-primary-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-700">
                                        {{ $isEditComplaint ? 'Simpan Perubahan' : 'Tambah Keluhan' }}
                                    </button>
                                    <button type="button" wire:click="closeComplaintModal" class="w-full rounded-xl border border-gray-300 dark:border-gray-600 px-5 py-2.5 text-sm font-bold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                                        Selesai
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Loop through Device Components -->
                @forelse($components as $component)
                @php
                    $complaintCount = is_array($component->problems_data) ? count($component->problems_data) : 0;
                @endphp
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg border border-gray-100 dark:border-gray-700 flex flex-col hover:shadow-md transition">
                    <div class="p-6 flex-1 flex flex-col">
                        <div class="flex items-start justify-between mb-4">
                            <div class="text-4xl px-2 py-1 bg-blue-50 dark:bg-blue-900/30 rounded shadow-inner">
                                {!! $component->icon ?: '🔧' !!}
                            </div>
                            <div>
                                <button wire:click="toggleStatus({{ $component->id }})" class="text-xs font-bold px-2 py-1 rounded {{ $component->is_active ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                                    {{ $component->is_active ? 'Aktif' : 'Non-Aktif' }}
                                </button>
                            </div>
                        </div>

                        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2 truncate">{{ $component->name }}</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 flex-grow mb-4">{{ \Illuminate\Support\Str::limit($component->description, 100) }}</p>
                        <div class="grid grid-cols-4 gap-2 text-center text-xs mb-4">
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded px-2 py-2">
                                <span class="block font-bold text-gray-900 dark:text-white">{{ $complaintCount }}</span>
                                <span class="text-gray-500 dark:text-gray-400">Keluhan</span>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded px-2 py-2">
                                <span class="block font-bold text-gray-900 dark:text-white">{{ $component->diseases_count }}</span>
                                <span class="text-gray-500 dark:text-gray-400">Kerusakan</span>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded px-2 py-2">
                                <span class="block font-bold text-gray-900 dark:text-white">{{ $component->symptoms_count }}</span>
                                <span class="text-gray-500 dark:text-gray-400">Gejala</span>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded px-2 py-2">
                                <span class="block font-bold text-gray-900 dark:text-white">{{ $component->category_questions_count }}</span>
                                <span class="text-gray-500 dark:text-gray-400">Tanya</span>
                            </div>
                        </div>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mb-4">Kategori engine: {{ $component->engine_category ?: '-' }}</p>

                        <div class="border-t border-gray-200 dark:border-gray-700 mt-auto pt-4 flex justify-between gap-3">
                            <div class="flex flex-col gap-2">
                                <button wire:click="openComplaintManager({{ $component->id }})" class="text-left text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-800 dark:hover:text-emerald-300">
                                    Atur Keluhan Pelanggan &rarr;
                                </button>
                                <a href="{{ route('expert-system.diseases', $component->id) }}" class="text-sm font-semibold text-primary-600 dark:text-primary-400 hover:text-primary-800 dark:hover:text-primary-300">
                                    Atur Hasil Diagnosis &rarr;
                                </a>
                            </div>
                            <div class="flex gap-4">
                                <button wire:click="edit({{ $component->id }})" class="text-gray-400 hover:text-blue-500 dark:hover:text-blue-400">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                </button>
                                <button wire:click="delete({{ $component->id }})" data-confirm="Jika tidak ada kerusakan, gejala dan pertanyaan hanya akan dilepas dari komponen ini. Lanjutkan?" data-confirm-title="Hapus komponen?" data-confirm-label="Hapus komponen" class="text-gray-400 hover:text-red-500 dark:hover:text-red-400" title="Hapus komponen">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-span-full py-12 text-center bg-white dark:bg-gray-800 rounded-lg border border-dashed border-gray-300 dark:border-gray-700">
                    <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">Belum Ada Komponen</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Tambahkan komponen menu masalah (Contoh: Layar, Baterai, Jaringan).</p>
                </div>
                @endforelse
            </div>
            @endif
        </div>
    </div>

    <!-- Modal Tambah/Edit -->
    @if($showModal)
    <div class="fixed z-50 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div class="fixed inset-0 bg-gray-900 bg-opacity-50 transition-opacity" aria-hidden="true" wire:click="closeModal"></div>

            <div class="relative inline-block bg-white dark:bg-gray-800 rounded-2xl p-6 text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-lg w-full">
                <div class="sm:flex sm:items-start">
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white" id="modal-title">
                            {{ $isEdit ? 'Edit Komponen' : 'Tambah Komponen Baru' }}
                        </h3>
                        <div class="mt-2">
                            <form wire:submit.prevent="save">
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nama (Misal: Layar / Keyboard)</label>
                                    <input type="text" wire:model="name" class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-md">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Komponen adalah bagian perangkat yang dipilih pelanggan, misalnya Layar, Baterai, Keyboard, atau Software.</p>
                                    @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Ikon (Emoji 💻 atau kode SVG)</label>
                                    <input type="text" wire:model="icon" class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-md">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Ikon yang tampil di kartu komponen agar menu lebih mudah dikenali.</p>
                                </div>
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Deskripsi (Sub-text)</label>
                                    <textarea wire:model="description" rows="3" placeholder="Contoh: Blank, bergaris, pecah, berkedip" class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-md"></textarea>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Ringkasan keluhan yang termasuk dalam komponen ini dan tampil sebagai subteks.</p>
                                </div>
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Kategori Engine Diagnosis</label>
                                    <input type="text" wire:model="engine_category" placeholder="Contoh: Display, Power, Keyboard" class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-md">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Kode kategori internal untuk menghubungkan komponen, gejala, pertanyaan, rule, dan alur diagnosis.</p>
                                    @error('engine_category') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div class="mt-8 flex flex-col sm:flex-row gap-3 pt-5 border-t border-gray-200 dark:border-gray-700">
                                    <button type="submit" class="w-full sm:w-1/2 flex justify-center items-center rounded-xl border border-transparent shadow-md hover:shadow-lg px-6 py-3 bg-primary-600 text-base font-bold text-white hover:bg-primary-700 transition-all sm:order-2">
                                        Simpan
                                    </button>
                                    <button type="button" wire:click="closeModal" class="w-full sm:w-1/2 flex justify-center items-center rounded-xl border border-gray-300 dark:border-gray-600 shadow-sm px-6 py-3 bg-white dark:bg-gray-800 text-base font-bold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-all sm:order-1">
                                        Batal
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

