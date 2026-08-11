<?php

namespace App\Listeners;

use App\Events\CommentCreated;
use App\Notifications\NewCommentNotification;

class SendCommentNotification
{
    /**
     * Handle the event.
     */
    public function handle(CommentCreated $event): void
    {
        $comment   = $event->comment;
        $ticket    = $comment->ticket;
        $author    = $comment->user;
        $recipients = collect();

        if ($comment->is_internal) {
            // Dahili not: Müşteriye bildirim GİTMEZ.
            // Yalnızca atanmış Agent (veya ilgili görevli) yazan kişi değilse bilgilendirilir.
            if ($ticket->agent && $ticket->agent->id !== $author->id) {
                $recipients->push($ticket->agent);
            }
        } else {
            // Genel yanıt:
            // 1. Müşteri yazdıysa -> Atanmış Agent'a bildir (varsa)
            if ($author->isCustomer() && $ticket->agent) {
                $recipients->push($ticket->agent);
            }

            // 2. Destek ekibi (Agent/Admin) yazdıysa -> Müşteriye bildir (müşteri yazar değilse)
            if (!$author->isCustomer() && $ticket->customer && $ticket->customer->id !== $author->id) {
                $recipients->push($ticket->customer);
            }
        }

        // Çift bildirimi ve yazara bildirim gitmesini engelle
        $recipients = $recipients->reject(fn ($user) => $user->id === $author->id)->unique('id');

        foreach ($recipients as $recipient) {
            $recipient->notify(new NewCommentNotification($comment));
        }
    }
}
