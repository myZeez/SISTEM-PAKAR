@props([
    'type' => 'success',
    'message' => null,
])

@php
    $styles = [
        'success' => [
            'wrap' => 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-800/70 dark:bg-emerald-900/20 dark:text-emerald-100',
            'icon' => 'bg-emerald-500 text-white',
        ],
        'error' => [
            'wrap' => 'border-red-200 bg-red-50 text-red-900 dark:border-red-800/70 dark:bg-red-900/20 dark:text-red-100',
            'icon' => 'bg-red-500 text-white',
        ],
        'warning' => [
            'wrap' => 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-800/70 dark:bg-amber-900/20 dark:text-amber-100',
            'icon' => 'bg-amber-500 text-white',
        ],
    ];

    $style = $styles[$type] ?? $styles['success'];
@endphp

<div {{ $attributes->merge(['class' => "mb-4 flex items-start gap-3 rounded-2xl border px-4 py-3 shadow-sm {$style['wrap']}"]) }} role="status">
    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl {{ $style['icon'] }}">
        @if($type === 'error')
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
            </svg>
        @else
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75 9 17.25 19.5 6.75" />
            </svg>
        @endif
    </span>
    <div class="min-w-0">
        <p class="text-sm font-bold">{{ $type === 'error' ? 'Gagal' : 'Berhasil' }}</p>
        <p class="mt-0.5 text-sm leading-5 opacity-90">{{ $message }}</p>
    </div>
</div>
