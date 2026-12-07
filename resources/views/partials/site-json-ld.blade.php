{{-- Store and site-search structured data, rendered once in the layout. --}}
@php
    $home = Seo::absoluteUrl('/');
    $siteJsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'OnlineStore',
                '@id' => $home.'#store',
                'name' => Seo::SITE_NAME,
                'url' => $home,
                'logo' => Seo::absoluteUrl('/assets/logo.png'),
                'image' => Seo::absoluteUrl(Seo::OG_IMAGE),
                'description' => Seo::SITE_DESCRIPTION,
                'areaServed' => ['@type' => 'Country', 'name' => 'Bangladesh'],
                'currenciesAccepted' => 'BDT',
                'paymentAccepted' => 'Cash on delivery, mobile banking',
            ],
            [
                '@type' => 'WebSite',
                '@id' => $home.'#website',
                'name' => Seo::SITE_NAME,
                'url' => $home,
                'inLanguage' => 'en',
                'publisher' => ['@id' => $home.'#store'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('shop').'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! Seo::encodeJsonLd($siteJsonLd) !!}</script>
