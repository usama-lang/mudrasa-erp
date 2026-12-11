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

    /*
    |--------------------------------------------------------------------------
    | Hifz exam
    |--------------------------------------------------------------------------
    |
    | Grades: lowest percentage => label, highest first; below the last one is a
    | fail. Letterheads: banner (relative to public/) and footer address on the
    | result cards and sheets, by campus name.
    |
    */
    'hifz_exam' => [
        'grades' => [90 => 'A+', 85 => 'A', 80 => 'B+', 75 => 'B', 70 => 'C+', 65 => 'C', 60 => 'D'],
        'fail_grade' => 'فیل',

        'photo' => 'images/hifz-exam/madrasa.jpg',
        'logo' => 'images/hifz-exam/logo.jpg',

        'default_letterhead' => 'Campus 2',
        'letterheads' => [
            'Campus 1' => [
                'banner' => 'images/hifz-exam/banner-campus-1.png',
                'address' => '20-HC، واہ کینٹ',
            ],
            'Campus 2' => [
                'banner' => 'images/hifz-exam/banner-campus-2.png',
                'address' => 'اے بلاک، نیو سٹی فیز 2 ایکسٹینشن، واہ کینٹ',
            ],
        ],
    ],
];
