<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    use AuthorizesRequests;

    /**
     * Dosyayı güvenli bir şekilde indir.
     * Erişim yetkilendirmesi (AttachmentPolicy::download) uygulanır.
     * Public erişim KAPALIDIR.
     */
    public function download(Attachment $attachment): StreamedResponse
    {
        $this->authorize('download', $attachment);

        if (!Storage::disk('local')->exists($attachment->file_path)) {
            abort(404, 'Dosya bulunamadı.');
        }

        return Storage::disk('local')->download(
            $attachment->file_path,
            $attachment->original_name,
            [
                'Content-Type' => $attachment->mime_type,
            ]
        );
    }
}
