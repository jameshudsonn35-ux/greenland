<x-error-page
    :code="$exception->getStatusCode()"
    :eyebrow="__('Request unavailable')"
    :title="__('That request could not be completed.')"
    :description="__('Check the link and try again, or return to :site to continue.', ['site' => setting('site.name', config('app.name', 'Greenland'))])"
/>
