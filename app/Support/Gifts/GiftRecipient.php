<?php

declare(strict_types=1);

namespace App\Support\Gifts;

use App\Models\Gift;
use App\Services\Gifts\GiftLocationCatalog;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class GiftRecipient
{
    public function __construct(private readonly GiftLocationCatalog $locations) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(Gift $gift): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'max:40'],
            'country_code' => array_merge(
                ['required', 'string', 'size:2'],
                $this->locations->countryRules($gift),
            ),
            'state' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address_line' => ['required', 'string', 'max:500'],
            'delivery_date' => [
                'nullable',
                'date',
                'after_or_equal:'.now()->addDays(max(0, (int) $gift->delivery_min_days))->toDateString(),
                'before_or_equal:'.now()->addDays(120)->toDateString(),
            ],
            'from_name' => ['required', 'string', 'max:120'],
            'card_message' => ['nullable', 'string', 'max:300'],
            'instructions' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(Gift $gift): array
    {
        return [
            'country_code.exists' => __('Choose a supported delivery country.'),
            'country_code.in' => __('Choose a supported delivery country.'),
            'delivery_date.after_or_equal' => __('Choose a date on or after :date.', [
                'date' => now()->addDays(max(0, (int) $gift->delivery_min_days))->translatedFormat('j M Y'),
            ]),
            'delivery_date.before_or_equal' => __('The requested date must be within 120 days.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'recipient_name' => __('recipient name'),
            'recipient_phone' => __('recipient phone'),
            'country_code' => __('delivery country'),
            'state' => __('state or province'),
            'city' => __('city'),
            'postal_code' => __('postal code'),
            'address_line' => __('street address'),
            'delivery_date' => __('preferred delivery date'),
            'from_name' => __('sender name'),
            'card_message' => __('gift message'),
            'instructions' => __('delivery instructions'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     recipient_name: string,
     *     recipient_phone: string,
     *     country_code: string,
     *     state: string,
     *     city: string,
     *     postal_code: ?string,
     *     address_line: string,
     *     delivery_date: ?string,
     *     from_name: string,
     *     card_message: ?string,
     *     instructions: ?string
     * }
     */
    public function normalizeInput(array $input): array
    {
        $text = static fn (string $field): string => is_scalar($input[$field] ?? null)
            ? trim((string) $input[$field])
            : '';

        return [
            'recipient_name' => $text('recipient_name'),
            'recipient_phone' => $text('recipient_phone'),
            'country_code' => strtoupper($text('country_code')),
            'state' => $text('state'),
            'city' => $text('city'),
            'postal_code' => $text('postal_code') !== '' ? $text('postal_code') : null,
            'address_line' => $text('address_line'),
            'delivery_date' => $text('delivery_date') !== '' ? $text('delivery_date') : null,
            'from_name' => $text('from_name'),
            'card_message' => $text('card_message') !== '' ? $text('card_message') : null,
            'instructions' => $text('instructions') !== '' ? $text('instructions') : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     recipient_name: string,
     *     recipient_phone: string,
     *     country_code: string,
     *     state: string,
     *     city: string,
     *     postal_code: ?string,
     *     address_line: string,
     *     delivery_date: ?string,
     *     from_name: string,
     *     card_message: ?string,
     *     instructions: ?string
     * }
     *
     * @throws ValidationException
     */
    public function validate(Gift $gift, array $input): array
    {
        $input = $this->normalizeInput($input);
        $validated = Validator::make(
            $input,
            $this->rules($gift),
            $this->messages($gift),
            $this->attributes(),
        )->validate();

        if (! $gift->deliversTo($validated['country_code'])) {
            throw ValidationException::withMessages([
                'country_code' => __('This gift is not available for delivery to that country.'),
            ]);
        }

        return $validated;
    }
}
