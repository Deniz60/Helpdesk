<?php

namespace App\Notifications;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        public TicketStatus $oldStatus,
        public TicketStatus $newStatus,
        public User $actor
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
        $url = route('tickets.show', $this->ticket);

        $mail = (new MailMessage)
            ->subject("Destek Talebi Durumu Güncellendi: #{$this->ticket->id}")
            ->greeting("Merhaba {$notifiable->name},")
            ->line("Destek talebinizin (#{$this->ticket->id} - {$this->ticket->subject}) durumu güncellendi.")
            ->line("Eski Durum: {$this->oldStatus->label()}")
            ->line("Yeni Durum: {$this->newStatus->label()}")
            ->line("İşlemi Yapan: {$this->actor->name}");

        if ($this->newStatus === TicketStatus::Closed) {
            $mail->line('Bu destek talebi kapatılmıştır. Geri bildirimleriniz için teşekkür ederiz.');
        }

        return $mail->action('Talebi Görüntüle', $url);
    }

    /**
     * Get the array representation of the notification (database channel).
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id'  => $this->ticket->id,
            'subject'    => $this->ticket->subject,
            'old_status' => $this->oldStatus->value,
            'new_status' => $this->newStatus->value,
            'actor_id'   => $this->actor->id,
            'actor_name' => $this->actor->name,
            'message'    => "Destek talebinin (#{$this->ticket->id}) durumu '{$this->newStatus->label()}' olarak değiştirildi.",
        ];
    }
}
