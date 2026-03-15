<?php

namespace App\Services;

use App\Models\Ticket;

class TrackingNumberService
{
    /**
     * Character set excluding ambiguous characters (I, O, 0, 1).
     */
    protected const CHARSET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected const LENGTH = 6;

    protected const PREFIX = 'NVT';

    protected const MAX_ATTEMPTS = 5;

    /**
     * Generate a unique tracking number in NVT-XXXXXX format.
     *
     * @throws \RuntimeException
     */
    public function generate(): string
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $code = '';
            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::CHARSET[random_int(0, strlen(self::CHARSET) - 1)];
            }

            $trackingNumber = self::PREFIX.'-'.$code;

            if (! Ticket::where('tracking_number', $trackingNumber)->exists()) {
                return $trackingNumber;
            }
        }

        throw new \RuntimeException(
            'Unable to generate unique tracking number after '.self::MAX_ATTEMPTS.' attempts'
        );
    }
}
