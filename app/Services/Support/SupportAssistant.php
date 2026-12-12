<?php

namespace App\Services\Support;

use App\Models\Faq;
use Illuminate\Support\Str;

class SupportAssistant
{
    /**
     * @return array{body: string, source: string, meta: array<string, mixed>}
     */
    public function answer(string $question): array
    {
        $questionTokens = $this->tokens($question);
        $threshold = setting('support.ai_escalation_confidence', 0.70);
        $threshold = is_numeric($threshold) ? min(1, max(0, (float) $threshold)) : 0.70;

        if (\count($questionTokens) < 2) {
            return $this->fallback();
        }

        $locales = array_values(array_unique([app()->getLocale(), 'en']));
        $aliases = (array) config('support_assistant.faq_aliases', []);
        $bestFaq = null;
        $bestScore = 0.0;

        foreach (Faq::query()->published()->whereIn('locale', $locales)->get(['id', 'question', 'answer']) as $faq) {
            $faqTokens = array_values(array_unique([
                ...$this->tokens($faq->question),
                ...$this->tokens(implode(' ', (array) ($aliases[$faq->question] ?? []))),
            ]));
            $overlap = \count(array_intersect($questionTokens, $faqTokens));
            $score = $overlap / \count($questionTokens);

            if ($score > $bestScore) {
                $bestFaq = $faq;
                $bestScore = $score;
            }
        }

        if ($bestFaq === null || $bestScore < $threshold) {
            return $this->fallback();
        }

        return [
            'body' => $bestFaq->answer."\n\n".__('Answers are based on approved help content.'),
            'source' => 'faq',
            'meta' => [
                'faq_id' => $bestFaq->getKey(),
                'confidence' => round($bestScore, 2),
                'needs_human' => false,
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private function tokens(string $text): array
    {
        $stopWords = [
            'a', 'about', 'and', 'are', 'can', 'do', 'does', 'for', 'from', 'how', 'i', 'in',
            'is', 'it', 'me', 'my', 'of', 'on', 'or', 'the', 'to', 'what', 'when', 'where',
            'which', 'who', 'why', 'with', 'you', 'your',
        ];
        $parts = preg_split('/[^\p{L}\p{N}]+/u', Str::lower($text), -1, PREG_SPLIT_NO_EMPTY);

        if ($parts === false) {
            return [];
        }

        $tokens = [];

        foreach ($parts as $part) {
            $token = mb_strlen($part) > 4 && str_ends_with($part, 's')
                ? mb_substr($part, 0, -1)
                : $part;

            if (mb_strlen($token) >= 3 && ! \in_array($token, $stopWords, true)) {
                $tokens[] = $token;
            }
        }

        return array_values(array_unique($tokens));
    }

    /**
     * @return array{body: string, source: string, meta: array<string, mixed>}
     */
    private function fallback(): array
    {
        return [
            'body' => __('I could not find a reliable answer to that. Choose “Talk to a person” below and our support team will follow up.'),
            'source' => 'fallback',
            'meta' => ['needs_human' => true],
        ];
    }
}
