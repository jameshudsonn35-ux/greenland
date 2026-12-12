<?php

namespace App\Http\Controllers\Page;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HelpController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:60'],
        ]);
        $searchTerm = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';
        $category = is_string($filters['category'] ?? null) ? $filters['category'] : null;
        $locale = app()->getLocale();

        $publishedFaqCategories = Faq::query()
            ->published()
            ->inLocale($locale)
            ->get(['category']);
        $faqCount = $publishedFaqCategories->count();
        $categories = $publishedFaqCategories
            ->pluck('category')
            ->filter()
            ->unique()
            ->values();

        $faqs = Faq::query()
            ->published()
            ->inLocale($locale)
            ->search($searchTerm)
            ->inCategory($category)
            ->get(['id', 'category', 'question', 'answer', 'is_featured']);

        $supportEmail = setting_public('site.support_email');
        $supportEmail = is_string($supportEmail) && filter_var($supportEmail, FILTER_VALIDATE_EMAIL)
            ? trim($supportEmail)
            : null;

        $supportPhone = setting_public('site.support_phone');
        $supportPhone = is_string($supportPhone) && filled($supportPhone) ? trim($supportPhone) : null;
        $supportPhoneLink = null;

        if ($supportPhone !== null && preg_match('/\A\+?[0-9().\-\s]+\z/', $supportPhone) === 1) {
            $phoneLink = preg_replace('/[^0-9+]/', '', $supportPhone);
            $supportPhoneLink = is_string($phoneLink) && preg_match('/\d/', $phoneLink) === 1
                ? $phoneLink
                : null;
        }

        $supportPhone = $supportPhoneLink === null ? null : $supportPhone;

        $supportBusinessHours = setting_public('support.business_hours');
        $supportBusinessHours = is_string($supportBusinessHours) && filled($supportBusinessHours)
            ? trim($supportBusinessHours)
            : null;

        return view('help', [
            'page' => (array) config('greenland.help_page', []),
            'faqs' => $faqs,
            'faqCount' => $faqCount,
            'categories' => $categories,
            'searchTerm' => $searchTerm,
            'selectedCategory' => $category,
            'supportEnabled' => setting_bool('support.enabled', true),
            'supportEmail' => $supportEmail,
            'supportPhone' => $supportPhone,
            'supportPhoneLink' => $supportPhoneLink,
            'supportBusinessHours' => $supportBusinessHours,
            'supportUrl' => auth()->check() ? route('support.index') : route('login'),
        ]);
    }
}
