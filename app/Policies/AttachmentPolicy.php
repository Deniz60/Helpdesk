<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;

class AttachmentPolicy
{
    /**
     * Determine whether the user can download/view the attachment.
     * Kullanıcı dosyanın bağlı olduğu ticket'a erişebiliyorsa dosyayı da indirebilir.
     */
    public function download(User $user, Attachment $attachment): bool
    {
        $ticket = $attachment->ticket;

        if (!$ticket) {
            return false;
        }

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
