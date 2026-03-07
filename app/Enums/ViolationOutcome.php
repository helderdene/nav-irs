<?php

namespace App\Enums;

enum ViolationOutcome: string
{
    case Resolved = 'Resolved';
    case Unresolved = 'Unresolved';
    case Pending = 'Pending';
}
