<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open       = 'open';
    case InProgress = 'in_progress';
    case Resolved   = 'resolved';
    case Closed     = 'closed';

    public function label(): string
    {
        return match($this) {
            TicketStatus::Open       => 'Açık',
            TicketStatus::InProgress => 'İşlemde',
            TicketStatus::Resolved   => 'Çözüldü',
            TicketStatus::Closed     => 'Kapalı',
        };
    }

    public function color(): string
    {
        return match($this) {
            TicketStatus::Open       => 'blue',
            TicketStatus::InProgress => 'yellow',
            TicketStatus::Resolved   => 'green',
            TicketStatus::Closed     => 'gray',
        };
    }
}
