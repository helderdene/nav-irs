<?php

namespace App\Enums;

enum TicketSourceType: string
{
    case Cctv = 'cctv';
    case Public = 'public';
    case Responder = 'responder';
    case Barangay = 'barangay';
}
