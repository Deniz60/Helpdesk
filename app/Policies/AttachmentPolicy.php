<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;

class AttachmentPolicy
{
    /**
     * Determine whether the user can download/view the attachment.
     * Dahili Not'a (is_internal = true) bağlı dosyaları müşteriler ASLA indiremez.
     */
    public function download(User $user, Attachment $attachment): bool
    {
        $ticket = $attachment->ticket;

        if (!$ticket) {
            return false;
        }

        // Eğer dosya bir yorum altına eklenmişse ve bu yorum Dahili Not ise:
        if ($attachment->comment && $attachment->comment->is_internal) {
            // Müşteri dahili nota ait dosyayı HİÇBİR ŞEKİLDE indiremez
            if ($user->isCustomer()) {
                return false;
            }

            if ($user->isAdmin()) {
                return true;
            }

            return $ticket->agent_id === $user->id;
        }

        // Normal genel yorum veya direkt bilet ekleri için bilet erişim yetkisi:
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isAgent()) {
            return $ticket->agent_id === $user->id;
        }

        return $ticket->customer_id === $user->id;
    }

    /**
     * Determine whether the user can delete the attachment.
     */
    public function delete(User $user, Attachment $attachment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $attachment->uploaded_by === $user->id;
    }
}
