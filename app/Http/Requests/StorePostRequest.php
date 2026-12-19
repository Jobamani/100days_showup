<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Support\TagParser;
use Closure;
use Illuminate\Support\Str;

class StorePostRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
   
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'body'  => ['required', 'string', 'min:10'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],

            'tags' => [
                'sometimes',
                'nullable',
                'string',
                'max:200',

                function (string $attribute, mixed $value, Closure $fail) {
                    if (blank($value)) {
                        return;
                    }

                    $tags = TagParser::parse($value);

                    if (count($tags) < 1 || count($tags) > 5) {
                        $fail('Add between 1 and 5 tags, separated by commas.');
                        return;
                    }

                    foreach ($tags as $tag) {
                        if (mb_strlen($tag) > 30 || Str::slug($tag) === '') {
                            $fail("\"$tag\" is not a valid tag (up to 30 characters, with letters or numbers).");
                            return;
                        }
                    }
                },
            ],
        ];
    }
}
