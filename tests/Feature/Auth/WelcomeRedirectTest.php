<?php

use App\Models\User;

test('guest visiting root is redirected to login', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});

test('authenticated user visiting root is redirected to dashboard', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/');

    $response->assertRedirect(route('dashboard'));
});
