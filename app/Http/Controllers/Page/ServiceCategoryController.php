<?php

namespace App\Http\Controllers\Page;

use App\Support\Cms\ServiceCategoryContent;
use Illuminate\Contracts\View\View;

class ServiceCategoryController extends PublicPageController
{
    public function __construct(private ServiceCategoryContent $serviceCategoryContent) {}

    public function __invoke(string $category): View
    {
        $page = $this->publishedPage('service-'.$category);
        $service = $this->serviceCategoryContent->resolve($category);

        abort_if($service === null, 404);

        return view('service-category', [
            'page' => $page,
            'service' => $service,
        ]);
    }
}
