<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Yetkilendirme Policy tarafından da denetleniyor, burada true dönebiliriz.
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
            'subject'     => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'priority'    => ['required', Rule::enum(TicketPriority::class)],
            'description' => ['required', 'string', 'min:10'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'subject.required'     => 'Konu alanı zorunludur.',
            'subject.max'          => 'Konu en fazla 255 karakter olabilir.',
            'category_id.required' => 'Lütfen bir kategori seçiniz.',
            'category_id.exists'   => 'Seçilen kategori geçersiz.',
            'priority.required'    => 'Lütfen bir öncelik derecesi seçiniz.',
            'description.required' => 'Açıklama alanı zorunludur.',
            'description.min'      => 'Açıklama en az 10 karakter olmalıdır.',
        ];
    }
}
