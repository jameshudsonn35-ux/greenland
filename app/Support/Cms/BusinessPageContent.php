<?php

namespace App\Support\Cms;

use App\Models\PageSection;
use App\Models\PageSectionItem;
use App\Support\Cms\Concerns\SanitizesContent;

class BusinessPageContent
{
    use SanitizesContent;

    private const SECTION_KEYS = [
        'hero' => 'business-hero',
        'benefits' => 'business-benefits',
        'advantages' => 'business-advantages',
        'crypto_preview' => 'business-crypto-preview',
        'pricing' => 'business-pricing',
        'faq' => 'business-faq',
    ];

    private const SUPPORTED_ICONS = [
        'arrow-up',
        'banknote',
        'building-storefront',
        'check',
        'credit-card',
        'gift',
        'globe',
        'link',
        'message-circle',
        'shield-check',
        'store',
        'tag',
        'users',
        'wallet',
        'webhook',
        'zap',
    ];

    /**
     * @return array{
     *     hero:array<string,mixed>,
     *     benefits:array<string,mixed>,
     *     advantages:array<string,mixed>,
     *     crypto_preview:array<string,mixed>,
     *     pricing:array<string,mixed>,
     *     faq:array<string,mixed>
     * }
     */
    public function resolve(string $pageSlug = 'business'): array
    {
        $defaults = (array) config('greenland.business_page', []);
        $sections = PageSection::query()
            ->whereIn('key', array_values(self::SECTION_KEYS))
            ->where('is_active', true)
            ->whereHas('page', fn ($query) => $query->where('slug', $pageSlug))
            ->with('activeItems')
            ->get()
            ->keyBy('key');

        $heroSection = $sections->get(self::SECTION_KEYS['hero']);
        $benefitsSection = $sections->get(self::SECTION_KEYS['benefits']);
        $advantagesSection = $sections->get(self::SECTION_KEYS['advantages']);
        $cryptoSection = $sections->get(self::SECTION_KEYS['crypto_preview']);
        $pricingSection = $sections->get(self::SECTION_KEYS['pricing']);
        $faqSection = $sections->get(self::SECTION_KEYS['faq']);

        return [
            'hero' => $this->hero(
                $this->settings((array) ($defaults['hero'] ?? []), $heroSection),
            ),
            'benefits' => $this->benefits(
                $this->settings((array) ($defaults['benefits'] ?? []), $benefitsSection),
                $benefitsSection,
            ),
            'advantages' => $this->advantages(
                $this->settings((array) ($defaults['advantages'] ?? []), $advantagesSection),
                $advantagesSection,
            ),
            'crypto_preview' => $this->cryptoPreview(
                $this->settings((array) ($defaults['crypto_preview'] ?? []), $cryptoSection),
                $cryptoSection,
            ),
            'pricing' => $this->pricing(
                $this->settings((array) ($defaults['pricing'] ?? []), $pricingSection),
                $pricingSection,
            ),
            'faq' => $this->faq(
                $this->settings((array) ($defaults['faq'] ?? []), $faqSection),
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
        $settings = $this->cleanArray($defaults);

        if ($section === null) {
            return ['source' => 'config'] + $settings;
        }

        $settings = array_merge($settings, $this->cleanArray((array) ($section->data ?? [])));

        if (filled($section->title)) {
            $settings['title'] = $this->text($section->title, 180);
        }

        if (filled($section->subtitle)) {
            $settings['description'] = $this->text($section->subtitle, 500);
        }

        return ['source' => 'database'] + $settings;
    }

    /**
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>
     */
    private function hero(array $settings): array
    {
        $orders = [];

        foreach ((array) ($settings['demo_orders'] ?? []) as $order) {
            if (! is_array($order)) {
                continue;
            }

            $orders[] = [
                'item' => $this->text($order['item'] ?? null, 80),
                'amount_cents' => $this->integer($order['amount_cents'] ?? null, 100, 1, 100000000),
                'color' => $this->color($order['color'] ?? null, '#229ed9'),
                'icon' => $this->icon($order['icon'] ?? null, 'gift'),
            ];
        }

        if ($orders === []) {
            $orders[] = [
                'item' => 'Sample order',
                'amount_cents' => 100,
                'color' => '#229ed9',
                'icon' => 'gift',
            ];
        }

        $orderStates = $this->textList($settings['order_states'] ?? [], 4, 60);
        $orderEvents = $this->textList($settings['order_events'] ?? [], 4, 40);
        $orderColors = $this->colorList($settings['order_colors'] ?? [], 4);

        if (count($orderStates) !== 4) {
            $orderStates = ['Waiting for payment', 'Payment held', 'Delivered', 'Released to you'];
        }

        if (count($orderEvents) !== 4) {
            $orderEvents = ['order.paid', 'order.paid', 'order.delivered', 'order.released'];
        }

        if (count($orderColors) !== 4) {
            $orderColors = ['#f59e0b', '#0ea5e9', '#a855f7', '#16a34a'];
        }

        return [
            'source' => $settings['source'],
            'eyebrow' => $this->text($settings['eyebrow'] ?? null, 80),
            'title' => $this->text($settings['title'] ?? null, 180),
            'description' => $this->text($settings['description'] ?? null, 500),
            'primary_cta' => $this->link($settings['primary_cta'] ?? null)
                ?? ['label' => 'Open business account', 'url' => '#'],
            'secondary_cta' => $this->link($settings['secondary_cta'] ?? null)
                ?? ['label' => 'Read the API docs', 'url' => '#'],
            'secondary_badge' => $this->text(data_get($settings, 'secondary_cta.badge'), 24),
            'claims' => $this->textList($settings['claims'] ?? [], 8, 80),
            'order_states' => $orderStates,
            'order_events' => $orderEvents,
            'order_colors' => $orderColors,
            'demo_orders' => array_slice($orders, 0, 6),
            'starting_balance_cents' => $this->integer($settings['starting_balance_cents'] ?? null, 124800, 0, 100000000000),
            'starting_hold_cents' => $this->integer($settings['starting_hold_cents'] ?? null, 0, 0, 100000000000),
            'fee_rate_percent' => $this->integer($settings['fee_rate_percent'] ?? null, 10, 0, 100),
            'currency_label' => $this->text($settings['currency_label'] ?? null, 120),
            'currencies' => $this->textList($settings['currencies'] ?? [], 12, 12),
            'demo_note' => $this->text($settings['demo_note'] ?? null, 240),
        ];
    }

    /**
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>
     */
    private function benefits(array $settings, ?PageSection $section): array
    {
        $rawCards = $this->items($section, 'benefit', (array) ($settings['cards'] ?? []));
        $cards = [];

        foreach ($rawCards as $card) {
            $title = $this->text($card['title'] ?? null, 100);

            if ($title === '') {
                continue;
            }

            $cards[] = [
                'icon' => $this->icon($card['icon'] ?? null, 'store'),
                'title' => $title,
                'text' => $this->text($card['text'] ?? null, 300),
                'preview' => $this->preview((array) ($card['preview'] ?? [])),
            ];
        }

        return [
            'source' => $settings['source'],
            'title' => $this->text($settings['title'] ?? null, 180),
            'description' => $this->text($settings['description'] ?? null, 400),
            'cards' => array_slice($cards, 0, 12),
            'guarantees' => $this->textList($settings['guarantees'] ?? [], 8, 120),
            'disclaimer' => $this->text($settings['disclaimer'] ?? null, 240),
        ];
    }

    /**
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>
     */
    private function advantages(array $settings, ?PageSection $section): array
    {
        $rawRows = $this->items($section, 'row', (array) ($settings['rows'] ?? []));
        $rows = [];

        foreach ($rawRows as $row) {
            $title = $this->text($row['title'] ?? null, 100);

            if ($title === '') {
                continue;
            }

            $rows[] = [
                'title' => $title,
                'greenland' => $this->text($row['greenland'] ?? null, 180),
                'diy' => $this->text($row['diy'] ?? null, 180),
            ];
        }

        return [
            'source' => $settings['source'],
            'title' => $this->text($settings['title'] ?? null, 180),
            'description' => $this->text($settings['description'] ?? null, 400),
            'rows' => array_slice($rows, 0, 20),
            'disclaimer' => $this->text($settings['disclaimer'] ?? null, 240),
        ];
    }

    /**
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>
     */
    private function cryptoPreview(array $settings, ?PageSection $section): array
    {
        $stats = [];

        foreach ((array) ($settings['stats'] ?? []) as $stat) {
            if (! is_array($stat)) {
                continue;
            }

            $stats[] = [
                'value' => $this->text($stat['value'] ?? null, 40),
                'label' => $this->text($stat['label'] ?? null, 80),
            ];
        }

        $offers = [];

        foreach ($this->items($section, 'offer', (array) ($settings['offers'] ?? [])) as $offer) {
            $name = $this->text($offer['name'] ?? $offer['title'] ?? null, 80);

            if ($name === '') {
                continue;
            }

            $offers[] = [
                'name' => $name,
                'initials' => $this->text($offer['initials'] ?? null, 4),
                'color' => $this->color($offer['color'] ?? null, '#16a34a'),
                'rating' => $this->integer($offer['rating'] ?? null, 95, 0, 100),
                'trades' => $this->integer($offer['trades'] ?? null, 0, 0, 100000000),
                'price' => $this->integer($offer['price'] ?? null, 1, 1, 100000000),
                'minimum' => $this->integer($offer['minimum'] ?? null, 1, 1, 100000000000),
                'maximum' => $this->integer($offer['maximum'] ?? null, 1, 1, 100000000000),
                'method' => $this->text($offer['method'] ?? null, 40),
            ];
        }

        $steps = [];

        foreach ($this->items($section, 'step', (array) ($settings['steps'] ?? [])) as $step) {
            $title = $this->text($step['title'] ?? null, 80);

            if ($title === '') {
                continue;
            }

            $steps[] = [
                'title' => $title,
                'text' => $this->text($step['text'] ?? null, 240),
                'duration_ms' => $this->integer($step['duration_ms'] ?? null, 1800, 300, 15000),
            ];
        }

        return [
            'source' => $settings['source'],
            'eyebrow' => $this->text($settings['eyebrow'] ?? null, 120),
            'title' => $this->text($settings['title'] ?? null, 180),
            'description' => $this->text($settings['description'] ?? null, 500),
            'notify_label' => $this->text($settings['notify_label'] ?? null, 60),
            'notify_success' => $this->text($settings['notify_success'] ?? null, 120),
            'stats' => array_slice($stats, 0, 6),
            'offers' => array_slice($offers, 0, 10),
            'total_usdt' => $this->integer($settings['total_usdt'] ?? null, 100, 1, 1000000),
            'currency' => $this->text($settings['currency'] ?? null, 12),
            'steps' => array_slice($steps, 0, 8),
            'offer_label' => $this->text($settings['offer_label'] ?? null, 60),
            'trade_label' => $this->text($settings['trade_label'] ?? null, 40),
            'ready_label' => $this->text($settings['ready_label'] ?? null, 40),
            'progress_label' => $this->text($settings['progress_label'] ?? null, 40),
            'complete_label' => $this->text($settings['complete_label'] ?? null, 40),
            'security_note' => $this->text($settings['security_note'] ?? null, 240),
            'disclaimer' => $this->text($settings['disclaimer'] ?? null, 240),
        ];
    }

    /**
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>
     */
    private function pricing(array $settings, ?PageSection $section): array
    {
        $features = [];

        foreach ($this->items($section, 'feature', (array) ($settings['features'] ?? [])) as $feature) {
            $title = $this->text($feature['title'] ?? null, 160);

            if ($title !== '') {
                $features[] = $title;
            }
        }

        $plans = [];

        foreach ($this->items($section, 'plan', (array) ($settings['plans'] ?? [])) as $plan) {
            $title = $this->text($plan['title'] ?? null, 60);

            if ($title === '') {
                continue;
            }

            $plans[] = [
                'title' => $title,
                'price' => $this->text($plan['price'] ?? null, 50),
            ];
        }

        $apiExample = $this->cleanArray((array) ($settings['api_example'] ?? []));

        return [
            'source' => $settings['source'],
            'title' => $this->text($settings['title'] ?? null, 160),
            'description' => $this->text($settings['description'] ?? null, 400),
            'features' => array_slice($features, 0, 12),
            'plans' => array_slice($plans, 0, 6),
            'sample_note' => $this->text($settings['sample_note'] ?? null, 120),
            'api_title' => $this->text($settings['api_title'] ?? null, 80),
            'api_endpoint' => $this->text($settings['api_endpoint'] ?? null, 100),
            'api_badge' => $this->text($settings['api_badge'] ?? null, 40),
            'api_example' => [
                'service' => $this->text($apiExample['service'] ?? null, 40),
                'plan' => $this->text($apiExample['plan'] ?? null, 80),
                'reference' => $this->text($apiExample['reference'] ?? null, 80),
            ],
            'api_comment' => $this->text($settings['api_comment'] ?? null, 160),
        ];
    }

    /**
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>
     */
    private function faq(array $settings, ?PageSection $section): array
    {
        $faqs = [];

        foreach ($this->items($section, 'faq', (array) ($settings['faqs'] ?? [])) as $faq) {
            $question = $this->text($faq['question'] ?? $faq['title'] ?? null, 180);
            $answer = $this->text($faq['answer'] ?? $faq['text'] ?? null, 500);

            if ($question !== '' && $answer !== '') {
                $faqs[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return [
            'source' => $settings['source'],
            'title' => $this->text($settings['title'] ?? null, 160),
            'description' => $this->text($settings['description'] ?? null, 300),
            'support_title' => $this->text($settings['support_title'] ?? null, 100),
            'support_description' => $this->text($settings['support_description'] ?? null, 200),
            'support_cta' => $this->link($settings['support_cta'] ?? null)
                ?? ['label' => 'Ask support', 'url' => '#'],
            'faqs' => array_slice($faqs, 0, 20),
            'cta_title' => $this->text($settings['cta_title'] ?? null, 120),
            'cta_description' => $this->text($settings['cta_description'] ?? null, 200),
            'cta_label' => $this->text($settings['cta_label'] ?? null, 60),
            'cta_url' => $this->url($settings['cta_url'] ?? null),
        ];
    }

    /**
     * @param  array<string,mixed>  $preview
     * @return array<string,mixed>
     */
    private function preview(array $preview): array
    {
        $preview = $this->cleanArray($preview);
        $kind = $preview['kind'] ?? null;

        if (! in_array($kind, ['store', 'balance', 'chips', 'events', 'payouts'], true)) {
            $kind = 'store';
        }

        $items = [];

        foreach ((array) ($preview['items'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $items[] = [
                'label' => $this->text($item['label'] ?? null, 100),
                'value' => $this->text($item['value'] ?? null, 60),
                'status' => $this->text($item['status'] ?? null, 12),
            ];
        }

        $rows = [];

        foreach ((array) ($preview['rows'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rows[] = [
                'label' => $this->text($row['label'] ?? null, 100),
                'value' => $this->text($row['value'] ?? null, 60),
            ];
        }

        return [
            'kind' => $kind,
            'avatar' => $this->text($preview['avatar'] ?? null, 4),
            'name' => $this->text($preview['name'] ?? null, 80),
            'url' => $this->text($preview['url'] ?? null, 120),
            'badge' => $this->text($preview['badge'] ?? null, 40),
            'label' => $this->text($preview['label'] ?? null, 80),
            'value' => $this->text($preview['value'] ?? null, 60),
            'available_label' => $this->text($preview['available_label'] ?? null, 60),
            'hold_label' => $this->text($preview['hold_label'] ?? null, 60),
            'available_percent' => $this->integer($preview['available_percent'] ?? null, 80, 0, 100),
            'rows' => array_slice($rows, 0, 8),
            'items' => array_slice($items, 0, 8),
        ];
    }

    /**
     * @param  array<int|string,mixed>  $fallback
     * @return array<int,array<string,mixed>>
     */
    private function items(?PageSection $section, string $type, array $fallback): array
    {
        if ($section === null) {
            return $this->arrayItems($fallback);
        }

        $items = [];

        foreach ($section->activeItems as $record) {
            if (! $record instanceof PageSectionItem) {
                continue;
            }

            $item = $this->cleanArray((array) ($record->data ?? []));

            if (($item['type'] ?? null) !== $type) {
                continue;
            }

            $item['title'] = $this->text($record->title, 180);
            $item['text'] = $this->text($record->subtitle, 500);

            if (filled($record->icon)) {
                $item['icon'] = $record->icon;
            }

            if (filled($record->color)) {
                $item['color'] = $record->color;
            }

            $items[] = $item;
        }

        return $items === [] ? $this->arrayItems($fallback) : $items;
    }

    /**
     * @param  array<int|string,mixed>  $items
     * @return array<int,array<string,mixed>>
     */
    private function arrayItems(array $items): array
    {
        return array_values(array_filter($this->cleanArray($items), 'is_array'));
    }

    /**
     * @param  array<int|string,mixed>  $values
     * @return array<int,string>
     */
    private function textList(mixed $values, int $limit, int $length): array
    {
        if (! is_array($values)) {
            return [];
        }

        $result = [];

        foreach (array_slice($values, 0, $limit) as $value) {
            $text = $this->text($value, $length);

            if ($text !== '') {
                $result[] = $text;
            }
        }

        return $result;
    }

    /**
     * @param  array<int|string,mixed>  $values
     * @return array<int,string>
     */
    private function colorList(mixed $values, int $limit): array
    {
        if (! is_array($values)) {
            return [];
        }

        $result = [];

        foreach (array_slice($values, 0, $limit) as $value) {
            $result[] = $this->color($value, '#16a34a');
        }

        return $result;
    }

    private function icon(mixed $value, string $fallback): string
    {
        return is_string($value) && in_array($value, self::SUPPORTED_ICONS, true)
            ? $value
            : $fallback;
    }

    private function integer(mixed $value, int $fallback, int $minimum, int $maximum): int
    {
        if (! is_numeric($value)) {
            return $fallback;
        }

        return min($maximum, max($minimum, (int) $value));
    }

    /**
     * @param  array<int|string,mixed>  $values
     * @return array<int|string,mixed>
     */
    private function cleanArray(array $values, int $depth = 0): array
    {
        if ($depth >= 5) {
            return [];
        }

        $clean = [];

        foreach (array_slice($values, 0, 100, true) as $key => $value) {
            if (is_array($value)) {
                $clean[$key] = $this->cleanArray($value, $depth + 1);
            } elseif (is_string($value)) {
                $clean[$key] = $this->text($value, 1000);
            } elseif (is_scalar($value) || $value === null) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
