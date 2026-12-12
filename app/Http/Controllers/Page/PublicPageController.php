<?php

namespace App\Http\Controllers\Page;

use App\Http\Controllers\Controller;
use App\Models\Page;

abstract class PublicPageController extends Controller
{
    protected function publishedPage(string $slug): ?Page
    {
        $page = Page::withTrashed()->where('slug', $slug)->first();

        if ($page === null) {
            return null;
        }

        abort_if(
            $page->trashed()
            || ! $page->is_published
            || ($page->published_at !== null && $page->published_at->isFuture()),
            404,
        );

        return $page;
    }

    /**
     * @param  array<string, mixed>  $defaults
     * @return array{title:mixed,description:mixed}
     */
    protected function metadata(?Page $page, array $defaults): array
    {
        return [
            'title' => filled($page?->meta_title) ? $page->meta_title : ($defaults['title'] ?? null),
            'description' => filled($page?->meta_description)
                ? $page->meta_description
                : ($defaults['description'] ?? null),
        ];
    }
}
