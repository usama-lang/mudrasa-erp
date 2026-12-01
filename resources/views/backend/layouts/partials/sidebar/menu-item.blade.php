@php
    /** @var \App\Services\MenuService\AdminMenuItem $item */
    $depth = $depth ?? 0;
@endphp

@if (isset($item->htmlData))
    <div class="menu-item-html" style="{!! $item->itemStyles !!}">
        {!! $item->htmlData !!}
    </div>
@elseif (!empty($item->children))
    @php
        $submenuId = $item->id ?? \Str::slug($item->label) . '-submenu';
        $isActive = $item->active ? 'menu-item-active' : '';
        $showSubmenu = app(\App\Services\MenuService\AdminMenuService::class)->shouldExpandSubmenu($item);
        $chevronIcon = $showSubmenu ? 'lucide:chevron-up' : (\App\Services\LanguageService::isRtl() ?'lucide:chevron-left' : 'lucide:chevron-right');
        $firstChildRoute = !empty($item->children) && isset($item->children[0]->route) ? $item->children[0]->route : null;

        // Check if current URL matches any child route to prevent unnecessary redirects.
        $currentUrl = request()->url();
        $isOnChildPage = false;
        if (!empty($item->children)) {
            foreach ($item->children as $child) {
                if (isset($child->route) && $child->route === $currentUrl) {
                    $isOnChildPage = true;
                    break;
                }
            }
        }
    @endphp

    <li class="menu-item-{{ $item->id }}" style="{!! $item->itemStyles !!}">
        <button :style="`color: ${textColor}`" class="menu-item group w-full text-start {{ $isActive }}" type="button"
                aria-expanded="{{ $showSubmenu ? 'true' : 'false' }}" aria-controls="{{ $submenuId }}"
                onclick="this.setAttribute('aria-expanded', this.getAttribute('aria-expanded') === 'true' ? 'false' : 'true'); handleMenuItemClick(this, '{{ $submenuId }}', '{{ $firstChildRoute }}', {{ $showSubmenu ? 'true' : 'false' }}, {{ $isOnChildPage ? 'true' : 'false' }})">
            @include('backend.layouts.partials.sidebar.menu-item-icon', ['item' => $item, 'depth' => $depth])
            <span class="menu-item-text">{!! $item->label !!}</span>
            @if($item->badge)
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none {{ $item->badgeClass ?? 'bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-400' }}">{{ $item->badge }}</span>
            @endif
            <iconify-icon icon="{{ $chevronIcon }}" aria-hidden="true" class="menu-item-arrow transition-all duration-300 w-4 h-4" style="transform: {{ $showSubmenu ? 'rotate(180deg)' : 'rotate(0deg)' }}"></iconify-icon>
        </button>
        <ul id="{{ $submenuId }}" class="submenu overflow-hidden {{ $showSubmenu ? 'submenu-expanded' : 'submenu-collapsed' }}">
            @foreach($item->children as $child)
                @include('backend.layouts.partials.sidebar.menu-item', ['item' => $child, 'depth' => $depth + 1])
            @endforeach
        </ul>
    </li>
@else
    @php
        $isActive = $item->active ? 'menu-item-active' : 'menu-item-inactive';
        $target = !empty($item->target) ? ' target="' . e($item->target) . '"' : '';
    @endphp

    <li class="menu-item-{{ $item->id }}" style="{!! $item->itemStyles !!}">
        <a :style="`color: ${textColor}`" href="{{ $item->route ?? '#' }}" class="menu-item group {{ $isActive }}" {!! $target !!}
           @if ($item->active) aria-current="page" @endif
           @click="if(window.innerWidth < 1024) { sidebarToggle = false; }">
            @include('backend.layouts.partials.sidebar.menu-item-icon', ['item' => $item, 'depth' => $depth])
            <span class="menu-item-text">{!! $item->label !!}</span>
            @if($item->badge)
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none {{ $item->badgeClass ?? 'bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-400' }}">{{ $item->badge }}</span>
            @endif
        </a>
    </li>
@endif

@if(isset($item->id))
    {!! Hook::applyFilters(AdminFilterHook::SIDEBAR_MENU_ITEM_AFTER->value . strtolower($item->id), '') !!}
@endif
