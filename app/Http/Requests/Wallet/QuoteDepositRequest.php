<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;

class QuoteDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'gateway_id' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'amount' => ['required', 'string', 'max:24', 'regex:/^\d{1,12}(\.\d{1,8})?$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.regex' => __('Enter a valid amount.'),
            'amount.required' => __('Enter an amount.'),
            'currency.*' => __('Choose a currency.'),
            'gateway_id.*' => __('Choose a payment method.'),
        ];
    }
}