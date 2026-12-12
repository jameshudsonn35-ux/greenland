<x-error-page
    code="419"
    :eyebrow="__('Session expired')"
    :title="__('Your session has expired.')"
    :description="__('For your security, this session is no longer active. Return to :site and try your action again.', ['site' => setting('site.name', config('app.name', 'Greenland'))])"
/>
