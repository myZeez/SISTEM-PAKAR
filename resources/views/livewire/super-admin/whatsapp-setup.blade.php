<div wire:poll.5000ms="refreshStatus">

    {{-- Status Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">

        {{-- Gateway status --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0
                {{ $gatewayRunning ? 'bg-green-100 dark:bg-green-900/30' : 'bg-gray-100 dark:bg-gray-800' }}">
                <div class="w-3 h-3 rounded-full {{ $gatewayRunning ? 'bg-green-500 animate-pulse' : 'bg-gray-400' }}"></div>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wide">Gateway</p>
                <p class="text-sm font-bold {{ $gatewayRunning ? 'text-green-600 dark:text-green-400' : 'text-gray-500 dark:text-gray-400' }}">
                    {{ $gatewayRunning ? 'Berjalan' : 'Tidak Aktif' }}
                </p>
            </div>
        </div>

        {{-- Connection status --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0
                {{ $connected ? 'bg-emerald-100 dark:bg-emerald-900/30' : 'bg-amber-100 dark:bg-amber-900/30' }}">
                @if ($connected)
                    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                @else
                    <svg class="w-5 h-5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                @endif
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wide">Status WA</p>
                <p class="text-sm font-bold {{ $connected ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                    {{ $connected ? 'Terhubung' : 'Belum Scan' }}
                </p>
            </div>
        </div>

        {{-- Driver mode --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-primary-600 dark:text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wide">Mode</p>
                <p class="text-sm font-bold text-primary-600 dark:text-primary-400">Nomor WA Admin</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

        {{-- Left: Main Panel --}}
        <div class="lg:col-span-3">

            @if (!$gatewayRunning)
                {{-- Gateway not running --}}
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6">
                    <div class="flex flex-col items-center text-center py-6">
                        <div class="w-16 h-16 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center mb-4">
                            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636a9 9 0 010 12.728M15.536 8.464a5 5 0 010 7.072M6.343 6.343a9 9 0 000 12.728M9.172 9.172a5 5 0 000 7.072M12 12h.01"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Gateway Belum Aktif</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6 max-w-sm">
                            Jalankan gateway terlebih dahulu di terminal server, kemudian kembali ke halaman ini untuk scan QR.
                        </p>
                        <div class="w-full bg-gray-950 dark:bg-gray-800 rounded-xl p-4 text-left">
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-2">Jalankan perintah ini di terminal</p>
                            <code class="text-sm text-green-400 font-mono">npm run wa:gateway</code>
                        </div>
                    </div>
                </div>

            @elseif (!$connected)
                {{-- Gateway running, waiting for QR scan --}}
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6">
                    <div class="flex items-center gap-3 mb-5">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Scan QR Code</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">QR diperbarui otomatis setiap 5 detik</p>
                        </div>
                    </div>

                    <div class="flex flex-col items-center">
                        @if ($qrImage)
                            <div class="p-4 bg-white rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 inline-block mb-4">
                                <img src="{{ $qrImage }}" alt="WhatsApp QR Code" class="w-56 h-56 block">
                            </div>
                            @if ($lastQrAt)
                                <p class="text-xs text-gray-400 dark:text-gray-500 mb-4">
                                    QR dihasilkan: {{ \Carbon\Carbon::parse($lastQrAt)->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i:s') }}
                                </p>
                            @endif
                        @else
                            <div class="w-56 h-56 bg-gray-100 dark:bg-gray-800 rounded-2xl flex items-center justify-center mb-4 animate-pulse">
                                <svg class="w-10 h-10 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                                </svg>
                            </div>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Menunggu QR dari gateway...</p>
                        @endif

                        <button wire:click="refreshStatus" class="inline-flex items-center gap-2 text-sm font-medium text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            Refresh QR
                        </button>
                    </div>
                </div>

            @else
                {{-- Connected! --}}
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-emerald-200 dark:border-emerald-800 p-6">
                    <div class="flex flex-col items-center text-center py-4">
                        <div class="w-16 h-16 rounded-2xl bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center mb-4">
                            <svg class="w-8 h-8 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold text-emerald-700 dark:text-emerald-400 mb-2">WhatsApp Terhubung!</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 max-w-sm">
                            Gateway aktif. Semua pesan otomatis akan terkirim melalui nomor WA admin yang sudah terhubung.
                        </p>

                        <div class="mt-6 w-full bg-emerald-50 dark:bg-emerald-900/20 rounded-xl p-4 border border-emerald-100 dark:border-emerald-800">
                            <div class="flex items-center gap-3">
                                <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse flex-shrink-0"></div>
                                <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-400">Siap mengirim pesan WhatsApp</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Right: Instructions --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- Step by step --}}
            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Cara Setup</h3>
                <ol class="space-y-4">
                    <li class="flex gap-3">
                        <span class="flex-shrink-0 w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center
                            {{ $gatewayRunning ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-gray-100 dark:bg-gray-800 text-gray-500' }}">1</span>
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Jalankan gateway</p>
                            <code class="text-xs text-gray-500 dark:text-gray-400 font-mono">npm run wa:gateway</code>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex-shrink-0 w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center
                            {{ $connected ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : ($gatewayRunning ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' : 'bg-gray-100 dark:bg-gray-800 text-gray-500') }}">2</span>
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Scan QR di HP admin</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500">WhatsApp → Perangkat Tertaut → Tambah Perangkat</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex-shrink-0 w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center
                            {{ $connected ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-gray-100 dark:bg-gray-800 text-gray-500' }}">3</span>
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Selesai!</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500">Pesan otomatis terkirim via nomor admin</p>
                        </div>
                    </li>
                </ol>
            </div>

            {{-- Info --}}
            <div class="bg-blue-50 dark:bg-blue-900/20 rounded-2xl border border-blue-100 dark:border-blue-800 p-5">
                <div class="flex gap-3">
                    <svg class="w-5 h-5 text-blue-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-blue-700 dark:text-blue-400 mb-1">Sesi tersimpan otomatis</p>
                        <p class="text-xs text-blue-600 dark:text-blue-400 leading-relaxed">
                            Setelah scan QR, sesi disimpan di <code class="font-mono">storage/whatsapp-session/</code>.
                            Tidak perlu scan ulang selama gateway berjalan atau server tidak restart.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Config info --}}
            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Konfigurasi Aktif</h3>
                <div class="space-y-2">
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-gray-500 dark:text-gray-400">Driver</span>
                        <span class="font-mono font-semibold text-gray-900 dark:text-white">{{ config('services.whatsapp.driver', 'webjs') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-gray-500 dark:text-gray-400">Gateway URL</span>
                        <span class="font-mono font-semibold text-gray-900 dark:text-white text-right max-w-[60%] truncate">{{ config('services.whatsapp.webjs_endpoint') }}</span>
                    </div>
                </div>
            </div>

            @if ($disconnectReason)
                <div class="bg-red-50 dark:bg-red-900/20 rounded-2xl border border-red-100 dark:border-red-800 p-4">
                    <p class="text-xs font-bold text-red-700 dark:text-red-400 mb-1">Terputus</p>
                    <p class="text-xs text-red-600 dark:text-red-400 font-mono">{{ $disconnectReason }}</p>
                </div>
            @endif
        </div>
    </div>
</div>
