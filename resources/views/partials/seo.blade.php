{{-- Keys in the "inertia" attribute must match the head-key values in SeoHead.vue --}}
<title inertia="title">{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}" inertia="description">
<meta name="robots" content="{{ $seo['robots'] }}" inertia="robots">
<link rel="canonical" href="{{ $seo['canonical'] }}" inertia="canonical">
<meta property="og:type" content="website" inertia="og:type">
<meta property="og:site_name" content="{{ config('seo.site_name') }}" inertia="og:site_name">
<meta property="og:title" content="{{ $seo['title'] }}" inertia="og:title">
<meta property="og:description" content="{{ $seo['description'] }}" inertia="og:description">
<meta property="og:url" content="{{ $seo['canonical'] }}" inertia="og:url">
<meta property="og:image" content="{{ $seo['image'] }}" inertia="og:image">
<meta name="twitter:card" content="summary_large_image" inertia="twitter:card">
<meta name="twitter:title" content="{{ $seo['title'] }}" inertia="twitter:title">
<meta name="twitter:description" content="{{ $seo['description'] }}" inertia="twitter:description">
<meta name="twitter:image" content="{{ $seo['image'] }}" inertia="twitter:image">
@isset($seo['jsonLd'])
<script type="application/ld+json" inertia="json-ld">{!! json_encode($seo['jsonLd'], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endisset
