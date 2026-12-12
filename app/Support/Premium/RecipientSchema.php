<?php

declare(strict_types=1);

namespace App\Support\Premium;

use App\Enums\PremiumFieldType;
use App\Models\PremiumPlan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class RecipientSchema
{
    public const FORBIDDEN = '/pass(word|code|phrase|key)?\b|credential|otp|2fa|two.?factor|verif(y|ication).?code|cookie|token|secret|recovery|session|\bpin\b|login.?code|auth(entication)?.?code|security.?code/i';

    /**
     * @param  array<int, mixed>  $fields
     */
    public static function assertSafeDefinition(array $fields): void
    {
        $seen = [];
        $primaryCount = 0;
        $allowedKeys = ['key', 'label', 'type', 'required', 'primary', 'placeholder', 'help', 'max', 'options', 'hosts'];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                throw new InvalidArgumentException('Recipient field definitions must be arrays.');
            }

            if (array_diff(array_keys($field), $allowedKeys) !== []) {
                throw new InvalidArgumentException('Recipient field definitions contain unsupported properties.');
            }

            $key = $field['key'] ?? null;
            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]{0,30}$/D', $key)) {
                throw new InvalidArgumentException('Invalid recipient field key.');
            }
            if (isset($seen[$key])) {
                throw new InvalidArgumentException("Duplicate recipient field \"{$key}\".");
            }
            $seen[$key] = true;

            $label = $field['label'] ?? null;
            if (! is_string($label) || trim($label) === '' || mb_strlen($label) > 80) {
                throw new InvalidArgumentException("Recipient field \"{$key}\" needs a label of up to 80 characters.");
            }
            $label = trim($label);

            $typeValue = $field['type'] ?? null;
            $type = is_string($typeValue) ? PremiumFieldType::tryFrom($typeValue) : null;
            if ($type === null) {
                throw new InvalidArgumentException("Recipient field \"{$key}\" has an unknown type.");
            }
            if ($type === PremiumFieldType::Select) {
                self::assertSelectOptions($field['options'] ?? null, $key);
            }
            if ($type === PremiumFieldType::Url) {
                self::assertAllowedHosts($field['hosts'] ?? null, $key);
            }
            if (array_key_exists('max', $field) && (
                (! is_int($field['max']) && ! is_string($field['max']))
                || filter_var($field['max'], FILTER_VALIDATE_INT) === false
                || (int) $field['max'] < 1
                || (int) $field['max'] > 255
            )) {
                throw new InvalidArgumentException("Recipient field \"{$key}\" has an invalid maximum length.");
            }
            foreach (['required', 'primary'] as $flag) {
                if (array_key_exists($flag, $field) && ! is_bool($field[$flag])) {
                    throw new InvalidArgumentException("Recipient field \"{$key}\" has an invalid {$flag} flag.");
                }
            }
            foreach (['placeholder' => 160, 'help' => 500] as $property => $maxLength) {
                if (isset($field[$property]) && (! is_string($field[$property]) || mb_strlen($field[$property]) > $maxLength)) {
                    throw new InvalidArgumentException("Recipient field \"{$key}\" has an invalid {$property}.");
                }
            }
            if ($field['primary'] ?? false) {
                $primaryCount++;
            }

            foreach ([$key, $label, $field['placeholder'] ?? '', $field['help'] ?? ''] as $text) {
                if (preg_match(self::FORBIDDEN, $text)) {
                    throw new InvalidArgumentException('Recipient fields must never ask for passwords, login codes, cookies, tokens or recovery codes.');
                }
            }

        }

        if ($primaryCount > 1) {
            throw new InvalidArgumentException('Only one recipient field may be primary.');
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function fields(PremiumPlan $plan): array
    {
        $fields = array_values((array) $plan->recipient_fields);
        self::assertSafeDefinition($fields);

        return array_map(
            fn (array $field): array => $field + [
                'required' => true,
                'placeholder' => null,
                'help' => null,
                'primary' => false,
            ],
            $fields,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public static function normalise(array $fields, array $input): array
    {
        $values = [];

        foreach ($fields as $field) {
            $raw = $input[$field['key']] ?? '';
            $value = is_scalar($raw) ? trim((string) $raw) : '';

            $values[$field['key']] = match (PremiumFieldType::from($field['type'])) {
                PremiumFieldType::Username => ltrim($value, '@'),
                PremiumFieldType::Phone => self::normalisePhone($value),
                PremiumFieldType::Email => mb_strtolower($value),
                PremiumFieldType::Text, PremiumFieldType::Select => trim((string) preg_replace('/\s+/u', ' ', $value)),
                PremiumFieldType::Url => $value,
            };
        }

        return $values;
    }

    /**
     * @param  array{recipient?: array<string, mixed>, region?: mixed}  $input
     * @return array{values: array<string, string>, region: ?string, primary_type: string, primary: string}
     */
    public static function validate(PremiumPlan $plan, array $input): array
    {
        $fields = self::fields($plan);
        if ($fields === []) {
            throw new InvalidArgumentException('This plan has no recipient fields configured.');
        }

        $values = self::normalise($fields, (array) ($input['recipient'] ?? []));
        $regions = self::normaliseRegions((array) $plan->supported_regions);
        $regionInput = $input['region'] ?? null;
        $region = is_string($regionInput) && trim($regionInput) !== ''
            ? strtoupper(trim($regionInput))
            : null;

        $rules = [];
        $attributes = [];

        foreach ($fields as $field) {
            $name = 'recipient.'.$field['key'];
            $attributes[$name] = mb_strtolower((string) $field['label']);
            $rules[$name] = array_merge(
                [$field['required'] ? 'required' : 'nullable'],
                self::typeRules($field),
            );
        }

        $rules['region'] = $regions !== []
            ? ['required', 'string', 'size:2', Rule::in($regions)]
            : ['nullable', 'prohibited'];
        $attributes['region'] = __('region');

        Validator::make([
            'recipient' => array_filter($values, fn (string $value): bool => $value !== ''),
            'region' => $region,
        ], $rules, [
            'region.in' => __('This plan is not available for that region.'),
            'region.required' => (string) config('premium.copy.checkout.region_required'),
            'recipient.*.regex' => __('That does not look right. Check the example under the field.'),
        ], $attributes)->validate();

        $primary = self::primaryField($fields);

        return [
            'values' => array_filter($values, fn (string $value): bool => $value !== ''),
            'region' => $regions !== [] ? $region : null,
            'primary_type' => $primary['type'],
            'primary' => $values[$primary['key']] ?? '',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    public static function primaryField(array $fields): array
    {
        foreach ($fields as $field) {
            if (! empty($field['primary'])) {
                return $field;
            }
        }

        if (isset($fields[0])) {
            return $fields[0];
        }

        throw new InvalidArgumentException('At least one recipient field is required.');
    }

    public static function mask(?string $value): string
    {
        $value = (string) $value;
        $length = mb_strlen($value);

        if ($length <= 4) {
            return str_repeat('*', max($length, 3));
        }

        return mb_substr($value, 0, 2).str_repeat('*', min($length - 4, 5)).mb_substr($value, -2);
    }

    /**
     * @param  array<string, mixed>  $field
     * @return list<mixed>
     */
    private static function typeRules(array $field): array
    {
        $max = (int) ($field['max'] ?? 0);

        return match (PremiumFieldType::from($field['type'])) {
            PremiumFieldType::Username => ['string', 'min:2', 'max:'.($max ?: 64), 'regex:/^[A-Za-z0-9_.\-]+$/'],
            PremiumFieldType::Phone => ['string', 'regex:/^\+[1-9][0-9]{7,14}$/'],
            PremiumFieldType::Email => ['email:rfc', 'max:190'],
            PremiumFieldType::Text => ['string', 'max:'.($max ?: 120)],
            PremiumFieldType::Select => [
                Rule::in(array_map(
                    fn (mixed $option): string => (string) (is_array($option) ? $option['value'] : $option),
                    $field['options'],
                )),
            ],
            PremiumFieldType::Url => [
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($field): void {
                    if ($value === '' || $value === null) {
                        return;
                    }

                    $parts = parse_url((string) $value);
                    $host = strtolower((string) ($parts['host'] ?? ''));
                    $allowedHosts = array_map('strtolower', $field['hosts']);

                    if (
                        $parts === false
                        || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
                        || $host === ''
                        || isset($parts['user'])
                        || isset($parts['pass'])
                    ) {
                        $fail(__('Enter a valid link that starts with https://'));

                        return;
                    }

                    foreach (['query', 'fragment'] as $component) {
                        parse_str((string) ($parts[$component] ?? ''), $parameters);

                        foreach (array_keys($parameters) as $parameter) {
                            if (preg_match(self::FORBIDDEN, (string) $parameter)) {
                                $fail(__('Remove passwords and private access codes from the link.'));

                                return;
                            }
                        }
                    }

                    $hostIsAllowed = false;
                    foreach ($allowedHosts as $allowedHost) {
                        if ($host === $allowedHost || str_ends_with($host, '.'.$allowedHost)) {
                            $hostIsAllowed = true;

                            break;
                        }
                    }

                    if (! $hostIsAllowed) {
                        $fail(__('The link must be from :hosts.', ['hosts' => implode(', ', $allowedHosts)]));
                    }
                },
            ],
        };
    }

    private static function normalisePhone(string $value): string
    {
        $value = (string) preg_replace('/[\s\-\.\(\)]/', '', $value);

        return str_starts_with($value, '00') ? '+'.substr($value, 2) : $value;
    }

    private static function assertSelectOptions(mixed $options, string $key): void
    {
        if (! is_array($options) || $options === []) {
            throw new InvalidArgumentException("Select field \"{$key}\" needs options.");
        }

        foreach ($options as $option) {
            $value = is_array($option) ? ($option['value'] ?? null) : $option;

            if (! is_scalar($value) || (string) $value === '') {
                throw new InvalidArgumentException("Select field \"{$key}\" has an invalid option.");
            }

            if (is_array($option) && array_diff(array_keys($option), ['value', 'label']) !== []) {
                throw new InvalidArgumentException("Select field \"{$key}\" has an unsupported option property.");
            }
            $value = (string) $value;
            $label = is_array($option) ? ($option['label'] ?? $value) : $value;

            if (! is_string($label) || $label === '' || mb_strlen($label) > 80) {
                throw new InvalidArgumentException("Select field \"{$key}\" has an invalid option label.");
            }

            if (preg_match(self::FORBIDDEN, $value.' '.$label)) {
                throw new InvalidArgumentException('Recipient fields must never ask for passwords, login codes, cookies, tokens or recovery codes.');
            }
        }
    }

    private static function assertAllowedHosts(mixed $hosts, string $key): void
    {
        if (! is_array($hosts) || $hosts === []) {
            throw new InvalidArgumentException("URL field \"{$key}\" needs an allowed host list.");
        }

        foreach ($hosts as $host) {
            if (
                ! is_string($host)
                || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            ) {
                throw new InvalidArgumentException("URL field \"{$key}\" has an invalid allowed host.");
            }
        }
    }

    /**
     * @param  list<mixed>  $regions
     * @return list<string>
     */
    private static function normaliseRegions(array $regions): array
    {
        $normalised = [];

        foreach ($regions as $region) {
            if (! is_string($region) || ! preg_match('/^[A-Za-z]{2}$/D', $region)) {
                throw new InvalidArgumentException('Supported regions must use ISO 3166-1 alpha-2 codes.');
            }

            $normalised[] = strtoupper($region);
        }

        return array_values(array_unique($normalised));
    }
}
