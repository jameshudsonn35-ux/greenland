<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    private const LEGACY_QUESTION_RENAMES = [
        'What is Greenland?' => 'What is this marketplace?',
        'What services can I find on Greenland?' => 'What services are available?',
        'Can I pay a seller outside Greenland?' => 'Can I pay a seller outside the platform?',
        'Does Greenland hold payments in escrow?' => 'Does the platform hold payments in escrow?',
        'How can I start selling on Greenland?' => 'How can I start selling?',
        'Is crypto P2P available on Greenland now?' => 'Is crypto P2P available now?',
        'How can I contact Greenland support?' => 'How can I contact support?',
    ];

    public function run(): void
    {
        foreach (self::LEGACY_QUESTION_RENAMES as $legacyQuestion => $question) {
            Faq::query()
                ->where('question', $legacyQuestion)
                ->where('locale', 'en')
                ->update(['question' => $question]);
        }

        foreach ($this->faqs() as $index => $faq) {
            Faq::query()->updateOrCreate(
                [
                    'question' => $faq['question'],
                    'locale' => 'en',
                ],
                [
                    'category' => $faq['category'],
                    'answer' => $faq['answer'],
                    'is_published' => true,
                    'is_featured' => $faq['featured'],
                    'sort_order' => ($index + 1) * 10,
                ],
            );
        }
    }

    /**
     * @return list<array{category: string, question: string, answer: string, featured: bool}>
     */
    private function faqs(): array
    {
        return [
            [
                'category' => 'Getting started',
                'question' => 'What is this marketplace?',
                'answer' => 'It is a marketplace for digital products and services. Buyers can compare offers from sellers, place orders, and keep order details and conversations together. Available services, sellers, and payment methods depend on country and provider availability.',
                'featured' => true,
            ],
            [
                'category' => 'Getting started',
                'question' => 'What services are available?',
                'answer' => 'The catalog can include social marketing, temporary numbers, eSIMs, gift cards, proxies, domains, websites, mobile top-ups, subscriptions, and freelance services. Each category has its own terms and availability.',
                'featured' => true,
            ],
            [
                'category' => 'Getting started',
                'question' => 'Are all services available in every country?',
                'answer' => 'No. Availability depends on the service, provider, destination, and applicable rules. Check the offer details and eligibility requirements before placing an order.',
                'featured' => false,
            ],
            [
                'category' => 'Buying and orders',
                'question' => 'How do I choose the right offer?',
                'answer' => 'Compare what is included, the destination or supported service, delivery estimate, price, eligibility, and order terms. Ask for clarification before ordering if an important detail is missing.',
                'featured' => true,
            ],
            [
                'category' => 'Buying and orders',
                'question' => 'How do I place and follow an order?',
                'answer' => 'Choose an offer, review the final details shown at checkout, and follow the instructions in your order. Use the order page for status updates and related messages.',
                'featured' => false,
            ],
            [
                'category' => 'Buying and orders',
                'question' => 'What should I do if an order is late or different from the offer?',
                'answer' => 'Open the order and use the support or dispute option shown there as soon as possible, before any stated deadline. Keep relevant messages and delivery evidence with the order.',
                'featured' => true,
            ],
            [
                'category' => 'Buying and orders',
                'question' => 'Can I pay a seller outside the platform?',
                'answer' => 'Use the payment process published for the order. An off-platform payment may not be covered by the platform’s support or its dispute process.',
                'featured' => false,
            ],
            [
                'category' => 'Payments and wallet',
                'question' => 'Does the platform hold payments in escrow?',
                'answer' => 'Do not assume that a payment or displayed balance is escrow. A flow should only be described as escrow if the payment provider and legal structure explicitly support it. Check the terms for the specific order.',
                'featured' => true,
            ],
            [
                'category' => 'Payments and wallet',
                'question' => 'When will my payment, balance, or withdrawal be available?',
                'answer' => 'Availability and timing can depend on your country, currency, verification status, payment provider, and the terms of the transaction. Check the current status and details shown in your account.',
                'featured' => false,
            ],
            [
                'category' => 'Selling',
                'question' => 'How can I start selling?',
                'answer' => 'Create an account and complete the identity and eligibility checks requested for your location. Seller access and available categories may depend on review and local requirements.',
                'featured' => false,
            ],
            [
                'category' => 'Selling',
                'question' => 'Does seller verification guarantee a safe transaction?',
                'answer' => 'No. Verification helps establish identity and seller eligibility, but it cannot guarantee a listing, delivery, or outcome. Read the offer and terms before ordering.',
                'featured' => false,
            ],
            [
                'category' => 'Safety and account security',
                'question' => 'What information should I never share?',
                'answer' => 'Never share your password, one-time code, recovery code, private key, or seed phrase with a seller or someone claiming to be support. The support team will not need those credentials to help with an order.',
                'featured' => true,
            ],
            [
                'category' => 'Safety and account security',
                'question' => 'What details should I include when asking for help?',
                'answer' => 'Include the order reference, a short description of the issue, relevant dates, and evidence related to the order. Do not send passwords, one-time codes, recovery phrases, or full payment credentials.',
                'featured' => false,
            ],
            [
                'category' => 'Services',
                'question' => 'What should I check before ordering an eSIM or temporary number?',
                'answer' => 'Check country coverage, device or service compatibility, validity, delivery status, and the offer terms. Use temporary numbers only for lawful purposes and accounts you own or are authorized to manage.',
                'featured' => false,
            ],
            [
                'category' => 'Crypto P2P',
                'question' => 'Is crypto P2P available now?',
                'answer' => 'No. Crypto P2P is a preview and must remain unavailable until legal, compliance, and provider approvals are documented. Do not send money or crypto based on sample offers or demo screens.',
                'featured' => false,
            ],
            [
                'category' => 'Contact and support',
                'question' => 'How can I contact support?',
                'answer' => 'For an order issue, sign in and use the support options shown with that order. Public support email, phone, and hours appear in the contact section when they have been configured.',
                'featured' => true,
            ],
        ];
    }
}
