<div>
    <x-slot name="header">
        <div class="flex items-start gap-3 min-w-0">
            <a href="{{ route('expert-system.diseases', $disease->device_component_id) }}" class="flex h-10 w-10 flex-shrink-0 items-center justify-center text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 bg-white dark:bg-gray-800 rounded-full shadow-sm border border-gray-200 dark:border-gray-700 transition">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <h2 class="truncate text-xl font-bold text-gray-900 dark:text-white leading-snug">Rule Diagnosis: {{ $disease->name }}</h2>
                <p class="truncate text-xs text-gray-500 dark:text-gray-400 leading-5">Atur gejala teknis dan pertanyaan yang membuktikan hasil diagnosis ini.</p>
                <div class="mt-1.5 flex flex-wrap gap-2 text-[11px] leading-none">
                    <span class="px-2 py-1 rounded bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">Unit: {{ $disease->deviceType->name ?? $disease->device_type }}</span>
                    <span class="px-2 py-1 rounded bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">Komponen: {{ $disease->component->name ?? '-' }}</span>
                    <span class="px-2 py-1 rounded bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">Kategori engine: {{ $disease->component->engine_category ?? $disease->category }}</span>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <div class="flex justify-end mb-4">
                <button wire:click="openModal" class="bg-gradient-to-r from-primary-600 to-primary-800 text-white px-5 py-2.5 rounded-xl font-bold flex items-center gap-2 shadow hover:shadow-lg transition duration-200">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Tambah / Hubungkan Gejala
                </button>
            </div>
            @if (session()->has('message'))
                <x-flash-alert type="success" :message="session('message')" />
            @endif
            @if (session()->has('error'))
                <x-flash-alert type="error" :message="session('error')" />
            @endif

            <div class="mb-6 rounded-xl border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-900/20 p-4">
                <p class="font-bold text-blue-900 dark:text-blue-100">Alur pelanggan</p>
                <div class="mt-3 grid grid-cols-1 sm:grid-cols-5 gap-2 text-sm">
                    <div class="rounded-lg bg-white dark:bg-gray-800 px-3 py-2 border border-blue-100 dark:border-blue-800">1. Pilih perangkat</div>
                    <div class="rounded-lg bg-white dark:bg-gray-800 px-3 py-2 border border-blue-100 dark:border-blue-800">2. Pilih komponen</div>
                    <div class="rounded-lg bg-white dark:bg-gray-800 px-3 py-2 border border-blue-100 dark:border-blue-800">3. Pilih keluhan</div>
                    <div class="rounded-lg bg-white dark:bg-gray-800 px-3 py-2 border border-blue-100 dark:border-blue-800">4. Jawab pertanyaan</div>
                    <div class="rounded-lg bg-white dark:bg-gray-800 px-3 py-2 border border-blue-100 dark:border-blue-800">5. Lihat hasil</div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-lg border border-gray-200 dark:border-gray-700">
                <div class="px-4 py-5 sm:px-6 bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg leading-6 font-semibold text-gray-900 dark:text-white">
                        1. Gejala Teknis Pendukung
                    </h3>
                    <p class="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">
                        Ciri teknis yang mendukung hasil diagnosis "{{ $disease->name }}". Gejala bisa dibuat baru atau dihubungkan dari gejala yang sudah ada.
                    </p>
                </div>

                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($relatedSymptoms as $symptom)
                        @php
                            $cfValue = (float) data_get($symptom, 'pivot.cf_value', 0.8);
                            $cfColor = $cfValue >= 0.8 ? 'green' : ($cfValue >= 0.5 ? 'yellow' : 'red');
                        @endphp
                        <li class="px-4 py-4 sm:px-6 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                            <div class="flex items-start gap-4 flex-1">
                                <div class="bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400 p-2 rounded-full mt-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $symptom->name }}</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">{{ $symptom->code }} - {{ $symptom->category }}</p>
                                    <div class="mt-2 text-xs font-semibold px-2 py-1 bg-{{ $cfColor }}-100 dark:bg-{{ $cfColor }}-900/30 text-{{ $cfColor }}-800 dark:text-{{ $cfColor }}-400 rounded inline-block">
                                        Kemungkinan Benar (CF) : {{ $cfValue * 100 }}%
                                    </div>
                                </div>
                            </div>
                            <div class="ml-4">
                                <button wire:click="detachSymptom({{ $symptom->id }})" data-confirm="Gejala ini hanya dilepas dari kerusakan, bukan dihapus dari database. Lanjutkan?" data-confirm-title="Lepas gejala?" data-confirm-label="Lepas gejala" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 bg-red-50 dark:bg-red-900/30 hover:bg-red-100 dark:hover:bg-red-900/50 px-3 py-1 rounded text-sm font-medium transition border border-transparent dark:border-red-800/50">
                                    Lepas
                                </button>
                            </div>
                        </li>
                    @empty
                        <li class="px-4 py-8 text-center bg-gray-50 dark:bg-gray-800">
                            <span class="text-gray-500 dark:text-gray-400 font-medium">Kosong. Tambahkan gejala pertama untuk kerusakan ini.</span>
                        </li>
                    @endforelse
                </ul>
            </div>

            <div class="mt-6 bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-lg border border-gray-200 dark:border-gray-700">
                <div class="px-4 py-5 sm:px-6 bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg leading-6 font-semibold text-gray-900 dark:text-white">
                        2. Pertanyaan Diagnosis Pelanggan
                    </h3>
                    <div class="mt-1 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <p class="max-w-3xl text-sm text-gray-500 dark:text-gray-400">
                            Bank pertanyaan yang bisa dipilih sistem setelah pelanggan memilih keluhan. Buat sebanyak yang diperlukan agar sistem punya pilihan pertanyaan yang relevan.
                        </p>
                        <span class="inline-flex w-fit rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 px-3 py-1 text-xs font-bold text-gray-700 dark:text-gray-300">
                            {{ $categoryQuestions->count() }} pertanyaan
                        </span>
                    </div>
                </div>

                <div class="p-4 sm:p-6 border-b border-gray-200 dark:border-gray-700">
                    @if($relatedSymptoms->isEmpty())
                        <div class="rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 p-4 text-sm text-amber-800 dark:text-amber-200">
                            Tambahkan minimal satu gejala dulu sebelum membuat pertanyaan diagnosis.
                        </div>
                    @else
                    <form wire:submit.prevent="saveDiagnosisQuestion" class="space-y-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Pertanyaan untuk Pelanggan</label>
                            <textarea wire:model="diagnosis_question" rows="4" placeholder="Contoh: Apakah layar tetap tidak merespon saat disentuh di semua bagian?" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Kalimat ini yang muncul di halaman diagnosis pelanggan.</p>
                            @error('diagnosis_question') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Jawaban Cocok Membuktikan</label>
                                <select wire:model="diagnosis_question_symptom_id" class="mt-1 block w-full rounded-md border-gray-300 py-2 pl-3 pr-10 text-base shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <option value="">Pilih gejala</option>
                                    @foreach($relatedSymptoms as $symptom)
                                        <option value="{{ $symptom->id }}">{{ $symptom->name }} ({{ $symptom->code }})</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Gejala ini ditambah kalau tombol/jawaban pembukti cocok.</p>
                                @error('diagnosis_question_symptom_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Tombol Pembukti</label>
                                <select wire:model="diagnosis_expected_answer" class="mt-1 block w-full rounded-md border-gray-300 py-2 pl-3 pr-10 text-base shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <option value="">Otomatis</option>
                                    <option value="ya">Ya</option>
                                    <option value="tidak">Tidak</option>
                                </select>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Pilih Tidak untuk pertanyaan kebalik.</p>
                                @error('diagnosis_expected_answer') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Kata Jawaban Positif</label>
                                <input type="text" wire:model="diagnosis_expected_keyword" placeholder="ya,iya,ada,benar" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Dipakai untuk jawaban teks/custom.</p>
                                @error('diagnosis_expected_keyword') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-700/30">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Bobot</label>
                                    <input type="number" min="1" max="100" wire:model="diagnosis_question_weight" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Makin besar, makin dulu ditanya.</p>
                                    @error('diagnosis_question_weight') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Urutan</label>
                                    <input type="number" min="1" max="999" wire:model="diagnosis_question_order" placeholder="Auto" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Dipakai saat bobot seri.</p>
                                    @error('diagnosis_question_order') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Jalur Jika Positif</label>
                                    <input type="text" wire:model="diagnosis_positive_route" placeholder="internal_display" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Contoh: backlight, panel_lcd.</p>
                                    @error('diagnosis_positive_route') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Jalur Jika Negatif</label>
                                    <input type="text" wire:model="diagnosis_negative_route" placeholder="physical_damage_rejected" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Sistem pindah fokus, tetap di kategori ini.</p>
                                    @error('diagnosis_negative_route') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Ditolak Jika Negatif</label>
                                    <select wire:model="diagnosis_negative_symptom_id" class="mt-1 block w-full rounded-md border-gray-300 py-2 pl-3 pr-10 text-base shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="">Sama dengan gejala tujuan</option>
                                        @foreach($relatedSymptoms as $symptom)
                                            <option value="{{ $symptom->id }}">{{ $symptom->name }} ({{ $symptom->code }})</option>
                                        @endforeach
                                    </select>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Jawaban Tidak akan menolak gejala ini.</p>
                                    @error('diagnosis_negative_symptom_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div class="lg:col-span-2">
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Tag Jalur Pertanyaan</label>
                                    <input type="text" wire:model="diagnosis_branch_tags" placeholder="internal_display, backlight, panel_lcd" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Dipakai engine untuk memilih pertanyaan yang nyambung dengan jawaban sebelumnya.</p>
                                    @error('diagnosis_branch_tags') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div class="flex items-end">
                                    <button type="submit" class="w-full inline-flex min-h-[42px] justify-center items-center rounded-xl border border-transparent px-5 py-2.5 bg-primary-600 text-sm font-bold text-white shadow-sm hover:bg-primary-700 transition">
                                        Simpan Pertanyaan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-600 dark:text-gray-400">
                        <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-700/50 text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">Urutan</th>
                                <th class="px-4 py-3">Pertanyaan</th>
                                <th class="px-4 py-3">Gejala Tujuan</th>
                                <th class="px-4 py-3">Jawaban Positif</th>
                                <th class="px-4 py-3">Bobot / Jalur</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse($categoryQuestions as $question)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ $question->order }}</td>
                                    <td class="px-4 py-3 text-gray-900 dark:text-white">{{ $question->question }}</td>
                                    <td class="px-4 py-3">
                                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $question->symptom->name ?? '-' }}</span>
                                        @if($question->symptom)
                                            <span class="block text-xs text-gray-400">{{ $question->symptom->code }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400">
                                        @if($question->expected_answer)
                                            <span class="mb-1 inline-flex rounded bg-primary-50 dark:bg-primary-900/30 px-2 py-1 font-semibold text-primary-700 dark:text-primary-300">Tombol: {{ strtoupper($question->expected_answer) }}</span>
                                        @endif
                                        <span class="block">{{ $question->expected_keyword ?: '-' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400">
                                        <div class="flex flex-wrap gap-1.5">
                                            <span class="rounded bg-blue-50 dark:bg-blue-900/30 px-2 py-1 font-semibold text-blue-700 dark:text-blue-300">Bobot {{ $question->question_weight ?? 60 }}</span>
                                            @if($question->positive_route)
                                                <span class="rounded bg-emerald-50 dark:bg-emerald-900/30 px-2 py-1 font-semibold text-emerald-700 dark:text-emerald-300">Ya: {{ $question->positive_route }}</span>
                                            @endif
                                            @if($question->negative_route)
                                                <span class="rounded bg-amber-50 dark:bg-amber-900/30 px-2 py-1 font-semibold text-amber-700 dark:text-amber-300">Tidak: {{ $question->negative_route }}</span>
                                            @endif
                                            @if($question->negativeSymptom)
                                                <span class="rounded bg-red-50 dark:bg-red-900/30 px-2 py-1 font-semibold text-red-700 dark:text-red-300">Tolak: {{ $question->negativeSymptom->code }}</span>
                                            @endif
                                            @foreach(($question->branch_tags ?? []) as $tag)
                                                <span class="rounded bg-gray-100 dark:bg-gray-700 px-2 py-1 font-semibold text-gray-600 dark:text-gray-300">{{ $tag }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button type="button" wire:click="deleteDiagnosisQuestion({{ $question->id }})" data-confirm="Pertanyaan ini tidak akan muncul lagi di alur diagnosis pelanggan. Lanjutkan?" data-confirm-title="Hapus pertanyaan diagnosis?" data-confirm-label="Hapus pertanyaan" class="text-red-600 dark:text-red-400 hover:text-red-800 dark:hover:text-red-300 font-semibold">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                        Belum ada pertanyaan diagnosis. Tambahkan minimal satu agar pelanggan mendapat alur tanya jawab.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Form Tambah Gejala -->
    @if($showModal)
    <div class="fixed z-50 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div class="fixed inset-0 bg-gray-900 bg-opacity-50 transition-opacity" aria-hidden="true" wire:click="closeModal"></div>

            <div class="relative inline-block bg-white dark:bg-gray-800 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-4xl sm:w-full">
                <div class="bg-gray-50 dark:bg-gray-700 px-6 py-4 border-b border-gray-200 dark:border-gray-600">
                    <h3 class="text-lg leading-6 font-bold text-gray-900 dark:text-white" id="modal-title">Tambah / Hubungkan Gejala</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Gejala adalah ciri yang mendukung hasil diagnosis <b class="dark:text-gray-300">{{ $disease->name }}</b>.</p>
                </div>

                <div class="bg-white dark:bg-gray-800">
                    <form wire:submit.prevent="save">
                        <div class="px-6 pt-5 pb-6 space-y-6">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer transition {{ !$isExistingSymptom ? 'border-primary-500 bg-primary-50 dark:border-primary-500 dark:bg-primary-900/30' : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700/60' }}">
                                    <input type="radio" wire:model.live="isExistingSymptom" value="0" class="mt-1 text-primary-600 focus:ring-primary-500 dark:bg-gray-900 dark:border-gray-700">
                                    <span>
                                        <span class="block text-sm font-bold text-gray-900 dark:text-white">Buat gejala baru</span>
                                        <span class="block text-xs text-gray-500 dark:text-gray-400 mt-1">Untuk ciri kerusakan yang belum ada di database.</span>
                                    </span>
                                </label>
                                <label class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer transition {{ $isExistingSymptom ? 'border-primary-500 bg-primary-50 dark:border-primary-500 dark:bg-primary-900/30' : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700/60' }}">
                                    <input type="radio" wire:model.live="isExistingSymptom" value="1" class="mt-1 text-primary-600 focus:ring-primary-500 dark:bg-gray-900 dark:border-gray-700">
                                    <span>
                                        <span class="block text-sm font-bold text-gray-900 dark:text-white">Pakai gejala lama</span>
                                        <span class="block text-xs text-gray-500 dark:text-gray-400 mt-1">Untuk menghubungkan gejala yang sudah pernah dibuat.</span>
                                    </span>
                                </label>
                            </div>

                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-100">
                                <p class="font-bold">Langkah ini hanya untuk gejala</p>
                                <p class="mt-1 text-xs leading-relaxed text-emerald-800 dark:text-emerald-200">
                                    Setelah gejala disimpan, buat pertanyaan pelanggan di bagian Pertanyaan Diagnosis. Pertanyaan tidak dicampur di form ini.
                                </p>
                            </div>

                            @if($isExistingSymptom)
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Cari Gejala</label>
                                        <input type="search" wire:model.live.debounce.300ms="symptomSearch" placeholder="Ketik nama, kode, atau kategori gejala..." class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-md">
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Gunakan search agar tidak perlu scroll daftar panjang.</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Pilih Gejala</label>
                                        <select wire:model.live="existingSymptomId" size="6" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm rounded-md">
                                            <option value="">-- Pilih Gejala --</option>
                                            @foreach($filteredSymptoms as $sym)
                                                <option value="{{ $sym->id }}">{{ $sym->name }} ({{ $sym->code }})</option>
                                            @endforeach
                                        </select>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $filteredSymptoms->count() }} gejala ditampilkan</p>
                                        @error('existingSymptomId') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Nama Gejala</label>
                                        <input type="text" wire:model="name" placeholder="Contoh: Layar bergaris horizontal" class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-md">
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Ciri kerusakan singkat yang mudah dikenali admin dan sistem.</p>
                                        @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Sinonim / Kata Kunci Gejala</label>
                                    <input type="text" wire:model="keywords" placeholder="Contoh: bergaris, garis horizontal, layar belang" class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-md">
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Pisahkan koma. Ini sinonim gejala teknis, bukan menu keluhan pelanggan.</p>
                                        @error('keywords') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <input type="hidden" wire:model="follow_up_question">
                                </div>
                            @endif

                            <div class="border-t dark:border-gray-700 pt-5">
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Tingkat Keyakinan Gejala</label>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">Pilih seberapa kuat gejala ini mengarah ke kerusakan <b>{{ $disease->name }}</b>.</p>

                                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                                    <label class="flex items-center gap-2 p-3 border dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition {{ $cf_value == '0.4' ? 'border-primary-500 bg-primary-50 dark:border-primary-500 dark:bg-primary-900/30' : '' }}">
                                        <input type="radio" wire:model.live="cf_value" value="0.4" class="text-primary-600 focus:ring-primary-500 dark:bg-gray-900 dark:border-gray-700">
                                        <span class="text-sm dark:text-gray-300">Rendah (40%)</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-3 border dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition {{ $cf_value == '0.6' ? 'border-primary-500 bg-primary-50 dark:border-primary-500 dark:bg-primary-900/30' : '' }}">
                                        <input type="radio" wire:model.live="cf_value" value="0.6" class="text-primary-600 focus:ring-primary-500 dark:bg-gray-900 dark:border-gray-700">
                                        <span class="text-sm dark:text-gray-300">Cukup (60%)</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-3 border dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition {{ $cf_value == '0.8' ? 'border-primary-500 bg-primary-50 dark:border-primary-500 dark:bg-primary-900/30' : '' }}">
                                        <input type="radio" wire:model.live="cf_value" value="0.8" class="text-primary-600 focus:ring-primary-500 dark:bg-gray-900 dark:border-gray-700">
                                        <span class="text-sm dark:text-gray-300">Kuat (80%)</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-3 border dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition {{ $cf_value == '1.0' ? 'border-primary-500 bg-primary-50 dark:border-primary-500 dark:bg-primary-900/30' : '' }}">
                                        <input type="radio" wire:model.live="cf_value" value="1.0" class="text-primary-600 focus:ring-primary-500 dark:bg-gray-900 dark:border-gray-700">
                                        <span class="text-sm dark:text-gray-300">Pasti (100%)</span>
                                    </label>
                                </div>
                                @error('cf_value') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3 pt-5 border-t border-gray-200 dark:border-gray-700 pb-5 px-6">
                            <button type="submit" class="w-full sm:w-1/2 flex justify-center items-center rounded-xl border border-transparent shadow-md hover:shadow-lg px-6 py-3 bg-primary-600 text-base font-bold text-white hover:bg-primary-700 transition-all sm:order-2">
                                Simpan Gejala
                            </button>
                            <button type="button" wire:click="closeModal" class="w-full sm:w-1/2 flex justify-center items-center rounded-xl border border-gray-300 dark:border-gray-600 shadow-sm px-6 py-3 bg-white dark:bg-gray-700 text-base font-bold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 transition-all sm:order-1">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

