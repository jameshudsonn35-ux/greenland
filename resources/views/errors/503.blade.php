<x-error-page
    code="503"
    :eyebrow="__('Temporarily unavailable')"
    :title="__(':site is taking a short break.', ['site' => setting('site.name', config('app.name', 'Greenland'))])"
    :description="__('We cannot complete your request right now. Please try again shortly.')"
/>
