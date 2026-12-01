<?php

declare(strict_types=1);

test('mf_bi() returns only urdu when the app runs in urdu', function () {
    app()->setLocale('ur');

    expect(mf_bi('Receipts'))->toBe('رسیدیں')
        ->and(mf_bi('Print'))->toBe('پرنٹ');
});

test('mf_bi() returns only english outside urdu', function () {
    app()->setLocale('en');

    expect(mf_bi('Receipts'))->toBe('Receipts');
});
