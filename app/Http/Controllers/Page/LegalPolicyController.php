<?php

namespace App\Http\Controllers\Page;

use App\Http\Controllers\Controller;
use App\Models\Policy;
use Illuminate\Contracts\View\View;

class LegalPolicyController extends Controller
{
    public function index(): View
    {
        $page = (array) config('greenland.legal_page', []);
        $policies = Policy::query()
            ->published()
            ->forLocale(app()->getLocale())
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get([
                'id',
                'slug',
                'title',
                'subtitle',
                'summary',
                'version',
                'effective_date',
                'requires_acceptance',
            ]);

        return view('legal.index', [
            'page' => $page,
            'policies' => $policies,
        ]);
    }

    public function show(string $slug): View
    {
        $locale = app()->getLocale();
        $policy = Policy::query()
            ->published()
            ->forLocale($locale)
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedPolicies = Policy::query()
            ->published()
            ->forLocale($locale)
            ->where('id', '!=', $policy->getKey())
            ->orderBy('sort_order')
            ->orderBy('title')
            ->limit(5)
            ->get(['id', 'slug', 'title', 'summary']);

        return view('legal.show', [
            'policy' => $policy,
            'relatedPolicies' => $relatedPolicies,
            'metaTitle' => $policy->meta_title ?: $policy->title,
            'metaDescription' => $policy->meta_description
                ?: $policy->summary
                ?: (string) config('greenland.legal_page.meta.description'),
        ]);
    }
}
