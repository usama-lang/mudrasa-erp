<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Superadmin-only sidebar items
    |--------------------------------------------------------------------------
    |
    | Core sidebar menu item ids (fnmatch patterns allowed) that are hidden
    | from every user who is not a Superadmin, even when they hold the
    | underlying permission. Keeps the panel simple for day-to-day staff.
    |
    */

    'superadmin_only' => [
        'media',
        'modules',
        'theme',
        'monitoring-submenu',
        'settings-submenu',
        'post-type-*',
    ],

];
