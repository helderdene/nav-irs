<?php

namespace App\Enums;

enum CctvRequestResult: string
{
    case Positive = 'POSITIVE';
    case Negative = 'NEGATIVE';
    case Pending = 'PENDING';
}
