@foreach ($sections as $section)
    @if ($section['mode'] === 'page')
        <x-dynamic-component :component="$section['component']" :page="$section['page']" />
    @elseif ($section['mode'] === 'crypto-hero')
        <x-crypto.hero :section="$section['section']" :offers="$section['offers']" />
    @elseif ($section['mode'] === 'service-category')
        <x-service-category.page :service="$section['section']" />
    @else
        <x-dynamic-component :component="$section['component']" :section="$section['section']" />
    @endif
@endforeach