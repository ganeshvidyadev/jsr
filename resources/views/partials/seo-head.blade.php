@php
    $seoTitle = $title ?? 'JSR Aviation | Helicopter & Private Charter Marketplace in India';
    $seoDescription = $description ?? 'JSR Aviation is India\'s helicopter charter and private aviation brokerage marketplace. Instant air-distance quotes, DGCA-approved NSOP operators, Char Dham Yatra, wedding helicopters, and corporate travel.';
    $seoKeywords = $keywords ?? 'helicopter charter India, JSR Aviation, private helicopter booking, Char Dham helicopter yatra, wedding helicopter entry, corporate helicopter charter, DGCA NSOP operators, helicopter quotation India';
    $seoCanonical = $canonical ?? url()->current();
    $seoRobots = $robots ?? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
    $seoOgType = $ogType ?? 'website';
    $seoOgImage = $ogImage ?? asset('images/logo.png');
    $seoSchema = $schema ?? null;
@endphp
<meta name="description" content="{{ $seoDescription }}">
<meta name="keywords" content="{{ $seoKeywords }}">
<meta name="author" content="JSR Aviation">
<meta name="robots" content="{{ $seoRobots }}">
<link rel="canonical" href="{{ $seoCanonical }}">
<link rel="sitemap" type="application/xml" title="Sitemap" href="{{ route('sitemap') }}">

<meta property="og:type" content="{{ $seoOgType }}">
<meta property="og:site_name" content="JSR Aviation">
<meta property="og:locale" content="en_IN">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta property="og:image" content="{{ $seoOgImage }}">
<meta property="og:image:alt" content="{{ $seoTitle }}">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoOgImage }}">

@if($seoSchema)
<script type="application/ld+json">{!! json_encode($seoSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
