<?php

use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\Ticket;

test('ticket status and type are cast to enums', function (): void {
    $ticket = Ticket::factory()->create();

    expect($ticket->status)->toBeInstanceOf(TicketStatus::class)
        ->and($ticket->type)->toBeInstanceOf(TicketType::class);
});
