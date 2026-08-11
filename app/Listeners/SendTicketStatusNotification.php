<?php

namespace App\Listeners;

use App\Events\TicketStatusChanged;
use App\Notifications\TicketStatusChangedNotification;

class SendTicketStatusNotification
{
    /**
     * Handle the event.
     */
    public function handle(TicketStatusChanged $event): void
    {
        $ticket    = $event->ticket;
        $actor     = $event->actor;
        $recipients = collect();

        // Müşteriye bildirim (eğer işlemi kendisi yapmadıysa)
        if ($ticket->customer && $ticket->customer->id !== $actor->id) {
            $recipients->push($ticket->customer);
        }

        // Atanmış Agent'a bildirim (eğer varsa ve işlemi kendisi yapmadıysa)
        if ($ticket->agent && $ticket->agent->id !== $actor->id) {
            $recipients->push($ticket->agent);
        }

        // Çift bildirimi önlemek için unique kullanıcılar
        foreach ($recipients->unique('id') as $recipient) {
            $recipient->notify(new TicketStatusChangedNotification(
                $ticket,
                $event->oldStatus,
                $event->newStatus,
                $actor
            ));
        }
    }
}
