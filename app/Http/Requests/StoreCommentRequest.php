<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body'        => ['required', 'string', 'min:2'],
            'is_internal' => ['nullable', 'boolean'],
            'attachment'  => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,doc,docx,zip,txt', 'max:5120'], // max 5MB
        ];
    }

    public function messages(): array
    {
        return [
            'body.required'     => 'Lütfen bir yorum veya yanıt yazınız.',
            'body.min'          => 'Yorum en az 2 karakter olmalıdır.',
            'attachment.mimes'  => 'Yalnızca JPG, PNG, PDF, DOC, DOCX, ZIP ve TXT dosyaları yüklenebilir.',
            'attachment.max'    => 'Yüklenen dosya boyutu en fazla 5 MB olabilir.',
        ];
    }
}
