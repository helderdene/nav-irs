<?php

namespace App\Enums;

enum CctvRequestStatus: string
{
    case Open = 'open';
    case ForApproval = 'for_approval';
    case Approved = 'approved';
    case Closed = 'closed';
}
