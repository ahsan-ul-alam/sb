{{-- Header shared by the public pages; needs $s and $items --}}
@php
    use App\Support\SiteContent as C;

    $it = $items;
    $on = fn ($k) => (bool) ($s['show_'.$k] ?? true);
    $home = request()->routeIs('home') ? '' : '/';
    $registerUrl = route('login').'?tab=register';
    $brandMark = C::brandMark($s);
@endphp
<nav class="lp-nav" aria-label="Main">
  <div class="bar">
    <div class="nav-l">
      <button type="button" class="theme-btn menu-btn" id="menuBtn" aria-label="Open menu" aria-expanded="false" aria-controls="navList"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h16M4 16h16"/></svg></button>
      <a href="/" class="logo" aria-label="{{ $s['brand_name'] }} home">{{ $brandMark }}@unless ($s['logo_url']) {{ $s['brand_name'] }}@endunless</a>
    </div>
    <ul id="navList">
      <li class="drawer-head">
        <a href="/" class="logo" aria-label="{{ $s['brand_name'] }} home">{{ $brandMark }}@unless ($s['logo_url']) {{ $s['brand_name'] }}@endunless</a>
        <button type="button" class="theme-btn" id="menuClose" aria-label="Close menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
      </li>
      @if ($on('services') && !empty($it['service']))<li><a href="{{ $home }}#services">Services</a></li>@endif
      @if ($on('process') && !empty($it['step']))<li><a href="{{ $home }}#process">Process</a></li>@endif
      @if ($on('store'))<li><a href="{{ $home }}#store">Store</a></li>@endif
      @if ($on('work') && !empty($it['case']))<li><a href="{{ $home }}#work">Work</a></li>@endif
      @if (C::hasTeam(['s' => $s, 'items' => $items]))<li><a href="{{ route('team', absolute: false) }}" @if (request()->routeIs('team')) class="on" aria-current="page" @endif>Team</a></li>@endif
      @if ($on('faq') && !empty($it['faq']))<li><a href="{{ $home }}#faq">FAQ</a></li>@endif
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
