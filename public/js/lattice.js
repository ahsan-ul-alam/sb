/* Sellbees hive lattice: a field of hexagonal cells drawn with plain WebGL2 (no library).
   Usage: <canvas data-lattice="right|center">. Colors come from the CSS variables --lat-bg, --lat-cell and --lat-hot
   on the canvas (hex values), so it follows the theme. Pauses off screen; draws one still frame for reduced motion.
   data-logo="logo.png" tints the cells with the logo, faded, so that it is part of the comb: seams, light, waves and
   ripples run through it. The wordmark colour is --lat-ink. */
(function () {
  var REDUCED = matchMedia('(prefers-reduced-motion:reduce)').matches;
  var SIZE = 0.72, REACH = 15, FOV = 38 * Math.PI / 180, TAN = Math.tan(FOV / 2);

  var VERT = `#version 300 es
  uniform mat4 u_vp; uniform float u_t, u_in, u_cx; uniform vec3 u_ptr, u_pulse;
  uniform vec4 u_nest;                // logo x, z, how much of it is built, scale
  const vec2 STEP = vec2(${(SIZE * Math.sqrt(3) / 2).toFixed(6)}, ${(SIZE * 1.5).toFixed(6)});
  float bump, ring, rise, near, front, r;
  float lift(vec2 p){                 // height of the cell centred on p
    r = fract(sin(dot(floor((p - vec2(u_cx, 0.)) / STEP + .5), vec2(12.99, 78.23)) + 1.7) * 43758.5453);
    float d = distance(p, u_ptr.xy), q = distance(p, u_pulse.xy) - u_pulse.z * 7.;
    bump = exp(-d * d * .16) * u_ptr.z;
    ring = exp(-q * q * .7) * exp(-u_pulse.z * .7);
    rise = smoothstep(0., 1., u_in * 2.4 - distance(p, vec2(u_cx, 0.)) * .085 - r * .25);
    near = 0.; front = 0.;
    if (u_nest.z > 0.) {              // the comb is calmer under the logo so that it stays readable
      float e = length((p - u_nest.xy) / u_nest.w * vec2(1., 1.25));
      near = smoothstep(10., 6.9, e) * smoothstep(0., .4, u_nest.z);
      front = e - u_nest.z * 13.; front = exp(-front * front * .35) * (1. - u_nest.z);
    }
    float wave = sin(p.x * .42 + u_t * .55) * cos(p.y * .36 - u_t * .4);
    return mix(-6., (wave * .55 + r * .6) * (1. - near * .72) + (bump * 1.5 + ring * .9) * (1. - near * .6) + front * 1.2, rise);
  }
  layout(location=0) in vec4 a_pos;   // xyz + distance from the cell centre (0..1)
  layout(location=1) in vec3 a_nrm;
  layout(location=2) in vec2 a_cell;  // x, z
  out vec3 v_nrm; out vec2 v_p; out float v_edge, v_hot, v_fog, v_low, v_r, v_ring;
  void main(){
    vec2 p = a_cell; float h = lift(p);
    vec3 w = vec3(p.x + a_pos.x * ${SIZE * 0.95}, h + a_pos.y, p.y + a_pos.z * ${SIZE * 0.95});
    v_nrm = a_nrm; v_edge = a_pos.w; v_low = -a_pos.y / 3.; v_p = w.xz; v_r = r; v_ring = ring + bump;
    float spark = step(.95, r) * (.65 + .35 * sin(u_t * 1.3 + r * 400.)) * (1. - near);
    float halo = step(fract(r * 7.), .55 * 4. * near * (1. - near)) * .6;       // honey cells scattered around the logo
    v_hot = clamp((bump * 1.1 + ring * 1.3) * (1. - near * .8) + spark + halo + front, 0., 1.);
    v_fog = max(smoothstep(5.5, 13., distance(p, vec2(u_cx, 0.))), 1. - rise);
    gl_Position = u_vp * vec4(w, 1.);
  }`;

  var FRAG = `#version 300 es
  precision highp float;
  in vec3 v_nrm; in vec2 v_p; in float v_edge, v_hot, v_fog, v_low, v_r, v_ring;
  uniform vec3 u_bg, u_cell, u_hot, u_ink; uniform vec4 u_nest; uniform sampler2D u_logo; out vec4 o;
  void main(){
    float light = .58 + .42 * max(dot(normalize(v_nrm), normalize(vec3(-.45, .85, .35))), 0.);
    vec3 c = mix(u_cell, u_hot, v_hot * (1. - v_low * .7));
    // the artwork is 1968 of 2048 pixels wide and 12 units on the comb; 1.3 makes up for the slanted view
    vec2 uv = (v_p - u_nest.xy) / max(u_nest.w, .01) / vec2(12.488, 4.923) + .5;
    float a = texture(u_logo, uv).a * smoothstep(0., .5, u_nest.z * 1.9 - uv.x * .9 - v_r * .5);   // cells take the colour one by one
    a *= .55 + .15 * v_r+ .3 * min(v_ring, 1.);                                                     // faded, a little different per cell, brighter in a ripple
    c = mix(c, uv.x < .29 ? u_hot : u_ink, a * (1. - v_low)) * light;
    if (v_nrm.y > .5) c = mix(c, mix(u_hot, vec3(1.), .25), smoothstep(.9, .97, v_edge) * (.16 + .5 * v_hot));
    o = vec4(mix(c, u_bg, max(v_fog, v_low * .75)), 1.);
  }`;

  function hex(v, fallback) {
    var m = /^#([0-9a-f]{6})$/i.exec((v || '').trim()), n = parseInt(m ? m[1] : fallback, 16);
    return [(n >> 16 & 255) / 255, (n >> 8 & 255) / 255, (n & 255) / 255];
  }

  function prism() {
    var v = [], i, a, b, A, B, m, push = function (x, y, z, e, n) { v.push(x, y, z, e, n[0], n[1], n[2]); };
    for (i = 0; i < 6; i++) {
      a = Math.PI / 3 * i + Math.PI / 6; b = a + Math.PI / 3; m = (a + b) / 2;
      A = [Math.cos(a), Math.sin(a)]; B = [Math.cos(b), Math.sin(b)];
      push(0, 0, 0, 0, [0, 1, 0]); push(B[0], 0, B[1], 1, [0, 1, 0]); push(A[0], 0, A[1], 1, [0, 1, 0]);
      var n = [Math.cos(m), 0, Math.sin(m)];
      push(A[0], 0, A[1], 1, n); push(B[0], 0, B[1], 1, n); push(B[0], -3, B[1], 1, n);
      push(A[0], 0, A[1], 1, n); push(B[0], -3, B[1], 1, n); push(A[0], -3, A[1], 1, n);
    }
    return new Float32Array(v);
  }

  var cross = function (a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; };
  var dot = function (a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; };
  var unit = function (a) { var l = Math.sqrt(dot(a, a)); return [a[0] / l, a[1] / l, a[2] / l]; };

  function start(cv) {
    var gl = cv.getContext('webgl2', {antialias: true, alpha: false, powerPreference: 'low-power'});
    if (!gl) { cv.classList.add('flat'); return; }

    function program(vert, frag) {
      var p = gl.createProgram();
      [[gl.VERTEX_SHADER, vert], [gl.FRAGMENT_SHADER, frag]].forEach(function (s) {
        var sh = gl.createShader(s[0]); gl.shaderSource(sh, s[1]); gl.compileShader(sh); gl.attachShader(p, sh);
      });
      gl.linkProgram(p); return gl.getProgramParameter(p, gl.LINK_STATUS) ? p : null;
    }
    function uniforms(p, names) { var u = {}; names.forEach(function (n) { u[n] = gl.getUniformLocation(p, 'u_' + n); }); return u; }
    var prog = program(VERT, FRAG);
    if (!prog) { cv.classList.add('flat'); return; }
    gl.useProgram(prog); gl.enable(gl.DEPTH_TEST);
    var U = uniforms(prog, ['vp', 't', 'in', 'cx', 'ptr', 'pulse', 'nest', 'bg', 'cell', 'hot', 'ink']);
    var logo = false, size = 1, drop = 0, shift = 0, build = 0;

    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, prism(), gl.STATIC_DRAW);
    gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 4, gl.FLOAT, false, 28, 0);
    gl.enableVertexAttribArray(1); gl.vertexAttribPointer(1, 3, gl.FLOAT, false, 28, 16);
    var cells = gl.createBuffer(), count = 0, cx = null;

    function layout(center) {
      if (center === cx) return;
      cx = center;
      var out = [], dx = SIZE * Math.sqrt(3), dz = SIZE * 1.5, n = Math.ceil(REACH / dz);
      for (var j = -n; j <= n; j++) for (var i = -n; i <= n; i++) {
        var x = (i + (j & 1) / 2) * dx, z = j * dz;
        if (x * x + z * z < REACH * REACH) out.push(x + cx, z);
      }
      count = out.length / 2;
      gl.bindBuffer(gl.ARRAY_BUFFER, cells); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(out), gl.STATIC_DRAW);
      gl.enableVertexAttribArray(2); gl.vertexAttribPointer(2, 2, gl.FLOAT, false, 0, 0); gl.vertexAttribDivisor(2, 1);
    }

    var dpr = Math.min(devicePixelRatio || 1, 1.5), aspect = 1;
    function resize() {
      var w = cv.clientWidth, h = cv.clientHeight; if (!w || !h) return;
      cv.width = Math.round(w * dpr); cv.height = Math.round(h * dpr); aspect = w / h;
      gl.viewport(0, 0, cv.width, cv.height);
      var wide = cv.dataset.lattice === 'right' && w > 960;
      if (cv.dataset.logo) {
        // desktop: inside the boxed page width, right of the intro text and below the headline; under 960px: centred
        var box = Math.min(1256, w - 64), px = wide ? Math.min(720, box - 500) : Math.min(h * 1.15, w - 44), y = h * .56;
        if (wide) {
          var top = cv.getBoundingClientRect().top, h1 = cv.parentElement.querySelector('h1'), dock = cv.parentElement.querySelector('.dock');
          y = (h1.getBoundingClientRect().bottom + dock.getBoundingClientRect().top) / 2 - top;
        }
        shift = wide ? (box - px) / w : 0;
        camera(0); layout(0);
        var ny = (1 - y / h * 2) * TAN, far = -cam.eye[1] / (cam.f[1] + cam.u[1] * ny);     // where that line of the screen meets the comb
        drop = cam.eye[2] + (cam.f[2] + cam.u[2] * ny) * far;
        size = px * 2 * TAN * far / h / 12.3;
      } else layout(wide ? Math.min(9, 6 * aspect * .72) : 0);
    }
    function colors() {
      var s = getComputedStyle(cv), bg = hex(s.getPropertyValue('--lat-bg'), 'f1f3f4');
      gl.uniform3fv(U.bg, bg); gl.uniform3fv(U.cell, hex(s.getPropertyValue('--lat-cell'), 'ffffff')); gl.uniform3fv(U.hot, hex(s.getPropertyValue('--lat-hot'), 'f5a300'));
      gl.clearColor(bg[0], bg[1], bg[2], 1);
      gl.uniform3fv(U.ink, hex(s.getPropertyValue('--lat-ink'), '353535'));
    }

    // the logo is optional: the comb is already running while it loads, and simply stays as it is if it cannot load
    gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array(4));
    if (cv.dataset.logo) {
      var art = new Image();
      art.onload = function () {
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, art); gl.generateMipmap(gl.TEXTURE_2D);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        var sharp = gl.getExtension('EXT_texture_filter_anisotropic'); if (sharp) gl.texParameteri(gl.TEXTURE_2D, sharp.TEXTURE_MAX_ANISOTROPY_EXT, 4);
        logo = true; build = REDUCED ? 1 : 0; draw();
      };
      art.src = cv.dataset.logo;
    }

    var time = 0, intro = REDUCED ? 1 : 0, ptr = [0, 0, 0], goal = [0, 0, 0], pulse = [0, 0, 9], next = 1.6, cam = null;

    function camera(sc) {
      var eye = cv.dataset.logo ? [0, 18.6 + sc * 4.4, 16.4 - sc * 8.4] : [0, 16 + sc * 7, 19 - sc * 11], f = unit([-eye[0], -eye[1], -eye[2]]), s = unit(cross(f, [0, 1, 0])), u = cross(s, f);
      cam = {eye: eye, f: f, s: s, u: u};
      var y = 1 / TAN, x = y / aspect, a = -100.1 / 99.9, b = -20 / 99.9, tx = -dot(s, eye), ty = -dot(u, eye), tz = dot(f, eye);
      return new Float32Array([
        // shift moves the picture sideways like a shift lens: the logo is off-centre but still seen straight on
        x * s[0] + shift * f[0], y * u[0], -a * f[0], f[0], x * s[1] + shift * f[1], y * u[1], -a * f[1], f[1],
        x * s[2] + shift * f[2], y * u[2], -a * f[2], f[2], x * tx - shift * tz, y * ty, a * tz + b, -tz]);
    }
    function ground(e) {
      var r = cv.getBoundingClientRect(), nx = (e.clientX - r.left) / r.width * 2 - 1, ny = 1 - (e.clientY - r.top) / r.height * 2;
      if (!cam || Math.abs(nx) > 1 || Math.abs(ny) > 1) return null;
      var d = [0, 1, 2].map(function (i) { return cam.f[i] + cam.s[i] * (nx - shift) * TAN * aspect + cam.u[i] * ny * TAN; });
      if (d[1] > -.05) return null;
      var t = -cam.eye[1] / d[1]; return [cam.eye[0] + d[0] * t, cam.eye[2] + d[2] * t];
    }

    function draw() {
      var r = cv.getBoundingClientRect(), sc = REDUCED ? 0 : Math.max(0, Math.min(1, -r.top / (r.height || 1)));
      var vp = camera(sc);
      gl.uniformMatrix4fv(U.vp, false, vp); gl.uniform1f(U.t, time); gl.uniform1f(U.in, intro); gl.uniform1f(U.cx, cx);
      gl.uniform3fv(U.ptr, ptr); gl.uniform3fv(U.pulse, pulse); gl.uniform4f(U.nest, cx, drop, logo ? build : 0, size);
      gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
      gl.drawArraysInstanced(gl.TRIANGLES, 0, 54, count);
    }

    var raf = 0, last = 0, slow = 0, seen = false, half = false, skipped = 0;
    function frame(now) {
      raf = requestAnimationFrame(frame);
      var gap = now - last, dt = Math.min(.05, gap / 1000); last = now;
      // weak or busy GPU: lower the resolution first, then draw every other frame so the page itself stays smooth
      slow = gap > 30 && gap < 400 ? slow + 1 : Math.max(0, slow - .5);
      if (slow > 40) { if (dpr > .75) { dpr = Math.max(.75, dpr - .35); resize(); } else half = true; slow = 0; }
      if (half && !skipped) { skipped = dt; return; }
      dt += skipped; skipped = 0;
      time += dt; intro = Math.min(1, intro + dt / 1.9); pulse[2] += dt; next -= dt;
      if (next < 0) { next = 4.5; var a = time * 2.4; pulse = [cx + Math.cos(a) * 5, Math.sin(a) * 4, 0]; }
      var k = 1 - Math.pow(.002, dt);
      if (logo && intro > .55) build = Math.min(1, build + dt / 2.4);
      for (var i = 0; i < 3; i++) ptr[i] += (goal[i] - ptr[i]) * k;
      draw();
    }
    function sync() {
      var run = seen && !document.hidden && !REDUCED;
      if (run && !raf) { last = performance.now(); raf = requestAnimationFrame(frame); }
      if (!run && raf) { cancelAnimationFrame(raf); raf = 0; }
    }

    if (!REDUCED) {
      addEventListener('pointermove', function (e) {
        var g = ground(e); if (!g) { goal[2] = 0; return; }
        if (ptr[2] < .02) { ptr[0] = g[0]; ptr[1] = g[1]; }
        goal = [g[0], g[1], 1];
      }, {passive: true});
      addEventListener('pointerdown', function (e) { var g = seen && ground(e); if (g) { pulse = [g[0], g[1], 0]; next = 4.5; } }, {passive: true});
      document.documentElement.addEventListener('pointerleave', function () { goal[2] = 0; });
    }
    document.addEventListener('visibilitychange', sync);
    new ResizeObserver(function () { resize(); draw(); }).observe(cv);
    new MutationObserver(function () { colors(); draw(); }).observe(document.documentElement, {attributes: true, attributeFilter: ['data-theme']});
    new IntersectionObserver(function (es) { seen = es[es.length - 1].isIntersecting; sync(); }).observe(cv);
    cv.addEventListener('webglcontextlost', function () { seen = false; sync(); cv.classList.add('flat'); });
    resize(); colors(); draw();
  }

  document.querySelectorAll('canvas[data-lattice]').forEach(start);
})();
