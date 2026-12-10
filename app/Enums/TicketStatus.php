<?php

namespace App\Enums;

enum TicketStatus: string
{
    case NOT_STARTED = 'not_started';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';

    /**
     * @return array<int, string>
     */
    public static function openValues(): array
    {
        return [
            self::NOT_STARTED->value,
            self::IN_PROGRESS->value,
        ];
    }
}
