<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subject'     => ['sometimes', 'required', 'string', 'max:255'],
            'category_id' => ['sometimes', 'required', 'exists:categories,id'],
            'priority'    => ['sometimes', 'required', Rule::enum(TicketPriority::class)],
            'status'      => ['sometimes', 'required', Rule::enum(TicketStatus::class)],
            'agent_id'    => ['nullable', 'exists:users,id', function ($attribute, $value, $fail) {
                if ($value) {
                    $user = \App\Models\User::find($value);
                    if (!$user || !($user->isAgent() || $user->isAdmin())) {
                        $fail('Atanan kullanıcı bir Destek Uzmanı veya Yönetici olmalıdır.');
                    }
                }
            }],
            'description' => ['sometimes', 'required', 'string', 'min:10'],
        ];
    }

    /**
     * Custom error messages.
     */
    public function messages(): array
    {
        return [
            'subject.required'     => 'Konu alanı zorunludur.',
            'category_id.exists'   => 'Seçilen kategori geçersiz.',
            'priority.required'    => 'Geçersiz öncelik derecesi.',
            'status.required'      => 'Geçersiz talep durumu.',
            'agent_id.exists'      => 'Seçilen destek uzmanı bulunamadı.',
            'description.min'      => 'Açıklama en az 10 karakter olmalıdır.',
        ];
    }
}
