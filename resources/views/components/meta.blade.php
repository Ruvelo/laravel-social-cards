<meta property="og:type" content="{{ $ogType }}">
<meta property="og:title" content="{{ $card->title }}">
@if ($card->description !== null)
<meta property="og:description" content="{{ $card->description }}">
@endif
<meta property="og:url" content="{{ $pageUrl }}">
@if ($ogSiteName !== null)
<meta property="og:site_name" content="{{ $ogSiteName }}">
@endif
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ $imageAlt }}">
<meta name="twitter:card" content="summary_large_image">
@if ($twitterSite !== null)
<meta name="twitter:site" content="{{ $twitterSite }}">
@endif
<meta name="twitter:title" content="{{ $card->title }}">
@if ($card->description !== null)
<meta name="twitter:description" content="{{ $card->description }}">
@endif
<meta name="twitter:image" content="{{ $image }}">
<meta name="twitter:image:alt" content="{{ $imageAlt }}">
