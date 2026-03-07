<?php

use Laravel\Fortify\Features;

test('email verification is disabled', function () {
    expect(Features::enabled(Features::emailVerification()))->toBeFalse();
});
