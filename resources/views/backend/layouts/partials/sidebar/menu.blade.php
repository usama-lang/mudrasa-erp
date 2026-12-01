@php
    $menuService = app(\App\Services\MenuService\AdminMenuService::class);
    $menuGroups = $menuService->getMenuOnce();
@endphp

<nav aria-label="{{ __('Main') }}"
    x-data="{
        isDark: document.documentElement.classList.contains('dark'),
        textColor: '',
        init() {
            this.updateColor();
            const observer = new MutationObserver(() => this.updateColor());
            observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        },
        updateColor() {
            this.isDark = document.documentElement.classList.contains('dark');
            const liteColor = '{{ config('settings.sidebar_text_lite') }}';
            const darkColor = '{{ config('settings.sidebar_text_dark') }}';
            this.textColor = this.isDark ? darkColor : liteColor;
        },
        openDrawer(drawerId) {
            if (typeof window.openDrawer === 'function') {
                window.openDrawer(drawerId);
            }
        }
    }"
    x-init="init()"
    class="sidebar-nav transition-all duration-300 ease-in-out"
>
    @foreach($menuGroups as $groupName => $groupItems)
        {!! Hook::applyFilters(AdminFilterHook::SIDEBAR_MENU_GROUP_BEFORE->value . Str::slug($groupName), '') !!}
        <div>
            {!! Hook::applyFilters(AdminFilterHook::SIDEBAR_MENU_GROUP_HEADING_BEFORE->value . Str::slug($groupName), '') !!}
            @unless (collect($groupItems)->every(fn ($i) => ! empty($i->htmlData)))
                <h3 :style="textColor ? `color: ${textColor}` : ''" class="menu-group-heading">
                    {{ __($groupName) }}
                </h3>
            @endunless
            {!! Hook::applyFilters(AdminFilterHook::SIDEBAR_MENU_GROUP_HEADING_AFTER->value . Str::slug($groupName), '') !!}
            <ul class="menu-list flex flex-col">
                {!! Hook::applyFilters(AdminFilterHook::SIDEBAR_MENU_BEFORE_ALL->value . Str::slug($groupName), '') !!}
                {!! $menuService->render($groupItems) !!}
                {!! Hook::applyFilters(AdminFilterHook::SIDEBAR_MENU_AFTER_ALL->value . Str::slug($groupName), '') !!}
            </ul>
        </div>
        {!! Hook::applyFilters(AdminFilterHook::SIDEBAR_MENU_GROUP_AFTER->value . Str::slug($groupName), '') !!}
    @endforeach
</nav>
