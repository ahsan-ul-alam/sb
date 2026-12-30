@php
    use App\Support\SiteContent as C;
    use App\Support\SiteSchema;

    $it = $items;
    $home = url('/');
    $title = C::plain($s['meta_title']);
    $ogTitle = C::plain($s['og_title'] ?: $s['meta_title']);
    $ogDesc = $s['og_description'] ?: $s['meta_description'];
    $ogImg = C::ogImage($s);
    $sym = $s['currency_symbol'];
    $safeUrl = fn ($u) => preg_match('~^(https?://|/|#|mailto:|tel:)~i', (string) $u) ? $u : '#';
    $favicon = $s['logo_url'] ?: 'data:image/svg+xml,'.rawurlencode("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='#f5a300'/><text x='50' y='68' font-size='56' text-anchor='middle'>{$s['brand_icon']}</text></svg>");
    $on = fn ($k) => (bool) ($s['show_'.$k] ?? true);
    $svOn = $on('services') && ! empty($it['service']);
    $first = $on('store') ? ($products[0] ?? null) : null;
    // structured data must only describe content that is actually visible
    $ldItems = $it;
    if (! $on('services')) { unset($ldItems['service']); }
    if (! $on('faq')) { unset($ldItems['faq']); }
    $ldProducts = $on('store') ? $products : [];
    $registerUrl = route('login').'?tab=register';
    $brandMark = $s['logo_url'] ? '<img src="'.e($s['logo_url']).'" alt="'.e($s['brand_name']).'" data-icon="'.e($s['brand_icon']).'">' : '<i>'.e($s['brand_icon']).'</i>';
    $lock = SiteSchema::LOCK_ICON;
    // the highlighted headline word can rotate, but only when the word list belongs to this headline
    $words = array_values(array_filter(array_map('trim', explode(',', $s['hero_words'] ?? ''))));
    preg_match('/\*(.+?)\*/u', $s['hero_title'], $marked);
    $rotates = count($words) > 1 && mb_strtolower($words[0]) === mb_strtolower($marked[1] ?? '');
    $columns = collect($it['footer_link'] ?? [])->groupBy('column');
    $socials = ['Facebook' => 'social_facebook', 'Instagram' => 'social_instagram', 'X' => 'social_x', 'LinkedIn' => 'social_linkedin', 'YouTube' => 'social_youtube', 'TikTok' => 'social_tiktok'];
    $testis = collect($it['testimonial'] ?? []);
    $featured = $testis->firstWhere('featured', true) ?? $testis->first();
    $others = $testis->reject(fn ($t) => $t === $featured)->values();
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', $s['locale']) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title }}</title>
<meta name="description" content="{{ $s['meta_description'] }}">
@if ($s['meta_keywords'])<meta name="keywords" content="{{ $s['meta_keywords'] }}">@endif
<meta name="robots" content="{{ $s['robots'] }}, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
<link rel="canonical" href="{{ $safeUrl($s['canonical_url'] ?: $home) }}">
<meta name="theme-color" content="{{ $s['theme_color'] }}">
@if ($s['google_verification'])<meta name="google-site-verification" content="{{ $s['google_verification'] }}">@endif
@if ($s['bing_verification'])<meta name="msvalidate.01" content="{{ $s['bing_verification'] }}">@endif
<meta name="author" content="{{ $s['brand_name'] }}">
<link rel="icon" href="{{ $favicon }}">
<link rel="apple-touch-icon" href="{{ $s['logo_url'] ?: $ogImg }}">

<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $s['brand_name'] }}">
<meta property="og:locale" content="{{ $s['locale'] }}">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDesc }}">
<meta property="og:url" content="{{ $home }}">
<meta property="og:image" content="{{ $ogImg }}">
<meta property="og:image:alt" content="{{ $s['brand_name'] }} — {{ C::plain($s['hero_title']) }}">
@unless ($s['og_image_url'])<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">@endunless
<meta name="twitter:card" content="summary_large_image">
@if ($s['twitter_handle'])<meta name="twitter:site" content="{{ $s['twitter_handle'] }}"><meta name="twitter:creator" content="{{ $s['twitter_handle'] }}">@endif
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $ogDesc }}">
<meta name="twitter:image" content="{{ $ogImg }}">
<script type="application/ld+json">{!! C::jsonLd(['s' => $s, 'items' => $ldItems, 'products' => $ldProducts]) !!}</script>

<meta name="csrf-token" content="{{ csrf_token() }}">
<script>document.documentElement.classList.add('js');try{if(localStorage.getItem('theme')==='dark')document.documentElement.setAttribute('data-theme','dark')}catch(e){}</script>
<link rel="preload" href="/fonts/archivo-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="@v('css/app.css')">
<link rel="stylesheet" href="@v('css/landing.css')">
</head>
<body class="lp">

<nav class="lp-nav" aria-label="Main">
  <div class="bar">
    <div class="nav-l">
      <button type="button" class="theme-btn menu-btn" id="menuBtn" aria-label="Open menu" aria-expanded="false" aria-controls="navList"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h16M4 16h16"/></svg></button>
      <a href="/" class="logo" aria-label="{{ $s['brand_name'] }} home">{!! $brandMark !!}@unless ($s['logo_url']) {{ $s['brand_name'] }}@endunless</a>
    </div>
    <ul id="navList">
      <li class="drawer-head">
        <a href="/" class="logo" aria-label="{{ $s['brand_name'] }} home">{!! $brandMark !!}@unless ($s['logo_url']) {{ $s['brand_name'] }}@endunless</a>
        <button type="button" class="theme-btn" id="menuClose" aria-label="Close menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
      </li>
      @if ($svOn)<li><a href="#services">Services</a></li>@endif
      @if ($on('process') && !empty($it['step']))<li><a href="#process">Process</a></li>@endif
      @if ($on('store'))<li><a href="#store">Store</a></li>@endif
      @if ($on('work') && !empty($it['case']))<li><a href="#work">Work</a></li>@endif
      @if ($on('team') && !empty($it['team']))<li><a href="#team">Team</a></li>@endif
      @if ($on('faq') && !empty($it['faq']))<li><a href="#faq">FAQ</a></li>@endif
      {{-- account links live in the mobile menu because the header buttons are hidden on phones --}}
      @auth
        <li class="mob"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      @else
        <li class="mob"><a href="{{ route('login') }}">Login</a></li>
        <li class="mob"><a href="{{ $registerUrl }}">Register</a></li>
      @endauth
    </ul>
    <div class="nav-r">
      <button type="button" class="theme-btn" data-theme-toggle aria-label="Switch to dark mode"></button>
      @auth
        <a class="btn sm dark" href="{{ route('dashboard') }}">Dashboard</a>
      @else
        <a class="btn sm ghost" href="{{ route('login') }}">Login</a><a class="btn sm dark" href="{{ $registerUrl }}">Register</a>
      @endauth
    </div>
  </div>
  <div class="nav-overlay" id="navOverlay"></div>
</nav>

<main>
{{-- HERO --}}
@if ($on('hero'))
<section class="lp-hero">
  <div class="wrap hero-copy">
    @if ($s['hero_chip'])<span class="chip rv">@if ($s['hero_badge'])<i>{{ $s['hero_badge'] }}</i>@endif {{ $s['hero_chip'] }}</span>@endif
    <h1 @if ($rotates) data-words="{{ json_encode($words) }}" aria-label="{{ C::plain($s['hero_title']) }}" @endif>{{ C::emph($s['hero_title'], '<span class="mark">', '</span>') }}</h1>
    <p class="lead rv" style="--d:.35s">{{ $s['hero_lead'] }}</p>
    <div class="cta-row rv" style="--d:.45s">
      <a class="btn lg" href="{{ $member ? route('dashboard') : $registerUrl }}">{{ $s['hero_cta1'] }}</a>
      @if ($svOn)<a class="btn lg ghost" href="#services">{{ $s['hero_cta2'] }}</a>@endif
    </div>
    @if ($s['hero_proof'])<p class="proof rv" style="--d:.55s">{{ $s['hero_proof'] }}</p>@endif
  </div>
  <canvas class="lattice" data-lattice="right" aria-hidden="true"></canvas>
  <div class="wrap">
    <div class="dock rv" style="--d:.7s">
      <div class="fig"><b>{{ $s['hero_chip_a_value'] }}</b><span class="lab"><em aria-hidden="true">{{ $s['hero_chip_a_icon'] }}</em>{{ $s['hero_chip_a_label'] }}</span></div>
      <div class="fig"><b>{{ $s['hero_chip_b_value'] }}</b><span class="lab"><em aria-hidden="true">{{ $s['hero_chip_b_icon'] }}</em>{{ $s['hero_chip_b_label'] }}</span></div>
      <div>
        <b>{{ $s['hero_board_title'] }}</b>
        <div class="sw" aria-hidden="true"><span style="background:{{ $s['theme_color'] }}"></span><span style="background:#0e1216"></span><span style="background:#d9dee2"></span><span style="background:#8a5a00"></span></div>
        <small>{{ $s['hero_board_font'] }}</small><small>{{ $s['hero_board_voice'] }}</small>
      </div>
      @if ($first)
      <div class="prodline">
        <div class="img" aria-hidden="true">@if ($first['image_url'])<img src="{{ $first['image_url'] }}" alt="" data-name="{{ $first['name'] }}" width="64" height="72">@else<span class="ph" aria-hidden="true"><b>{{ mb_strtoupper(mb_substr($first['name'], 0, 1)) }}</b></span>@endif</div>
        <div>
          <b>{{ $first['name'] }}</b>
          @if ($member)<small>{{ $sym }}{{ number_format($first['price'], 2) }}, in catalog</small>@else<small>Members only pricing</small>@endif
        </div>
      </div>
      @endif
    </div>
  </div>
</section>
@else
<div class="hspace"></div>
@endif

{{-- INDUSTRIES STRIP --}}
@if ($on('industries') && !empty($it['industry']))
<div class="marq" aria-hidden="true">
  <div class="tr">
    @foreach (range(1, 4) as $_)
      @foreach ($it['industry'] as $row)<span>{{ $row['name'] }}</span>@endforeach
    @endforeach
  </div>
</div>
@endif

{{-- STATS --}}
@if ($on('stats') && !empty($it['stat']))
<section>
  <div class="wrap kp">
    @foreach ($it['stat'] as $i => $row)
      <div class="rv" style="--d:{{ $i * .08 }}s"><b data-count="{{ $row['value'] }}" data-suffix="{{ $row['suffix'] ?? '' }}" data-dec="{{ (int) ($row['decimals'] ?? 0) }}">{{ $row['value'] }}{{ $row['suffix'] ?? '' }}</b><span>{{ $row['label'] }}</span></div>
    @endforeach
  </div>
</section>
@endif

{{-- SERVICES --}}
@if ($svOn)
<section class="sv" id="services">
  <div class="wrap">
    <span class="eyebrow">{{ $s['services_eyebrow'] }}</span>
    <h2 class="h2">{{ C::emph($s['services_title']) }}</h2>
    <p class="sub">{{ $s['services_sub'] }}</p>
    <div class="bento">
      @foreach ($it['service'] as $i => $sv)
        @php
          $cls = ['dark' => 'dk', 'accent' => 'yl'][$sv['style'] ?? 'light'] ?? '';
          $w = ['3' => 'w3', '4' => 'w4'][$sv['span'] ?? '2'] ?? '';
          $tags = array_filter(array_map('trim', explode(',', $sv['tags'] ?? '')));
        @endphp
        <article class="tile {{ $cls }} {{ $w }} rv" style="--d:{{ ($i % 3) * .08 }}s">
          <div class="ic"><svg viewBox="0 0 24 24" aria-hidden="true">{!! SiteSchema::ICONS[$sv['icon'] ?? 'star'] ?? SiteSchema::ICONS['star'] !!}</svg></div>
          <h3>{{ $sv['title'] }}</h3>
          <p>{{ $sv['description'] }}</p>
          @if ($tags)<ul>@foreach ($tags as $t)<li>{{ $t }}</li>@endforeach</ul>@endif
        </article>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- PROCESS --}}
@if ($on('process') && !empty($it['step']))
<section class="pr" id="process">
  <div class="wrap">
    <div class="pr-head">
      <span class="eyebrow">{{ $s['process_eyebrow'] }}</span>
      <h2 class="h2">{{ C::emph($s['process_title']) }}</h2>
      <p class="sub">{{ $s['process_sub'] }}</p>
      <div class="roll" aria-hidden="true"><div class="reel">@foreach ($it['step'] as $i => $st)<span>{{ $i + 1 }}</span>@endforeach</div></div>
    </div>
    <div class="tl">
      @foreach ($it['step'] as $st)
        <div class="st2"><h3>{{ $st['title'] }}</h3><p>{{ $st['description'] }}</p>@if (!empty($st['timing']))<small>{{ $st['timing'] }}</small>@endif</div>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- STORE --}}
@if ($on('store'))
<section class="sh" id="store">
  <div class="wrap">
    <div class="sh-head">
      <div>
        <span class="eyebrow">{{ $s['store_eyebrow'] }}</span>
        <h2 class="h2" style="margin-bottom:0">{{ C::emph($s['store_title']) }}</h2>
      </div>
      <a class="btn dark" href="{{ $member ? route('dashboard') : $registerUrl }}">{{ $member ? 'Open my dashboard' : $s['store_button'] }}</a>
    </div>

    @unless ($member)
      <div class="gate rv">{!! $lock !!}<div><b>Prices and details are for members only.</b><br><span>Create a free account to unlock full product details, select products and send purchase requests.</span></div><a class="btn" href="{{ $registerUrl }}">Register free</a></div>
    @endunless

    @if ($products)
      <form class="finder" id="finder" role="search">
        <input type="search" name="q" placeholder="Search products" aria-label="Search products" maxlength="100" autocomplete="off">
        <select name="sort" aria-label="Sort products">
          <option value="newest">Newest first</option>
          <option value="name">Name A–Z</option>
          @if ($member)<option value="price_asc">Price, low to high</option><option value="price_desc">Price, high to low</option>@endif
        </select>
        <span class="found" id="found" role="status">{{ $productTotal }} {{ Str::plural('product', $productTotal) }}</span>
      </form>
      <div class="shop" id="shop">
        @include('product-cards', ['products' => $products, 'member' => $member, 'selected' => $selected ?? [], 'sym' => $sym, 'lock' => $lock, 'registerUrl' => $registerUrl])
      </div>
      <div class="more-row"><button type="button" class="btn ghost lg" id="more" @if ($productTotal <= count($products)) hidden @endif>Show more products</button></div>
    @else
      <p class="sub">Our catalog is being stocked — check back soon.</p>
    @endif
  </div>
</section>
@endif

{{-- WORK --}}
@if ($on('work') && !empty($it['case']))
<section class="wk" id="work">
  <div class="wrap">
    <span class="eyebrow">{{ $s['work_eyebrow'] }}</span>
    <h2 class="h2">{{ C::emph($s['work_title']) }}</h2>
    <div class="cases">
      @foreach ($it['case'] as $c)
        <article class="case rv"><div><small>{{ $c['category'] }}</small><h3>{{ $c['title'] }}</h3><p>{{ $c['description'] }}</p></div><div class="big">{{ $c['metric'] }}<span>{{ $c['metric_label'] }}</span></div></article>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- TEAM: each portrait is a tab that opens that member's message --}}
@if ($on('team') && !empty($it['team']))
<section class="tm" id="team">
  <div class="wrap">
    <div class="tm-head">
      <span class="eyebrow">{{ $s['team_eyebrow'] }}</span>
      <h2 class="h2">{{ C::emph($s['team_title']) }}</h2>
      <p class="sub">{{ $s['team_sub'] }}</p>
    </div>
    <div class="comb rv" role="tablist" aria-label="Team members">
      @foreach ($it['team'] as $i => $m)
        <button type="button" class="hx" role="tab" id="member-{{ $i }}" aria-controls="message-{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" aria-label="{{ $m['name'] }}{{ empty($m['role']) ? '' : ', '.$m['role'] }}">
          <span class="img">@if ($m['photo_url'])<img src="{{ $m['photo_url'] }}" alt="" data-name="{{ $m['name'] }}" loading="lazy">@else<span class="ph" aria-hidden="true"><b>{{ mb_strtoupper(mb_substr($m['name'], 0, 1)) }}</b></span>@endif</span>
          <span class="nm">{{ $m['name'] }}</span>
        </button>
      @endforeach
    </div>
    <div class="says">
      @foreach ($it['team'] as $i => $m)
        <figure class="say @if ($i === 0) on @endif" role="tabpanel" id="message-{{ $i }}" aria-labelledby="member-{{ $i }}">
          <blockquote>{{ $m['message'] }}</blockquote>
          <figcaption><b>{{ $m['name'] }}</b>@if (!empty($m['role']))<span>{{ $m['role'] }}</span>@endif @if (!empty($m['link']))<a href="{{ $safeUrl($m['link']) }}" target="_blank" rel="noopener noreferrer" aria-label="View {{ $m['name'] }}'s profile">View profile</a>@endif</figcaption>
        </figure>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- TESTIMONIALS --}}
@if ($featured && $on('testimonials'))
<section class="ts">
  <div class="wrap">
    <span class="eyebrow">{{ $s['testimonials_eyebrow'] }}</span>
    <h2 class="h2">{{ C::emph($s['testimonials_title']) }}</h2>
    <div class="tgrid">
      <figure class="big-q">
        <blockquote>{{ $featured['quote'] }}</blockquote>
        <figcaption class="who2"><i aria-hidden="true">{{ mb_strtoupper(mb_substr($featured['name'], 0, 1)) }}</i><div><b>{{ $featured['name'] }}</b>@if (!empty($featured['role']))<small>{{ $featured['role'] }}</small>@endif</div></figcaption>
      </figure>
      @foreach ($others as $i => $t)
        <figure class="sm-q rv" style="--d:{{ ($i % 2) * .1 }}s"><blockquote><p>{{ $t['quote'] }}</p></blockquote><figcaption class="who2"><i aria-hidden="true">{{ mb_strtoupper(mb_substr($t['name'], 0, 1)) }}</i><div><b>{{ $t['name'] }}</b>@if (!empty($t['role']))<small>{{ $t['role'] }}</small>@endif</div></figcaption></figure>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- FAQ --}}
@if ($on('faq') && !empty($it['faq']))
<section class="fq" id="faq">
  <div class="wrap">
    <div>
      <span class="eyebrow">{{ $s['faq_eyebrow'] }}</span>
      <h2 class="h2">{{ C::emph($s['faq_title']) }}</h2>
      <p class="sub">{{ $s['faq_sub'] }}</p>
    </div>
    <div class="rv">
      @foreach ($it['faq'] as $i => $q)
        <details name="faq" @if ($i === 0) open @endif><summary>{{ $q['question'] }}</summary><p>{{ $q['answer'] }}</p></details>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- CTA --}}
@if ($on('cta'))
<section class="fin">
  <canvas class="lattice" data-lattice="right" aria-hidden="true"></canvas>
  <div class="wrap">
    <div class="box">
      <h2>{{ C::emph($s['cta_title']) }}</h2>
      <p class="rv" style="--d:.2s">{{ $s['cta_text'] }}</p>
      <div class="cta-row rv" style="--d:.3s">
        <a class="btn lg" href="{{ $member ? route('dashboard') : $registerUrl }}">{{ $s['cta_btn1'] }}</a>
        @if ($svOn)<a class="btn lg ghost" href="#services">{{ $s['cta_btn2'] }}</a>@endif
      </div>
    </div>
  </div>
</section>
@endif
</main>

{{-- FOOTER --}}
<footer class="lp-foot">
  <div class="wrap">
    @if ($on('newsletter'))
    <div class="news">
      <div><h3>{{ $s['footer_news_title'] }}</h3><p>{{ $s['footer_news_text'] }}</p></div>
      <form id="newsForm" novalidate>
        <input type="email" name="email" placeholder="you@company.com" aria-label="Email address" required autocomplete="email">
        <button class="btn">Subscribe</button>
        <div class="msg" id="newsMsg" role="status"></div>
      </form>
    </div>
    @endif

    <div class="fg">
      <div id="contact">
        <a href="/" class="logo">{!! $brandMark !!} {{ $s['brand_name'] }}</a>
        <p class="about">{{ $s['footer_about'] }}</p>
        <address>
          @if ($s['email'])<a href="mailto:{{ $s['email'] }}">{{ $s['email'] }}</a>@endif
          @if ($s['phone'])<a href="tel:{{ preg_replace('/[^\d+]/', '', $s['phone']) }}">{{ $s['phone'] }}</a>@endif
          @if ($s['address'])<span>{{ $s['address'] }}</span>@endif
        </address>
        <div class="soc">
          @foreach ($socials as $label => $key)
            @if ($s[$key])<a href="{{ $safeUrl($s[$key]) }}" target="_blank" rel="noopener noreferrer me">{{ $label }}</a>@endif
          @endforeach
        </div>
      </div>
      @foreach ($columns as $heading => $links)
        <div><h4>{{ $heading }}</h4>@foreach ($links as $l)<a href="{{ $safeUrl($l['url']) }}">{{ $l['label'] }}</a>@endforeach</div>
      @endforeach
    </div>

    <div class="bt">
      <span>© {{ date('Y') }} {{ $s['brand_name'] }}. {{ $s['footer_copyright'] }}</span>
      <span>{{ $s['tagline'] }}</span>
      <a href="#top" class="totop">Back to top</a>
    </div>
  </div>
</footer>

<script src="@v('js/theme.js')" defer></script>
<script src="@v('js/images.js')" defer></script>
<script src="@v('js/lattice.js')" defer></script>
{{-- without this script nothing would reveal the animated content, so drop the hidden start states if it fails --}}
<script src="@v('js/landing.js')" defer onerror="document.documentElement.classList.remove('js')"></script>
</body>
</html>
