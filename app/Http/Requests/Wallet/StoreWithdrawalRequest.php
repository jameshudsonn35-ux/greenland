<?php

namespace App\Http\Requests\Wallet;

final class StoreWithdrawalRequest extends QuoteWithdrawalRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return parent::rules() + [
            'password' => ['required', 'string', 'max:255'],
            'client_key' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{16,64}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + ['password.required' => __('Enter your password to confirm.')];
    }
}