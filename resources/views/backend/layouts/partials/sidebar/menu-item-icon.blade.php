{{-- Top-level items get an icon in a rounded box; nested items get a small dot. --}}
@if (($depth ?? 0) > 0)
    <span class="menu-dot" aria-hidden="true"></span>
@else
    <span class="menu-icon" aria-hidden="true">
        @if (!empty($item->iconImage))
            <img src="{{ $item->iconImage }}" alt="" class="menu-item-icon w-[18px] h-[18px] object-contain shrink-0">
        @else
            <iconify-icon icon="{{ $item->icon ?: 'lucide:circle' }}" class="menu-item-icon" width="18" height="18"></iconify-icon>
        @endif
    </span>
@endif
