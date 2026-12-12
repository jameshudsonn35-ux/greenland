<x-error-page
    :code="$exception->getStatusCode()"
    :eyebrow="__('Temporary issue')"
    :title="__('We are having trouble on our end.')"
    :description="__('Please try again in a moment. If the issue continues, visit our help center.')"
/>
