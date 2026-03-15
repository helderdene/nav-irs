<?php

namespace App\Sms;

class SmsResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $errorMessage = null,
    ) {}
}
