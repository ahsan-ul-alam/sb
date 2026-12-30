<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Sign in — {{ $brand['name'] }}</title>
  <meta name="robots" content="noindex,nofollow">
  <meta name="theme-color" content="{{ $brand['theme'] }}">
  <script>try { if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark') } catch (e) { }</script>
  <link rel="icon"
    href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='24' fill='%23f5a300'/%3E%3C/svg%3E">
  <link rel="stylesheet" href="@v('css/app.css')">
</head>

<body>
  <button type="button" class="theme-btn auth-theme" data-theme-toggle aria-label="Switch to dark mode"></button>
  <div class="auth">
    <div class="auth-art" aria-hidden="true"><canvas class="lattice" data-lattice="center"></canvas></div>
    <main class="auth-main"><div class="auth-box">
      <a href="/" class="logo">@if ($brand['logo'])<img src="{{ $brand['logo'] }}"
      alt="{{ $brand['name'] }}" data-icon="{{ $brand['icon'] }}">@else<i>{{ $brand['icon'] }}</i> {{ $brand['name'] }}@endif</a>
      <h1 id="title">Welcome back</h1>
      <p class="sub" id="sub">Sign in to browse products and send requests.</p>
      <div class="tabs"><button class="on" data-m="login">Login</button><button data-m="register">Register</button>
      </div>

      <form id="form" novalidate>
        <div id="nameRow" hidden><label for="name">Name</label><input id="name" name="name" autocomplete="name">
          <div class="err" data-e="name"></div>
        </div>
        <label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required>
        <div class="err" data-e="email"></div>
        <label for="password">Password</label><input id="password" name="password" type="password"
          autocomplete="current-password" required>
        <div class="err" data-e="password"></div>
        <div id="confRow" hidden><label for="pc">Confirm password</label><input id="pc" name="password_confirmation"
            type="password" autocomplete="new-password"></div>
        <button class="btn" style="width:100%;margin-top:22px" id="go">Login</button>
      </form>
    </div></main>
  </div>
  <script src="@v('js/theme.js')" defer></script>
  <script src="@v('js/images.js')" defer></script>
  <script src="@v('js/lattice.js')" defer></script>
  <script>
    const $ = s => document.querySelector(s);
    let mode = 'login';
    document.querySelectorAll('.tabs button').forEach(b => b.onclick = e => {
      // cross-fade between the two forms, except when the page itself opens the register tab
      const swap = () => setMode(b);
      if (e.isTrusted && document.startViewTransition && !matchMedia('(prefers-reduced-motion:reduce)').matches) document.startViewTransition(swap); else swap();
    });
    function setMode(b) {
      mode = b.dataset.m;
      document.querySelectorAll('.tabs button').forEach(x => x.classList.toggle('on', x === b));
      const reg = mode === 'register';
      $('#nameRow').hidden = $('#confRow').hidden = !reg;
      $('#go').textContent = reg ? 'Create account' : 'Login';
      $('#title').textContent = reg ? 'Create your account' : 'Welcome back';
      $('#password').autocomplete = reg ? 'new-password' : 'current-password';
      document.querySelectorAll('.err').forEach(e => e.textContent = '');
    }
    // /login?tab=register opens the registration form (used by "Register" links on the landing page)
    if (new URLSearchParams(location.search).get('tab') === 'register') document.querySelector('[data-m=register]').click();
    $('#form').onsubmit = async e => {
      e.preventDefault();
      const btn = $('#go'); btn.disabled = true;
      document.querySelectorAll('.err').forEach(x => x.textContent = '');
      try {
        const res = await fetch('/' + mode, {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': $('meta[name=csrf-token]').content },
          body: JSON.stringify(Object.fromEntries(new FormData(e.target))),
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok) return location.href = data.redirect;
        if (data.errors) Object.entries(data.errors).forEach(([k, v]) => { const el = document.querySelector(`[data-e=${k}]`); if (el) el.textContent = v[0]; });
        else $('[data-e=email]').textContent = data.message || 'Something went wrong. Please refresh and retry.';
      } finally { btn.disabled = false; }
    };
  </script>
</body>

</html>