<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;

class QuoteWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'account_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'string', 'max:24', 'regex:/^\d{1,12}(\.\d{1,8})?$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.regex' => __('Enter a valid amount.'),
            'amount.required' => __('Enter an amount.'),
            'account_id.*' => __('Choose a payout account.'),
        ];
    }
}