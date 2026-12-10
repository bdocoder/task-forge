<?php

namespace App\Enums;

enum TicketType: string
{
    case FEATURE = 'feature';
    case BUG = 'bug';
    case REFACTOR = 'refactor';
}
