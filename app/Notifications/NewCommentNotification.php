<?php

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class NewCommentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Comment $comment
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $ticket = $this->comment->ticket;
        $url    = route('tickets.show', $ticket);
        $user   = $this->comment->user;

        $typeLabel = $this->comment->is_internal ? 'Dahili Not' : 'Yanıt';

        return (new MailMessage)
            ->subject("Yeni {$typeLabel}: #{$ticket->id} - {$ticket->subject}")
            ->greeting("Merhaba {$notifiable->name},")
            ->line("#{$ticket->id} numaralı destek talebine {$user->name} tarafından yeni bir {$typeLabel} eklendi:")
            ->line('"' . Str::limit($this->comment->body, 150) . '"')
            ->action('Talebi ve Cevabı Görüntüle', $url);
    }

    /**
     * Get the array representation of the notification (database channel).
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $ticket = $this->comment->ticket;

        return [
            'ticket_id'   => $ticket->id,
            'comment_id'  => $this->comment->id,
            'author_id'   => $this->comment->user_id,
            'author_name' => $this->comment->user->name,
            'is_internal' => $this->comment->is_internal,
            'message'     => "#{$ticket->id} numaralı talebe {$this->comment->user->name} tarafından yeni yanıt eklendi.",
        ];
    }
}
