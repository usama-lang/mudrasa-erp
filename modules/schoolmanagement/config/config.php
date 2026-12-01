<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Module Name
    |--------------------------------------------------------------------------
    |
    | The display name of this module.
    |
    */
    'name' => 'SchoolManagement',

    /*
    |--------------------------------------------------------------------------
    | Module Alias
    |--------------------------------------------------------------------------
    |
    | The alias used for referencing this module in views, routes, etc.
    |
    */
    'alias' => 'schoolmanagement',

    /*
    |--------------------------------------------------------------------------
    | Module Settings
    |--------------------------------------------------------------------------
    |
    | Configure module-specific settings here.
    |
    */
    'settings' => [
        'enabled' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Result grades
    |--------------------------------------------------------------------------
    |
    | Grade bands by minimum percentage, highest first (Wafaq-style labels).
    | A student who fails any subject (below its pass marks, or absent) is
    | graded with 'fail_grade' regardless of percentage.
    |
    */
    'grades' => [
        ['min' => 80, 'label' => 'ممتاز'],
        ['min' => 70, 'label' => 'جید جداً'],
        ['min' => 60, 'label' => 'جید'],
        ['min' => 40, 'label' => 'مقبول'],
        ['min' => 0, 'label' => 'راسب'],
    ],
    'fail_grade' => 'راسب',
];
