/* Sellbees landing: menu, scroll-driven motion, newsletter and member product selection. */
(function () {
  const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
  const REDUCED = matchMedia('(prefers-reduced-motion:reduce)').matches;
  const csrf = $('meta[name=csrf-token]').content;
  const clamp = (v, a = 0, b = 1) => Math.max(a, Math.min(b, v));

  /* ---------- menu: left drawer on tablet/phone; ✕, the overlay, a link tap or Esc closes it ---------- */
  const nav = $('.lp-nav'), mb = $('#menuBtn');
  const setMenu = open => {
    if (open === nav.classList.contains('open')) return;
    nav.classList.toggle('open', open);
    mb.setAttribute('aria-expanded', open);
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) $('#menuClose').focus({preventScroll: true}); else if (nav.contains(document.activeElement)) mb.focus({preventScroll: true});
  };
  mb.onclick = () => setMenu(true);
  $('#menuClose').onclick = $('#navOverlay').onclick = () => setMenu(false);
  $$('#navList a').forEach(a => a.addEventListener('click', () => setMenu(false)));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') setMenu(false); });
  matchMedia('(min-width:961px)').addEventListener('change', e => { if (e.matches) setMenu(false); });

  /* ---------- split text into words (whitespace and nested highlights are kept) ---------- */
  function split(el, wrap) {
    let i = 0;
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach(n => {
      const frag = document.createDocumentFragment();
      n.textContent.split(/(\s+)/).forEach(part => {
        if (!part) return;
        if (/^\s+$/.test(part)) { frag.append(' '); return; }
        const w = document.createElement('span'); w.className = 'w'; w.style.setProperty('--i', i++);
        if (wrap) { const inner = document.createElement('span'); inner.textContent = part; w.append(inner); } else w.textContent = part;
        frag.append(w);
      });
      n.replaceWith(frag);
    });
  }
  const heads = $$('.lp-hero h1, .h2, .fin h2');
  if (!REDUCED) heads.forEach(h => { split(h, true); h.classList.add('split'); });

  /* ---------- reveal and count up ---------- */
  const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), {threshold: .12, rootMargin: '0px 0px -6% 0px'});
  [...$$('.rv'), ...heads].forEach(el => io.observe(el));

  /* ---------- the highlighted headline word rolls through its list ---------- */
  const h1 = $('.lp-hero h1[data-words]'), slot = h1 && h1.querySelectorAll('.mark .w');
  if (slot && slot.length === 1 && !REDUCED) {
    const w = slot[0], text = w.firstElementChild, all = JSON.parse(h1.dataset.words);
    let usable = all, at = 0, hover = false, visible = true, busy = false;
    // keep only the words that leave the headline the same height, so the page below never jumps
    const measure = () => {
      const now = text.textContent; w.style.width = '';
      text.textContent = all[0]; const base = h1.offsetHeight;
      usable = all.filter(x => { text.textContent = x; return h1.offsetHeight <= base; });
      text.textContent = usable.includes(now) ? now : all[0]; at = Math.max(0, usable.indexOf(now));
    };
    const roll = async () => {
      if (busy || hover || !visible || document.hidden || usable.length < 2) return;
      busy = true;
      const from = w.getBoundingClientRect().width;
      await text.animate([{translate: '0 0'}, {translate: '0 -118%'}], {duration: 320, easing: 'cubic-bezier(.7,0,.84,0)', fill: 'forwards'}).finished.then(a => { text.style.visibility = 'hidden'; a.cancel(); });
      at = (at + 1) % usable.length; text.textContent = usable[at];
      w.style.width = ''; const to = w.getBoundingClientRect().width;
      w.style.width = from + 'px'; void w.offsetWidth; w.style.width = to + 'px';
      text.style.visibility = '';
      await text.animate([{translate: '0 118%', rotate: '4deg'}, {translate: '0 0', rotate: '0deg'}], {duration: 700, easing: 'cubic-bezier(.16,1,.3,1)'}).finished;
      busy = false;
    };
    document.fonts.ready.then(measure);
    addEventListener('resize', () => { if (!busy) measure(); });
    h1.addEventListener('pointerenter', () => { hover = true; }); h1.addEventListener('pointerleave', () => { hover = false; });
    new IntersectionObserver(es => { visible = es[0].isIntersecting; }).observe(h1);
    setInterval(roll, 2800);
  }

  /* ---------- the menu follows the section on screen ---------- */
  const spy = new IntersectionObserver(es => es.forEach(e => {
    const a = $(`#navList a[href="#${e.target.id}"]`); if (a) a.classList.toggle('on', e.isIntersecting);
  }), {rootMargin: '-45% 0px -54% 0px'});
  $$('main section[id]').forEach(s => spy.observe(s));

  /* ---------- the industries strip speeds up with the scroll ---------- */
  const strip = $('.marq .tr');
  if (strip && !REDUCED && strip.getAnimations) {
    let lastY = scrollY, rate = 1, easing = false;
    const settle = () => {
      rate += (1 - rate) * .05; easing = Math.abs(rate - 1) > .02; if (!easing) rate = 1;
      strip.getAnimations().forEach(a => { a.playbackRate = rate; });
      if (easing) requestAnimationFrame(settle);
    };
    addEventListener('scroll', () => { rate = Math.min(7, Math.max(rate, 1 + Math.abs(scrollY - lastY) / 14)); lastY = scrollY; if (!easing) { easing = true; requestAnimationFrame(settle); } }, {passive: true});
  }

  if (!REDUCED) {
    const co = new IntersectionObserver(es => es.forEach(e => {
      if (!e.isIntersecting) return; co.unobserve(e.target);
      const el = e.target, end = parseFloat(el.dataset.count), dec = +(el.dataset.dec || 0), suf = el.dataset.suffix || '', t0 = performance.now();
      const tick = t => { const p = clamp((t - t0) / 1600); el.textContent = (end * (1 - Math.pow(1 - p, 4))).toFixed(dec) + suf; if (p < 1) requestAnimationFrame(tick); };
      requestAnimationFrame(tick);
    }), {threshold: .6});
    $$('[data-count]').forEach(el => co.observe(el));
  }

  /* ---------- scroll-driven: header, process rail, featured quote ---------- */
  const tl = $('.tl'), steps = $$('.st2'), reel = $('.reel'), quotes = $$('.big-q blockquote, .exec blockquote');
  if (!REDUCED) quotes.forEach(q => { split(q, false); q.classList.add('lit'); });
  const lines = quotes.map(q => [q, [...q.querySelectorAll('.w')]]);
  let queued = false;
  function onScroll() {
    queued = false;
    const vh = innerHeight;
    nav.classList.toggle('solid', scrollY > 16);
    if (tl) {
      const r = tl.getBoundingClientRect(), line = vh * .55;
      tl.style.setProperty('--p', clamp((line - r.top) / r.height));
      let active = 0;
      steps.forEach((s, i) => { const on = s.getBoundingClientRect().top < line; s.classList.toggle('on', on); if (on) active = i; });
      if (reel) reel.style.setProperty('--n', active);
    }
    lines.forEach(([q, words]) => {
      const r = q.getBoundingClientRect(), p = clamp((vh * .85 - r.top) / (vh * .45 + r.height * .5));
      words.forEach((w, i) => w.classList.toggle('on', i < p * words.length));
    });
  }
  const queue = () => { if (!queued) { queued = true; requestAnimationFrame(onScroll); } };
  addEventListener('scroll', queue, {passive: true}); addEventListener('resize', queue); onScroll();

  /* ---------- service tiles: the hive pattern lights up under the cursor ---------- */
  $$('.tile').forEach(t => t.addEventListener('pointermove', e => {
    const r = t.getBoundingClientRect();
    t.style.setProperty('--mx', e.clientX - r.left + 'px'); t.style.setProperty('--my', e.clientY - r.top + 'px');
  }));

  /* ---------- team: a portrait opens its message; the ring around it times the next one until someone chooses ---------- */
  const team = $('.tm');
  if (team) {
    const tabs = [...team.querySelectorAll('.hx')], says = [...team.querySelectorAll('.say')];
    if (!REDUCED) says.forEach(p => split(p.querySelector('blockquote'), false));
    const show = n => tabs.forEach((t, i) => { t.setAttribute('aria-selected', i === n); t.tabIndex = i === n ? 0 : -1; says[i].classList.toggle('on', i === n); });
    const choose = n => { team.classList.remove('auto'); show(n); };
    show(0);
    tabs.forEach((t, i) => t.addEventListener('click', () => choose(i)));
    team.querySelector('.comb').addEventListener('keydown', e => {
      const at = tabs.indexOf(document.activeElement), last = tabs.length - 1;
      const to = {ArrowRight: at + 1, ArrowDown: at + 1, ArrowLeft: at - 1, ArrowUp: at - 1, Home: 0, End: last}[e.key];
      if (to === undefined || at < 0) return;
      e.preventDefault(); const n = (to + tabs.length) % tabs.length; choose(n); tabs[n].focus();
    });
    if (!REDUCED && tabs.length > 1) {
      team.classList.add('auto', 'hold');
      team.addEventListener('animationend', e => { if (e.animationName === 'turn') show((tabs.indexOf(e.target) + 1) % tabs.length); });
      new IntersectionObserver(es => team.classList.toggle('hold', !es[es.length - 1].isIntersecting), {threshold: .35}).observe(team);
    }
  }

  /* ---------- newsletter ---------- */
  const nf = $('#newsForm');
  if (nf) nf.onsubmit = async e => {
    e.preventDefault();
    const msg = $('#newsMsg'), btn = nf.querySelector('button');
    btn.disabled = true; msg.textContent = '';
    try {
      const res = await fetch('/subscribe', {method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf}, body: JSON.stringify({email: nf.email.value})});
      const d = await res.json().catch(() => ({}));
      msg.textContent = res.ok ? d.message : (d.errors ? Object.values(d.errors)[0][0] : (d.message || 'Please try again.'));
      msg.className = 'msg ' + (res.ok ? 'ok' : 'bad');
      if (res.ok) nf.email.value = '';
    } catch (err) {
      msg.textContent = 'Could not reach the server. Please try again.'; msg.className = 'msg bad';
    } finally { btn.disabled = false; }
  };

  /* ---------- signed-in members select products straight from the landing page ---------- */
  function paint(card) {
    const q = +card.dataset.qty;
    card.querySelector('.pick').innerHTML = q
      ? `<span class="qty"><button data-d="-1" aria-label="Remove one">−</button><span>${q}</span><button data-d="1" aria-label="Add one">+</button></span>`
      : `<button class="btn sm" data-d="1">Select</button>`;
    card.classList.toggle('sel', q > 0);
  }
  async function setQty(card, q) {
    const res = await fetch('/shop/selections/' + card.dataset.id, {method: 'PUT', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf}, body: JSON.stringify({quantity: q})});
    if (!res.ok) return;
    card.dataset.qty = q; paint(card);
  }
  const shop = $('#shop'), finder = $('#finder'), more = $('#more');
  if (!shop) return;
  shop.querySelectorAll('.pc[data-id]').forEach(paint);
  // cards come and go, so every card interaction is handled on the grid
  shop.addEventListener('click', e => {
    const b = e.target.closest('[data-d]'), card = b && b.closest('.pc');
    if (card) setQty(card, Math.max(0, +card.dataset.qty + +b.dataset.d));
  });
  if (!REDUCED && matchMedia('(hover:hover)').matches) {
    shop.addEventListener('pointermove', e => {
      const card = e.target.closest('.pc'); if (!card) return;
      const r = card.getBoundingClientRect();
      card.style.setProperty('--d', '0s');
      card.style.setProperty('--ry', ((e.clientX - r.left) / r.width - .5) * 9 + 'deg');
      card.style.setProperty('--rx', (.5 - (e.clientY - r.top) / r.height) * 7 + 'deg');
    });
    shop.addEventListener('pointerout', e => {
      const card = e.target.closest('.pc'); if (!card || card.contains(e.relatedTarget)) return;
      card.style.removeProperty('--rx'); card.style.removeProperty('--ry');
    });
  }

  /* ---------- live catalog: search, sort, show more ---------- */
  let page = 1, ctl = null, timer;
  async function load(next) {
    clearTimeout(timer); if (ctl) ctl.abort();
    const mine = ctl = new AbortController(), q = finder.q.value.trim();
    shop.classList.add('busy');
    try {
      const res = await fetch('/catalog?' + new URLSearchParams({q, sort: finder.sort.value, page: next}), {headers: {'Accept': 'application/json'}, signal: mine.signal});
      if (!res.ok) throw new Error(res.status);
      const d = await res.json();
      const swap = () => {
        const box = document.createElement('template'); box.innerHTML = d.html;
        const cards = [...box.content.querySelectorAll('.pc')];
        cards.forEach(c => { c.classList.add('in'); if (c.dataset.id) paint(c); });
        if (next === 1) shop.replaceChildren(...cards); else shop.append(...cards);
        if (!shop.children.length) { const p = document.createElement('p'); p.className = 'none'; p.textContent = `Nothing matches “${q}”. Try a shorter word.`; shop.append(p); }
        page = next; more.hidden = !d.more; more.textContent = 'Show more products';
        $('#found').textContent = d.total + (d.total === 1 ? ' product' : ' products');
        shop.classList.remove('busy');
      };
      if (REDUCED || !document.startViewTransition) return swap();
      // cards that stay glide to their new place; the others fade
      const root = document.documentElement, name = on => shop.querySelectorAll('.pc').forEach(c => { c.style.viewTransitionName = on ? 'p' + c.dataset.pid : ''; });
      name(true); root.classList.add('shuffling');
      const vt = document.startViewTransition(() => { swap(); name(true); }), done = () => { if (ctl !== mine) return; name(false); root.classList.remove('shuffling'); };
      vt.finished.then(done, done);
    } catch (err) {
      if (err.name === 'AbortError') return;
      shop.classList.remove('busy');
      $('#found').textContent = 'Could not load products. Please try again.';
    }
  }
  finder.addEventListener('submit', e => { e.preventDefault(); load(1); });
  finder.q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(1), 250); });
  finder.sort.addEventListener('change', () => load(1));
  more.addEventListener('click', () => load(page + 1));
})();
