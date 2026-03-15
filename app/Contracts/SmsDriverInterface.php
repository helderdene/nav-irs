<?php

namespace App\Contracts;

use App\Sms\SmsResult;

interface SmsDriverInterface
{
    /**
     * Send an SMS message to the given phone number.
     */
    public function send(string $phone, string $message): SmsResult;
}
