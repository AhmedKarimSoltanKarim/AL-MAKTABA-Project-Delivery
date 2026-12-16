<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStaff();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'member' => ['required', 'string', 'max:191'],
            'isbn' => ['required', 'string', 'max:20'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'member' => trim((string) $this->input('member')),
            'isbn' => strtoupper(preg_replace('/[^0-9Xx]/', '', (string) $this->input('isbn'))),
        ]);
    }
}
