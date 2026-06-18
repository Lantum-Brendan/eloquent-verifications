<?php

namespace Whilesmart\Verifications\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerRequest;
use Whilesmart\Verifications\Enums\VerificationStatus;

class StoreVerificationRequest extends FormRequest
{
    use AuthorizesOwnerRequest;

    public function authorize(): bool
    {
        return $this->authorizeOwnerInRequest();
    }

    public function rules(): array
    {
        return [
            'owner_type' => ['required', 'string'],
            'owner_id' => ['required'],
            'verifiable_type' => ['nullable', 'string'],
            'verifiable_id' => ['nullable'],
            'purpose' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::enum(VerificationStatus::class)],
            'reference' => ['nullable', 'string', 'max:255'],
            'provider' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
