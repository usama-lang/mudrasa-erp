@section('title', __('Home') . ' | ' . config('app.name'))

@php
    // Madrasa details from Settings → General / Contact.
    $infoCards = array_values(array_filter([
        ['value' => config('settings.app_name') ?: config('app.name'), 'label' => config('settings.site_tagline') ?: __('Madrasa'), 'icon' => 'mdi:mosque', 'tint' => 'bg-slate-100 text-slate-700', 'labelClass' => 'text-gray-600'],
        ['value' => config('settings.contact_address'), 'label' => __('Address'), 'icon' => 'lucide:map-pin', 'tint' => 'bg-amber-100 text-amber-600', 'labelClass' => 'text-amber-600'],
        ['value' => config('settings.contact_phone'), 'label' => __('Phone'), 'icon' => 'lucide:phone', 'tint' => 'bg-violet-100 text-violet-700', 'labelClass' => 'text-violet-700', 'ltr' => true],
        ['value' => config('settings.contact_email'), 'label' => __('Email'), 'icon' => 'lucide:mail', 'tint' => 'bg-teal-100 text-teal-700', 'labelClass' => 'text-teal-700', 'ltr' => true],
    ], fn ($c) => filled($c['value'])));

    $tilePalette = ['tile-amber', 'tile-sky', 'tile-rose', 'tile-violet', 'tile-white', 'tile-teal', 'tile-lime'];
@endphp

<x-layouts.backend-layout>
    <div class="flex flex-col gap-4">
        {{-- Title + dates --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                {{ __('Hi :name', ['name' => auth()->user()->full_name]) }}
            </h1>
            <div class="info-card px-3 py-1 text-center text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                <div>{{ $dates['gregorian'] }}</div>
                @if ($dates['hijri'])
                    <div class="font-semibold text-gray-900 dark:text-white">{{ $dates['hijri'] }}</div>
                @endif
            </div>
        </div>

        {{-- Madrasa details --}}
        @if (count($infoCards) > 1)
            <section aria-label="{{ __('Profile') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($infoCards as $card)
                    <div class="info-card flex flex-col gap-2 p-4">
                        <span class="flex size-11 items-center justify-center rounded-full {{ $card['tint'] }}">
                            <iconify-icon icon="{{ $card['icon'] }}" width="22" height="22" aria-hidden="true"></iconify-icon>
                        </span>
                        <span class="text-lg font-semibold leading-relaxed text-gray-900 dark:text-white {{ ! empty($card['ltr']) ? 'ltr' : '' }}">{{ $card['value'] }}</span>
                        <span class="text-xs {{ $card['labelClass'] }}">{{ $card['label'] }}</span>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- Stat cards from modules --}}
        @if (! empty($stats))
            <section aria-label="{{ __('Statistics') }}" class="grid grid-cols-2 gap-4 md:grid-cols-4">
                @foreach ($stats as $card)
                    @php $tag = ! empty($card['url']) ? 'a' : 'div'; @endphp
                    <{{ $tag }}
                        @if (! empty($card['url'])) href="{{ $card['url'] }}" @endif
                        class="info-card flex items-center gap-3 p-4 transition {{ ! empty($card['url']) ? 'hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900' : '' }}"
                    >
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-800 dark:bg-white/10 dark:text-white">
                            <iconify-icon icon="{{ $card['icon'] ?? 'lucide:bar-chart-3' }}" width="22" height="22" aria-hidden="true"></iconify-icon>
                        </span>
                        <span class="flex min-w-0 flex-col">
                            <span class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $card['value'] }}</span>
                            <span class="truncate text-sm text-gray-500 dark:text-gray-400">{{ $card['label'] }}</span>
                        </span>
                    </{{ $tag }}>
                @endforeach
            </section>
        @endif

        {{-- Tiles: one colour per section of work --}}
        @if (! empty($sections))
            <nav aria-label="{{ __('Quick Links') }}">
                <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($sections as $section)
                        @php $tileClass = $tilePalette[$loop->index % count($tilePalette)]; @endphp
                        @foreach ($section['tiles'] as $tile)
                            <li>
                                <a href="{{ $tile['url'] }}" title="{{ $section['title'] }}"
                                   class="tile {{ $tileClass }} flex h-full min-h-32 flex-col items-center justify-center gap-2 p-4 text-center">
                                    <iconify-icon icon="{{ $tile['icon'] }}" width="38" height="38" aria-hidden="true"></iconify-icon>
                                    <span class="text-sm font-bold">{{ $tile['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            </nav>
        @else
            <x-card>
                <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('No data found.') }}</p>
            </x-card>
        @endif

        @if (auth()->user()->isSuperadmin())
            <p class="text-xs text-gray-400">
                <a href="{{ route('admin.dashboard') }}" class="link">{{ __('Dashboard') }}</a>
            </p>
        @endif
    </div>
</x-layouts.backend-layout>
