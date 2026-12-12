<?php

namespace App\Support\Cms;

use App\Models\PageSection;
use App\Models\PageSectionItem;
use App\Support\Cms\Concerns\SanitizesContent;

class CryptoP2pContent
{
    use SanitizesContent;

    private const SECTION_KEYS = [
        'hero' => 'crypto-hero',
        'features' => 'crypto-features',
        'offers' => 'crypto-offers',
        'trade_room' => 'crypto-trade-room',
        'ad_builder' => 'crypto-ad-builder',
        'faq_waitlist' => 'crypto-faq-waitlist',
    ];

    private const SUPPORTED_ICONS = [
        'chart-no-axes-column-increasing',
        'clock-3',
        'flag',
        'lock',
        'message-circle',
        'shield-check',
        'tag',
        'users',
        'wallet',
        'zap',
    ];

    /**
     * @return array{
     *     hero:array<string,mixed>,
     *     features:array<string,mixed>,
     *     offers:array<string,mixed>,
     *     trade_room:array<string,mixed>,
     *     ad_builder:array<string,mixed>,
     *     faq_waitlist:array<string,mixed>
     * }
     */
    public function resolve(string $pageSlug = 'crypto-p2p'): array
    {
        $defaults = (array) config('greenland.crypto_p2p', []);
        $sections = PageSection::query()
            ->whereIn('key', array_values(self::SECTION_KEYS))
            ->where('is_active', true)
            ->whereHas('page', fn ($query) => $query->where('slug', $pageSlug))
            ->with('activeItems')
            ->get()
            ->keyBy('key');

        $hero = $this->settings((array) ($defaults['hero'] ?? []), $sections->get(self::SECTION_KEYS['hero']));
        $featuresSection = $sections->get(self::SECTION_KEYS['features']);
        $offersSection = $sections->get(self::SECTION_KEYS['offers']);
        $room = $this->settings((array) ($defaults['trade_room'] ?? []), $sections->get(self::SECTION_KEYS['trade_room']));
        $adBuilder = $this->settings((array) ($defaults['ad_builder'] ?? []), $sections->get(self::SECTION_KEYS['ad_builder']));
        $faqSection = $sections->get(self::SECTION_KEYS['faq_waitlist']);
        $faqSettings = $this->settings((array) ($defaults['faq_waitlist'] ?? []), $faqSection);

        $offers = $this->offers(
            (array) ($defaults['offers'] ?? []),
            $offersSection,
        );

        return [
            'hero' => $this->hero($hero, $offers['reference_rate']),
            'features' => $this->features(
                (array) ($defaults['features'] ?? []),
                $featuresSection,
            ),
            'offers' => $offers,
            'trade_room' => $this->tradeRoom($room, $offers),
            'ad_builder' => $this->adBuilder($adBuilder, $offers),
            'faq_waitlist' => $this->faqWaitlist(
                $faqSettings,
                $faqSection,
            ),
        ];
    }

    /**
     * @param  array<string,mixed>  $defaults
     * @return array<string,mixed>
     */
    private function settings(array $defaults, ?PageSection $section): array
    {
        if ($section === null) {
            return ['source' => 'config'] + $this->cleanArray($defaults);
        }

        $settings = array_merge($defaults, $this->cleanArray((array) ($section->data ?? [])));

        if (filled($section->title)) {
            $settings['title'] = $this->text($section->title, 160);
        }

        if (filled($section->subtitle)) {
            $settings['description'] = $this->text($section->subtitle, 400);
        }

        return ['source' => 'database'] + $settings;
    }

    /**
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>
     */
    private function hero(array $settings, int $referenceRate): array
    {
        return [
            'source' => $settings['source'],
            'eyebrow' => $this->text($settings['eyebrow'] ?? null, 120),
            'title' => $this->text($settings['title'] ?? null, 180),
            'description' => $this->text($settings['description'] ?? null, 500),
            'primary_cta' => $this->link($settings['primary_cta'] ?? null),
            'secondary_cta' => $this->link($settings['secondary_cta'] ?? null),
            'assets' => $this->textList($settings['assets'] ?? [], 12, 16),
            'assets_note' => $this->text($settings['assets_note'] ?? null, 180),
            'buy_label' => $this->text($settings['buy_label'] ?? null, 32),
            'sell_label' => $this->text($settings['sell_label'] ?? null, 32),
            'pay_label' => $this->text($settings['pay_label'] ?? null, 40),
            'sell_amount_label' => $this->text($settings['sell_amount_label'] ?? null, 40),
            'receive_label' => $this->text($settings['receive_label'] ?? null, 40),
            'best_price_label' => $this->text($settings['best_price_label'] ?? null, 50),
            'reference_rate_label' => $this->text($settings['reference_rate_label'] ?? null, 60),
            'quote_window_label' => $this->text($settings['quote_window_label'] ?? null, 40),
            'quote_locked_label' => $this->text($settings['quote_locked_label'] ?? null, 60),
            'sample_rates_label' => $this->text($settings['sample_rates_label'] ?? null, 32),
            'start_trade_label' => $this->text($settings['start_trade_label'] ?? null, 40),
            'default_amount' => $this->integer($settings['default_amount'] ?? null, 150000, 1, 1000000000),
            'sell_default_amount' => $this->integer($settings['sell_default_amount'] ?? null, 100, 1, 1000000000),
            'reference_rate' => $referenceRate,
        ];
    }

    /**
     * @param  array<string,mixed>  $defaults
     * @return array<string,mixed>
     */
    private function features(array $defaults, ?PageSection $section): array
    {
        $settings = $this->settings($defaults, $section);
        $cards = ['buyer' => [], 'seller' => []];

        if ($section !== null) {
            foreach ($section->activeItems as $item) {
                if (! $item instanceof PageSectionItem) {
                    continue;
                }

                $data = (array) ($item->data ?? []);
                $audience = $data['audience'] ?? null;

                if (! in_array($audience, ['buyer', 'seller'], true)) {
                    continue;
                }

                $card = $this->featureCard([
                    'icon' => $item->icon,
                    'title' => $item->title,
                    'text' => $item->subtitle,
                ]);

                if ($card !== null) {
                    $cards[$audience][] = $card;
                }
            }
        }

        if ($cards['buyer'] === [] || $cards['seller'] === []) {
            $cards = $this->configuredFeatures((array) ($defaults['cards'] ?? []));
        }

        return [
            'source' => $section !== null && $cards['buyer'] !== [] && $cards['seller'] !== []
                ? 'database'
                : 'config',
            'title' => $this->text($settings['title'] ?? null, 160),
            'description' => $this->text($settings['description'] ?? null, 400),
            'audiences' => [
                'buyer' => $this->text(data_get($settings, 'audiences.buyer'), 40),
                'seller' => $this->text(data_get($settings, 'audiences.seller'), 40),
            ],
            'cards' => $cards,
        ];
    }

    /**
     * @param  array<string,mixed>  $defaults
     * @return array<string,mixed>
     */
    private function offers(array $defaults, ?PageSection $section): array
    {
        $settings = $this->settings($defaults, $section);
        $offers = ['buy' => [], 'sell' => []];

        if ($section !== null) {
            foreach ($section->activeItems as $item) {
                if (! $item instanceof PageSectionItem) {
                    continue;
                }

                $data = (array) ($item->data ?? []);
                $direction = $data['direction'] ?? null;

                if (! in_array($direction, ['buy', 'sell'], true)) {
                    continue;
                }

                $offer = $this->offer($data + ['name' => $item->title, 'color' => $item->color]);

                if ($offer !== null) {
                    $offers[$direction][] = $offer;
                }
            }
        }

        if ($offers['buy'] === [] || $offers['sell'] === []) {
            $offers = [
                'buy' => $this->configuredOffers((array) ($defaults['buy_offers'] ?? [])),
                'sell' => $this->configuredOffers((array) ($defaults['sell_offers'] ?? [])),
            ];
        }

        $methods = $this->textList($settings['methods'] ?? [], 12, 40);

        return [
            'source' => $section !== null && $offers['buy'] !== [] && $offers['sell'] !== []
                ? 'database'
                : 'config',
            'title' => $this->text($settings['title'] ?? null, 120),
            'description' => $this->text($settings['description'] ?? null, 400),
            'reference_rate' => $this->integer($settings['reference_rate'] ?? null, 1505, 1, 100000000),
            'buy_default_amount' => $this->integer($settings['buy_default_amount'] ?? null, 150000, 1, 1000000000),
            'methods' => $methods,
            'method_filter_label' => $this->text($settings['method_filter_label'] ?? null, 80),
            'all_methods_label' => $this->text($settings['all_methods_label'] ?? null, 24),
            'sell_default_amount' => $this->integer($settings['sell_default_amount'] ?? null, 100, 1, 1000000000),
            'empty_message' => $this->text($settings['empty_message'] ?? null, 160),
            'disclaimer' => $this->text($settings['disclaimer'] ?? null, 240),
            'buy_offers' => $offers['buy'],
            'sell_offers' => $offers['sell'],
        ];
    }

    /**
     * @param  array<string,mixed>  $settings
     * @param  array<string,mixed>  $offers
     * @return array<string,mixed>
     */
    private function tradeRoom(array $settings, array $offers): array
    {
        return [
            'source' => $settings['source'],
            'title' => $this->text($settings['title'] ?? null, 120),
            'description' => $this->text($settings['description'] ?? null, 400),
            'buyer_label' => $this->text($settings['buyer_label'] ?? null, 40),
            'seller_label' => $this->text($settings['seller_label'] ?? null, 40),
            'step_labels' => $this->textList($settings['step_labels'] ?? [], 4, 50),
            'status_labels' => $this->textList($settings['status_labels'] ?? [], 4, 50),
            'chat_label' => $this->text($settings['chat_label'] ?? null, 40),
            'trade_prefix' => $this->text($settings['trade_prefix'] ?? null, 24),
            'seller_prefix' => $this->text($settings['seller_prefix'] ?? null, 24),
            'buyer_prefix' => $this->text($settings['buyer_prefix'] ?? null, 24),
            'bank_label' => $this->text($settings['bank_label'] ?? null, 32),
            'sample_bank' => $this->text($settings['sample_bank'] ?? null, 40),
            'account_label' => $this->text($settings['account_label'] ?? null, 32),
            'sample_account' => $this->text($settings['sample_account'] ?? null, 32),
            'reference_label' => $this->text($settings['reference_label'] ?? null, 32),
            'sample_reference' => $this->text($settings['sample_reference'] ?? null, 32),
            'amount_label' => $this->text($settings['amount_label'] ?? null, 32),
            'buyer_pays_label' => $this->text($settings['buyer_pays_label'] ?? null, 32),
            'seller_account_label' => $this->text($settings['seller_account_label'] ?? null, 40),
            'payment_window_label' => $this->text($settings['payment_window_label'] ?? null, 80),
            'waiting_payment' => $this->text($settings['waiting_payment'] ?? null, 180),
            'buyer_paid' => $this->text($settings['buyer_paid'] ?? null, 180),
            'check_account' => $this->text($settings['check_account'] ?? null, 180),
            'released' => $this->text($settings['released'] ?? null, 100),
            'dispute_open' => $this->text($settings['dispute_open'] ?? null, 240),
            'paid_action' => $this->text($settings['paid_action'] ?? null, 40),
            'release_action' => $this->text($settings['release_action'] ?? null, 60),
            'dispute_action' => $this->text($settings['dispute_action'] ?? null, 40),
            'reset_action' => $this->text($settings['reset_action'] ?? null, 32),
            'no_action' => $this->text($settings['no_action'] ?? null, 120),
            'demo_disclaimer' => $this->text($settings['demo_disclaimer'] ?? null, 240),
            'reference_rate' => $offers['reference_rate'],
            'buy_default_amount' => $offers['buy_default_amount'],
            'default_offer' => $offers['buy_offers'][0] ?? $offers['sell_offers'][0] ?? null,
        ];
    }

    /**
     * @param  array<string,mixed>  $settings
     * @param  array<string,mixed>  $offers
     * @return array<string,mixed>
     */
    private function adBuilder(array $settings, array $offers): array
    {
        return [
            'source' => $settings['source'],
            'title' => $this->text($settings['title'] ?? null, 120),
            'description' => $this->text($settings['description'] ?? null, 400),
            'margin_label' => $this->text($settings['margin_label'] ?? null, 60),
            'minimum_label' => $this->text($settings['minimum_label'] ?? null, 40),
            'maximum_label' => $this->text($settings['maximum_label'] ?? null, 40),
            'methods_label' => $this->text($settings['methods_label'] ?? null, 80),
            'requirements_title' => $this->text($settings['requirements_title'] ?? null, 80),
            'requirements' => $this->textList($settings['requirements'] ?? [], 6, 120),
            'preview_label' => $this->text($settings['preview_label'] ?? null, 60),
            'new_trader_label' => $this->text($settings['new_trader_label'] ?? null, 80),
            'invalid_limits' => $this->text($settings['invalid_limits'] ?? null, 100),
            'choose_method' => $this->text($settings['choose_method'] ?? null, 100),
            'reference_note' => $this->text($settings['reference_note'] ?? null, 180),
            'reference_rate' => $offers['reference_rate'],
            'methods' => $offers['methods'],
            'default_margin_basis_points' => $this->integer($settings['default_margin_basis_points'] ?? null, 50, -10000, 10000),
            'minimum_basis_points' => $this->integer($settings['minimum_basis_points'] ?? null, -300, -10000, 10000),
            'maximum_basis_points' => $this->integer($settings['maximum_basis_points'] ?? null, 300, -10000, 10000),
            'step_basis_points' => $this->integer($settings['step_basis_points'] ?? null, 25, 1, 10000),
            'default_minimum' => $this->integer($settings['default_minimum'] ?? null, 20000, 1, 1000000000),
            'default_maximum' => $this->integer($settings['default_maximum'] ?? null, 400000, 1, 1000000000),
            'default_methods' => array_values(array_intersect(
                $this->textList($settings['default_methods'] ?? [], 12, 40),
                $offers['methods'],
            )),
        ];
    }

    /**
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>
     */
    private function faqWaitlist(array $settings, ?PageSection $section): array
    {
        $faqs = [];

        if ($section !== null) {
            foreach ($section->activeItems as $item) {
                if (! $item instanceof PageSectionItem) {
                    continue;
                }

                $question = $this->text($item->title, 160);
                $answer = $this->text($item->subtitle, 500);

                if ($question !== '' && $answer !== '') {
                    $faqs[] = ['question' => $question, 'answer' => $answer];
                }
            }
        }

        if ($faqs === []) {
            $faqs = $this->configuredFaq((array) ($settings['faq'] ?? []));
        }

        $waitlist = (array) ($settings['waitlist'] ?? []);

        return [
            'source' => $section !== null && $faqs !== [] ? 'database' : 'config',
            'title' => $this->text($settings['title'] ?? null, 120),
            'faqs' => array_slice($faqs, 0, 20),
            'waitlist' => [
                'title' => $this->text($waitlist['title'] ?? null, 100),
                'description' => $this->text($waitlist['description'] ?? null, 240),
                'intent_label' => $this->text($waitlist['intent_label'] ?? null, 40),
                'intents' => $this->textList($waitlist['intents'] ?? [], 5, 24),
                'email_label' => $this->text($waitlist['email_label'] ?? null, 32),
                'email_placeholder' => $this->text($waitlist['email_placeholder'] ?? null, 80),
                'invalid_email' => $this->text($waitlist['invalid_email'] ?? null, 100),
                'submit_label' => $this->text($waitlist['submit_label'] ?? null, 48),
                'success_message' => $this->text($waitlist['success_message'] ?? null, 120),
            ],
        ];
    }

    /**
     * @param  array<string,mixed>  $raw
     * @return array{title:string,text:string,icon:string}|null
     */
    private function featureCard(array $raw): ?array
    {
        $title = $this->text($raw['title'] ?? null, 80);

        if ($title === '') {
            return null;
        }

        return [
            'icon' => $this->icon($raw['icon'] ?? null),
            'title' => $title,
            'text' => $this->text($raw['text'] ?? null, 300),
        ];
    }

    /**
     * @param  array<array-key,mixed>  $rawCards
     * @return array{buyer:array<int,array{title:string,text:string,icon:string}>,seller:array<int,array{title:string,text:string,icon:string}>}
     */
    private function configuredFeatures(array $rawCards): array
    {
        $cards = ['buyer' => [], 'seller' => []];

        foreach (['buyer', 'seller'] as $audience) {
            foreach ((array) ($rawCards[$audience] ?? []) as $rawCard) {
                if (! is_array($rawCard)) {
                    continue;
                }

                $card = $this->featureCard($rawCard);

                if ($card !== null) {
                    $cards[$audience][] = $card;
                }
            }
        }

        return $cards;
    }

    /**
     * @param  array<string,mixed>  $raw
     * @return array{name:string,initials:string,color:string,rating:int,trades:int,price:int,minimum:int,maximum:int,methods:array<int,string>,reply_minutes:int}|null
     */
    private function offer(array $raw): ?array
    {
        $name = $this->text($raw['name'] ?? null, 80);

        if ($name === '') {
            return null;
        }

        $methods = $this->textList($raw['methods'] ?? [], 8, 40);
        $minimum = $this->integer($raw['minimum'] ?? null, 0, 0, 1000000000);
        $maximum = $this->integer($raw['maximum'] ?? null, 0, 0, 1000000000);
        $price = $this->integer($raw['price'] ?? null, 0, 1, 100000000);

        if ($methods === [] || $maximum < $minimum || $minimum < 1 || $price < 1) {
            return null;
        }

        $initials = $this->text($raw['initials'] ?? null, 4);

        return [
            'name' => $name,
            'initials' => $initials !== '' ? $initials : mb_strtoupper(mb_substr($name, 0, 2)),
            'color' => $this->color($raw['color'] ?? null, '#16a34a'),
            'rating' => $this->integer($raw['rating'] ?? null, 0, 0, 100),
            'trades' => $this->integer($raw['trades'] ?? null, 0, 0, 1000000000),
            'price' => $price,
            'minimum' => $minimum,
            'maximum' => $maximum,
            'methods' => $methods,
            'reply_minutes' => $this->integer($raw['reply_minutes'] ?? null, 0, 0, 1440),
        ];
    }

    /**
     * @param  array<array-key,mixed>  $rawOffers
     * @return array<int,array{name:string,initials:string,color:string,rating:int,trades:int,price:int,minimum:int,maximum:int,methods:array<int,string>,reply_minutes:int}>
     */
    private function configuredOffers(array $rawOffers): array
    {
        $offers = [];

        foreach (array_slice($rawOffers, 0, 24) as $rawOffer) {
            if (! is_array($rawOffer)) {
                continue;
            }

            $offer = $this->offer($rawOffer);

            if ($offer !== null) {
                $offers[] = $offer;
            }
        }

        return $offers;
    }

    /**
     * @param  array<array-key,mixed>  $rawFaq
     * @return array<int,array{question:string,answer:string}>
     */
    private function configuredFaq(array $rawFaq): array
    {
        $faqs = [];

        foreach (array_slice($rawFaq, 0, 20) as $rawItem) {
            if (! is_array($rawItem)) {
                continue;
            }

            $question = $this->text($rawItem['question'] ?? null, 160);
            $answer = $this->text($rawItem['answer'] ?? null, 500);

            if ($question !== '' && $answer !== '') {
                $faqs[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $faqs;
    }

    /**
     * @return array<int,string>
     */
    private function textList(mixed $values, int $limit, int $maxLength): array
    {
        if (! is_array($values)) {
            return [];
        }

        return collect($values)
            ->map(fn (mixed $value): string => $this->text($value, $maxLength))
            ->filter()
            ->unique()
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @param  array<array-key,mixed>  $values
     * @return array<array-key,mixed>
     */
    private function cleanArray(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = $this->cleanArray($value);
            } elseif (is_string($value)) {
                $values[$key] = $this->text($value, 500);
            }
        }

        return $values;
    }

    private function icon(mixed $value): string
    {
        $icon = is_string($value) ? trim($value) : '';

        return in_array($icon, self::SUPPORTED_ICONS, true) ? $icon : 'shield-check';
    }

    private function integer(mixed $value, int $fallback, int $minimum, int $maximum): int
    {
        if (! is_numeric($value)) {
            return $fallback;
        }

        return max($minimum, min($maximum, (int) $value));
    }
}
