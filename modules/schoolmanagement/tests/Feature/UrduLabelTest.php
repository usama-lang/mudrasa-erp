<?php

declare(strict_types=1);

test('bi() returns only urdu when the app runs in urdu', function () {
    app()->setLocale('ur');

    expect(bi('Students'))->toBe('طلباء')
        ->and(bi('Students'))->not->toContain('/');
});

test('bi() returns only english outside urdu', function () {
    app()->setLocale('en');

    expect(bi('Students'))->toBe('Students');
});

test('bi() falls back to english when a key has no urdu', function () {
    app()->setLocale('ur');

    expect(bi('Some label without translation'))->toBe('Some label without translation');
});
