<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Printed receipt slip
|--------------------------------------------------------------------------
|
| Letterhead shared by every printed receipt (<x-receipt.slip>): the same
| pale paper, navy ink and footer as the paper receipt book.
|
*/

return [
    // Calligraphic name, relative to public/. When missing, the app name is printed as text.
    'title_image' => 'images/receipt/title.png',
    'title_text' => 'مدرسہ محمدیہ دارالقرآن',

    'paper' => '#f6f0bd',
    'ink' => '#2a2466',

    // Footer addresses, right to left.
    'branches' => [
        [
            'label' => 'کیمپس 1',
            'name' => 'جامع مسجد عثمانیہ',
            'address' => '20-HC، واہ کینٹ',
            'phone' => '051-4623544',
        ],
        [
            'label' => 'کیمپس 2',
            'name' => 'جامع مسجد سیدنا حسنؓ',
            'address' => 'A-Block، نیو سٹی فیز II ایکسٹینشن، واہ کینٹ',
            'phone' => '051-7068494',
        ],
    ],
];
