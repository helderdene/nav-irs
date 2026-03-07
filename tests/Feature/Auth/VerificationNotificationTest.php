<?php

use Laravel\Fortify\Features;

test('email verification notification is not available when feature disabled', function () {
    expect(Features::enabled(Features::emailVerification()))->toBeFalse();
});
