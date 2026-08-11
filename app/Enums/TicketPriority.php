<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Low      = 'low';
    case Medium   = 'medium';
    case High     = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return match($this) {
            TicketPriority::Low      => 'Düşük',
            TicketPriority::Medium   => 'Orta',
            TicketPriority::High     => 'Yüksek',
            TicketPriority::Critical => 'Kritik',
        };
    }

    public function color(): string
    {
        return match($this) {
            TicketPriority::Low      => 'green',
            TicketPriority::Medium   => 'yellow',
            TicketPriority::High     => 'orange',
            TicketPriority::Critical => 'red',
        };
    }
}
