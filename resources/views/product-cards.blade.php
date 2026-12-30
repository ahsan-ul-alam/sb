{{-- Store cards, shared by the landing page and the /catalog endpoint.
     Guests only ever receive the scrambled locked_* values, never the real price or description. --}}
@foreach ($products as $i => $p)
  <article class="pc rv" style="--d:{{ ($i % 4) * .08 }}s" data-pid="{{ $p['id'] }}" @if ($member) data-id="{{ $p['id'] }}" data-qty="{{ $selected[$p['id']] ?? 0 }}" @endif>
    <div class="im">
      @if ($p['image_url'])<img src="{{ $p['image_url'] }}" alt="{{ $p['name'] }}" loading="lazy" decoding="async" width="400" height="400">@else<span class="ph" aria-hidden="true"><b>{{ mb_strtoupper(mb_substr($p['name'], 0, 1)) }}</b></span>@endif
      @unless ($member)<span class="lockbadge">{!! $lock !!}Members only</span>@endunless
    </div>
    <div class="bd">
      <h3>{{ $p['name'] }}</h3>
      @if ($member)
        <p>{{ $p['description'] }}</p>
        <div class="ft"><b>{{ $sym }}{{ number_format($p['price'], 2) }}</b><span class="pick"></span></div>
      @else
        <p class="lk" aria-hidden="true">{{ $p['locked_desc'] }}</p>
        <div class="ft"><b class="lk" aria-hidden="true">{{ $sym }}{{ $p['locked_price'] }}</b><a href="{{ $registerUrl }}">Unlock</a></div>
      @endif
    </div>
  </article>
@endforeach
