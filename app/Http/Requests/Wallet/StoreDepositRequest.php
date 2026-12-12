<?php

namespace App\Http\Requests\Wallet;

final class StoreDepositRequest extends QuoteDepositRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return parent::rules() + [
            'client_key' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{16,64}$/'],
            'fx_quote_uuid' => ['required', 'uuid'],
        ];
    }
}