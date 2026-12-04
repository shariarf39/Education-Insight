<?php

namespace App\Http\Requests;

use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return setting('comments_mode') === 'native';
    }

    public function rules(): array
    {
        return [
            'post_id' => ['required', 'integer', 'exists:posts,id'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
            'name' => [$this->user() ? 'nullable' : 'required', 'string', 'max:80'],
            'email' => ['nullable', 'email:rfc', 'max:120'],
            'body' => ['required', 'string', 'min:2', 'max:2000'],
            'website' => ['prohibited'], // honeypot
            'cf-turnstile-response' => [Turnstile::enabled() ? 'required' : 'nullable', new Turnstile],
        ];
    }
}
