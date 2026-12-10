<?php

namespace App\Http\Requests;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BookRequest extends FormRequest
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
        /** @var Book|null $book */
        $book = $this->route('book');

        return [
            'title' => ['required', 'string', 'max:255'],
            'isbn' => [
                'required',
                'string',
                'regex:/^(97[89])?\d{9}[\dX]$/',
                Rule::unique('books', 'isbn')->ignore($book?->id),
            ],
            'category_id' => ['required', 'uuid', 'exists:categories,id'],
            'author_id' => ['required', 'uuid', 'exists:authors,id'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'publication_year' => ['nullable', 'integer', 'min:1000', 'max:' . ((int) date('Y') + 1)],
            'language' => ['required', 'string', 'max:40'],
            'shelf_location' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:5000'],
            'cover_url' => ['nullable', 'url', 'starts_with:https://', 'max:500'],
            'total_copies' => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var Book|null $book */
            $book = $this->route('book');
            if ($book === null) {
                return;
            }

            $onLoan = $book->total_copies - $book->available_copies;
            if ((int) $this->input('total_copies') < $onLoan) {
                $v->errors()->add('total_copies', __(
                    'Total copies cannot be lower than the :count copies currently on loan.',
                    ['count' => $onLoan],
                ));
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'isbn' => strtoupper(preg_replace('/[^0-9Xx]/', '', (string) $this->input('isbn'))),
        ]);
    }
}
