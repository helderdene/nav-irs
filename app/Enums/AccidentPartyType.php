<?php

namespace App\Enums;

enum AccidentPartyType: string
{
    case Individual = 'Individual';
    case Pedestrian = 'Pedestrian';
    case Passenger = 'Passenger';
}
