{{-- Centre of the header: madrasa name, with its address beside it on wide screens. --}}
@php
    $headerName = config('settings.app_name') ?: config('app.name');
    $headerAddress = config('settings.contact_address');
@endphp
<p class="header-info hidden md:block max-w-xl truncate text-center text-sm font-semibold">
    {{ $headerName }}
    @if ($headerAddress)
        <span class="hidden lg:inline font-normal text-gray-500 dark:text-gray-400">— {{ $headerAddress }}</span>
    @endif
</p>
