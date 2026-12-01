<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);
    $this->user = User::factory()->create();
});

test('logout logs the user out and redirects', function () {
    $this->actingAs($this->user)
        ->post(route('logout'))
        ->assertRedirect();

    $this->assertGuest();
});

test('the old admin logout route logs out directly instead of redirecting to a GET /logout', function () {
    $response = $this->actingAs($this->user)->post(route('admin.logout.submit'));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->not->toBe(route('logout'));
    $this->assertGuest();
});
