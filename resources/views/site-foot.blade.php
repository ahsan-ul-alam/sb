{{-- Footer and scripts shared by the public pages; needs $s and $items --}}
@php
    use App\Support\SiteContent as C;

    $columns = collect($items['footer_link'] ?? [])->groupBy('column');
    $socials = ['Facebook' => 'social_facebook', 'Instagram' => 'social_instagram', 'X' => 'social_x', 'LinkedIn' => 'social_linkedin', 'YouTube' => 'social_youtube', 'TikTok' => 'social_tiktok'];
    // section links point at the landing page, except the contact block, which is in this footer
    $pageUrl = fn ($u) => (str_starts_with((string) $u, '#') && $u !== '#contact' && ! request()->routeIs('home') ? '/' : '').C::safeUrl($u);
@endphp
<footer class="lp-foot">
  <div class="wrap">
    @if ($s['show_newsletter'])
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
        <a href="/" class="logo">{{ C::brandMark($s) }}@if ($s['logo_url']) {{ $s['brand_name'] }}@endif</a>
        <p class="about">{{ $s['footer_about'] }}</p>
        <address>
          @if ($s['email'])<a href="mailto:{{ $s['email'] }}">{{ $s['email'] }}</a>@endif
          @if ($s['phone'])<a href="tel:{{ preg_replace('/[^\d+]/', '', $s['phone']) }}">{{ $s['phone'] }}</a>@endif
          @if ($s['address'])<span>{{ $s['address'] }}</span>@endif
        </address>
        <div class="soc">
          @foreach ($socials as $label => $key)
            @if ($s[$key])<a href="{{ C::safeUrl($s[$key]) }}" target="_blank" rel="noopener noreferrer me">{{ $label }}</a>@endif
          @endforeach
        </div>
      </div>
      @foreach ($columns as $heading => $links)
        <div><h4>{{ $heading }}</h4>@foreach ($links as $l)<a href="{{ $pageUrl($l['url']) }}">{{ $l['label'] }}</a>@endforeach</div>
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
