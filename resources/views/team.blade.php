@php
    use App\Support\SiteContent as C;
    use App\Support\SiteSchema;

    $title = C::plain($s['team_title']).' — '.$s['brand_name'];
    $join = $items['join'] ?? [];
@endphp
<!doctype html>
<html data-theme="dark" lang="{{ str_replace('_', '-', $s['locale']) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title }}</title>
<meta name="description" content="{{ $s['team_sub'] }}">
<meta name="robots" content="{{ $s['robots'] }}">
<link rel="canonical" href="{{ route('team') }}">
<meta name="theme-color" content="{{ $s['theme_color'] }}">
<link rel="icon" href="{{ C::favicon($s) }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $s['brand_name'] }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $s['team_sub'] }}">
<meta property="og:url" content="{{ route('team') }}">
<meta property="og:image" content="{{ C::ogImage($s) }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>document.documentElement.classList.add('js');try{if(localStorage.getItem('theme')==='light')document.documentElement.removeAttribute('data-theme')}catch(e){}</script>
<link rel="preload" href="/fonts/archivo-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="@v('css/app.css')">
<link rel="stylesheet" href="@v('css/landing.css')">
</head>
<body class="lp">

@include('site-nav')

<main>
<section class="lp-hero sub-hero">
  <div class="wrap hero-copy">
    <span class="chip rv">{{ $s['team_eyebrow'] }}</span>
    <h1>{{ C::emph($s['team_title'], '<span class="mark">', '</span>') }}</h1>
    <p class="lead rv" style="--d:.35s">{{ $s['team_sub'] }}</p>
  </div>
  <canvas class="lattice" data-lattice="right" aria-hidden="true"></canvas>
</section>

{{-- MESSAGES FROM EXECUTIVES --}}
@if ($executives->isNotEmpty())
<section class="ex" id="executives">
  <div class="wrap">
    <span class="eyebrow">{{ $s['exec_eyebrow'] }}</span>
    <h2 class="h2">{{ C::emph($s['exec_title']) }}</h2>
    @foreach ($executives as $m)
      <figure class="exec">
        <div class="face rv"><span class="img">@if ($m['photo_url'])<img src="{{ $m['photo_url'] }}" alt="{{ $m['name'] }}" data-name="{{ $m['name'] }}" loading="lazy">@else<span class="ph" aria-hidden="true"><b>{{ mb_strtoupper(mb_substr($m['name'], 0, 1)) }}</b></span>@endif</span></div>
        <div>
          <blockquote>{{ $m['message'] }}</blockquote>
          <figcaption><b>{{ $m['name'] }}</b>@if (!empty($m['role']))<span>{{ $m['role'] }}</span>@endif @if (!empty($m['link']))<a href="{{ C::safeUrl($m['link']) }}" target="_blank" rel="noopener noreferrer" aria-label="View {{ $m['name'] }}'s profile">View profile</a>@endif</figcaption>
        </div>
      </figure>
    @endforeach
  </div>
</section>
@endif

{{-- THE TEAM: each portrait is a tab that opens that member's message --}}
@if ($people->isNotEmpty())
<section class="tm" id="people">
  <div class="wrap">
    <div class="tm-head">
      <span class="eyebrow">{{ $s['people_eyebrow'] }}</span>
      <h2 class="h2">{{ C::emph($s['people_title']) }}</h2>
      <p class="sub">{{ $s['people_sub'] }}</p>
    </div>
    <div class="comb rv" role="tablist" aria-label="Team members">
      @foreach ($people as $i => $m)
        <button type="button" class="hx" role="tab" id="member-{{ $i }}" aria-controls="message-{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" aria-label="{{ $m['name'] }}{{ empty($m['role']) ? '' : ', '.$m['role'] }}">
          <span class="img">@if ($m['photo_url'])<img src="{{ $m['photo_url'] }}" alt="" data-name="{{ $m['name'] }}" loading="lazy">@else<span class="ph" aria-hidden="true"><b>{{ mb_strtoupper(mb_substr($m['name'], 0, 1)) }}</b></span>@endif</span>
          <span class="nm">{{ $m['name'] }}</span>
        </button>
      @endforeach
    </div>
    <div class="says">
      @foreach ($people as $i => $m)
        <figure class="say @if ($i === 0) on @endif" role="tabpanel" id="message-{{ $i }}" aria-labelledby="member-{{ $i }}">
          <blockquote>{{ $m['message'] }}</blockquote>
          <figcaption><b>{{ $m['name'] }}</b>@if (!empty($m['role']))<span>{{ $m['role'] }}</span>@endif @if (!empty($m['link']))<a href="{{ C::safeUrl($m['link']) }}" target="_blank" rel="noopener noreferrer" aria-label="View {{ $m['name'] }}'s profile">View profile</a>@endif</figcaption>
        </figure>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- WORK WITH US --}}
@if ($join)
<section class="jn" id="work-with-us">
  <div class="wrap">
    <span class="eyebrow">{{ $s['join_eyebrow'] }}</span>
    <h2 class="h2">{{ C::emph($s['join_title']) }}</h2>
    <div class="bento">
      @foreach ($join as $i => $card)
        <article class="tile rv" style="--d:{{ ($i % 3) * .08 }}s">
          <div class="ic"><svg viewBox="0 0 24 24" aria-hidden="true">{!! SiteSchema::ICONS[$card['icon'] ?? 'star'] ?? SiteSchema::ICONS['star'] !!}</svg></div>
          <h3>{{ $card['title'] }}</h3>
          <p>{{ $card['description'] }}</p>
          @if (!empty($card['button']))<a class="btn ghost" href="{{ C::safeUrl($card['url']) }}">{{ $card['button'] }}</a>@endif
        </article>
      @endforeach
    </div>
  </div>
</section>
@endif
</main>

@include('site-foot')
</body>
</html>
