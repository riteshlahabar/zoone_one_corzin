<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A tap on a product card's heart. The item id is in the URL; the body says
 * only which state the customer wants, so a double tap cannot flip it twice.
 * Who may do it is decided in the controller: a guest is sent to sign in,
 * not refused.
 */
final class WishlistHeartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['save' => ['required', 'boolean']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'save.required' => 'Say whether to save or remove the item.',
            'save.boolean' => 'Save must be true or false.',
        ];
    }

    public function wantsSaved(): bool
    {
        return $this->boolean('save');
    }
}
