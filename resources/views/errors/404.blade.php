<x-error-page
    code="404"
    :eyebrow="__('Page not found')"
    :title="__('We could not find that page.')"
    :description="__('The link may be out of date, or the page may have moved. Head back to :site or visit our help center.', ['site' => setting('site.name', config('app.name', 'Greenland'))])"
/>
