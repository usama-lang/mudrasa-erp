<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

test('slip splits the number into book and receipt and prints the letterhead from config', function () {
    config([
        'receipt.title_image' => null,
        'receipt.title_text' => 'Jamia Test',
        'receipt.branches' => [['label' => 'Branch A', 'name' => 'Main', 'address' => 'Lahore', 'phone' => '042-111']],
    ]);

    $html = Blade::render('<x-receipt.slip number="FR-2026-00012" date="01-12-2026" name="Ali" :amount="2500.5" />');

    expect($html)->toContain('>FR-2026</span>')
        ->toContain('>00012</span>')
        ->toContain('2,500.5/-')
        ->toContain('Jamia Test')
        ->toContain('042-111')
        ->not->toContain('slip-stamp')
        ->not->toContain('slip-meals');
});

test('slip escapes names and shows the cancelled stamp', function () {
    $html = Blade::render('<x-receipt.slip number="X-1" date="d" :name="$n" :cancelled="true" cancel-reason="Wrong" />', ['n' => '<script>x</script>']);

    expect($html)->toContain('slip-stamp')->toContain('Wrong')->not->toContain('<script>x');
});
