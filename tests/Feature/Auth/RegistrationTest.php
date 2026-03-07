<?php

use Laravel\Fortify\Features;

test('registration is disabled', function () {
    expect(Features::enabled(Features::registration()))->toBeFalse();
});

test('registration route returns 404', function () {
    $response = $this->get('/register');

    $response->assertNotFound();
});
