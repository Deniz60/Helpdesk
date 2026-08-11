<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;

class CommentPolicy
{
    /**
     * Determine whether the user can create comments for a ticket.
     */
    public function create(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isAgent()) {
            return $ticket->agent_id === $user->id;
        }

        return $ticket->customer_id === $user->id;
    }

    /**
     * Determine whether the user can delete the comment.
     * Kullanıcı hem yorumun sahibi olmalı HEM DE bilete hâlâ erişim yetkisi bulunmalıdır.
     */
    public function delete(User $user, Comment $comment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $comment->user_id === $user->id && $user->can('view', $comment->ticket);
    }
}
