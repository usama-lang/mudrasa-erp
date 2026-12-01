<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('install wizard route no longer exists', function () {
    $this->get('/install')->assertNotFound();
    $this->get('/install?step=2')->assertNotFound();
});

test('guests hitting the admin area are sent straight to login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('login page is reachable without an installation flag', function () {
    $this->get(route('login'))->assertOk();
});
