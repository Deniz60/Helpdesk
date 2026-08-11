<?php

namespace App\Http\Controllers;

use App\Events\CommentCreated;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Ticket;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class CommentController extends Controller
{
    use AuthorizesRequests;

    /**
     * Ticket altına yeni yorum / yanıt ekle.
     */
    public function store(StoreCommentRequest $request, Ticket $ticket): RedirectResponse
    {
        // Ticket yetkisi (yorum ekleyebilir mi)
        $this->authorize('create', [Comment::class, $ticket]);

        $isInternal = false;
        // Yalnızca agent ve admin dahili not (is_internal) ekleyebilir
        if ($request->boolean('is_internal') && ($request->user()->isAdmin() || $request->user()->isAgent())) {
            $isInternal = true;
        }

        $comment = Comment::create([
            'ticket_id'   => $ticket->id,
            'user_id'     => $request->user()->id,
            'body'        => $request->validated('body'),
            'is_internal' => $isInternal,
        ]);

        // Opsiyonel ek dosya varsa kaydet (güvenli private storage)
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            
            // Storage/app/private/attachments dizinine güvenli olarak kaydet
            $path = $file->store('attachments', 'local');

            $comment->attachments()->create([
                'ticket_id'     => $ticket->id,
                'uploaded_by'   => $request->user()->id,
                'file_path'     => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => $file->getClientMimeType() ?: $file->getMimeType(),
                'size'          => $file->getSize(),
            ]);
        }

        // Event tetikle (Notification / Listener)
        CommentCreated::dispatch($comment);

        return redirect()->route('tickets.show', $ticket)
            ->with('success', $isInternal ? 'Dahili not eklendi.' : 'Yanıtınız gönderildi.');
    }

    /**
     * Yorumu sil (Admin veya yorum sahibi).
     */
    public function destroy(Comment $comment): RedirectResponse
    {
        $this->authorize('delete', $comment);

        $ticket = $comment->ticket;

        // Varsa ekli dosyalarını diskten sil
        foreach ($comment->attachments as $attachment) {
            Storage::disk('local')->delete($attachment->file_path);
            $attachment->delete();
        }

        $comment->delete();

        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Yorum silindi.');
    }
}
