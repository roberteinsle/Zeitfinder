@php
    $indexable = $settings->indexing_enabled && $page->isIndexable();
    // Versioned like the favicons: images are cached as immutable.
    $image = asset('og-image.png').'?v='.substr((string) md5_file(public_path('og-image.png')), 0, 8);
    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => array_values(array_filter([
            [
                '@type' => 'WebSite',
                'name' => $settings->siteName(),
                'url' => route('home'),
                'description' => $settings->homeDescription(),
                'inLanguage' => 'de-DE',
            ],
            [
                '@type' => 'WebApplication',
                'name' => $settings->siteName(),
                'url' => route('home'),
                'description' => $settings->homeDescription(),
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web',
                'inLanguage' => 'de-DE',
                'image' => $image,
                'isAccessibleForFree' => true,
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            ],
            [
                '@type' => 'FAQPage',
                'url' => route('home'),
                'inLanguage' => 'de-DE',
                'mainEntity' => array_map(fn (array $entry) => [
                    '@type' => 'Question',
                    'name' => $entry['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $entry['answer']],
                ], \App\Support\HomeFaq::entries()),
            ],
            $settings->organization_name ? [
                '@type' => 'Organization',
                'name' => $settings->organization_name,
                'url' => route('home'),
            ] : null,
        ])),
    ];
@endphp
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ $robots }}">
@if ($indexable)
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:url" content="{{ url()->current() }}">
@endif
    {{-- Link preview, also for polls: messengers show the title that is in <title> anyway. No og:url there. --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $settings->siteName() }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:locale" content="de_DE">
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ __('Zeitfinder: kostenlose Terminumfrage, abstimmen ohne Konto') }}">
    <meta name="twitter:card" content="summary_large_image">
@if ($indexable && $isHome)
    {{-- JSON data block (not executed); JSON_HEX_TAG keeps "</script>" out of the content. --}}
    <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) !!}</script>
@endif
