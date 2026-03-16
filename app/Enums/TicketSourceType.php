<?php

namespace App\Enums;

enum TicketSourceType: string
{
    case Cctv = 'cctv';
    case Public = 'public';
    case Responder = 'responder';
    case Barangay = 'barangay';

    public function label(): string
    {
        return match ($this) {
            self::Cctv => 'CCTV Monitoring',
            self::Public => 'Public Report',
            self::Responder => 'Responder Report',
            self::Barangay => 'Barangay Report',
        };
    }
}
