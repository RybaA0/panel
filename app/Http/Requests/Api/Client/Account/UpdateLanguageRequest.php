<?php

namespace Pterodactyl\Http\Requests\Api\Client\Account;

use Pterodactyl\Models\User;
use Illuminate\Validation\Rule;
use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

class UpdateLanguageRequest extends ClientApiRequest
{
    /**
     * Determine if the current user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rules to validate this request against.
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $availableLanguages = array_keys($user->getAvailableLanguages());

        return [
            'language' => ['required', 'string', Rule::in($availableLanguages)],
        ];
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'language.required' => 'Język jest wymagany.',
            'language.in' => 'Wybrany język nie jest obsługiwany.',
        ];
    }
}