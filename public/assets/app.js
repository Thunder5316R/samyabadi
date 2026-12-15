/* Samyabadi front-end behaviours (vanilla JS, no dependencies).
   In Laravel this file ships through Vite unchanged; data-* hooks match the Blade templates. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var BN = '০১২৩৪৫৬৭৮৯';
  function bn(x) { return String(x).replace(/[0-9]/g, function (d) { return BN[d]; }); }
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }

  function loop(n, f) { var s = ''; for (var i = 0; i < n; i++) s += f(i); return s; }
  var SCENES = {
    city: '<rect class="f1" width="300" height="200"/><circle class="f4" cx="222" cy="66" r="24"/><path class="f2" d="M0 200V122h30V96h22v26h18V80h26v42h14V58h30v64h20v-22h24v22h16V86h28v36h22v-16h24v94z"/><path class="f3" d="M0 200v-36h300v36z"/>',
    port: '<rect class="f1" width="300" height="200"/><path class="f2" d="M0 152h300v48H0z"/><path class="f3" d="M38 152V40h8v112zM46 44h92v6H46zM118 50v34h3V50zM60 152V72h6v80zM176 152V54h7v98zM183 58h84v6h-84zM248 64v30h3V64z"/><path class="f4" d="M150 152v-16h40v16zM192 152v-16h40v16zM171 136v-16h40v16z"/><path class="f3" d="M234 152v-16h40v16zM213 136v-16h40v16zM192 120v-16h40v16z"/>',
    river: '<rect class="f1" width="300" height="200"/><circle class="f4" cx="70" cy="70" r="20"/><path class="f2" d="M0 122q20-14 40 0t40 0 40 0 40 0 40 0 40 0 40 0 20 0v8H0z"/><path class="f3" opacity=".22" d="M0 130h300v70H0z"/><path class="f3" d="M92 152h116l-15 17h-86z"/><path class="f4" d="M132 152v-32h34v32z"/><path class="s3" d="M40 182h40M150 186h60M230 176h40"/>',
    stadium: '<rect class="f1" width="300" height="200"/><path class="f3" d="M0 112Q150 40 300 112V200H0z"/><ellipse class="f2" cx="150" cy="178" rx="175" ry="52"/><rect class="f4" x="142" y="150" width="16" height="44"/><path class="f3" d="M20 112V28h4v84zM276 112V28h4v84z"/><path class="f4" d="M12 20h20v10H12zM268 20h20v10h-20z"/>',
    field: '<rect class="f1" width="300" height="200"/><circle class="f4" cx="236" cy="56" r="18"/><path class="f2" d="M0 118q75-22 150 0t150 0v82H0z"/><path class="f3" d="M0 150q75-20 150 0t150 0v50H0z"/><path class="f2" opacity=".55" d="M0 178q75-14 150 0t150 0v22H0z"/>',
    market: '<rect class="f1" width="300" height="200"/>' + loop(3, function (i) { var x = 18 + i * 92; return '<path class="' + (i % 2 ? 'f3' : 'f4') + '" d="M' + x + ' 70h84l-10 26H' + (x + 10) + 'z"/><rect class="f2" x="' + (x + 8) + '" y="96" width="68" height="70"/>' + loop(4, function (j) { return '<circle class="f4" cx="' + (x + 20 + j * 15) + '" cy="150" r="7"/>'; }); }) + '<path class="f3" d="M0 166h300v34H0z"/>',
    chip: '<rect class="f1" width="300" height="200"/><path class="s2" d="M0 50h300M0 100h300M0 150h300M75 0v200M150 0v200M225 0v200"/>' + loop(5, function (i) { var p = 72 + i * 14; return '<path class="s3" d="M' + p + ' 40v20M' + p + ' 140v20M90 ' + p + 'h20M190 ' + p + 'h20"/>'; }).replace(/M(\d+) 40v20M\1 140v20/g, function (m) { return m; }) + '<rect class="f3" x="110" y="60" width="80" height="80" rx="4"/><rect class="f4" x="130" y="80" width="40" height="40"/>',
    assembly: '<rect class="f1" width="300" height="200"/><path class="f2" d="M40 172h220v28H40zM60 162h180v10H60z"/><path class="f3" d="M80 162V100h140v62zM108 100a42 42 0 0 1 84 0z"/><path class="f1" d="' + loop(6, function (i) { var x = 92 + i * 20; return 'M' + x + ' 112h8v50h-8z'; }) + '"/><path class="f4" d="M150 58V40h16v8h-14z"/>',
    crowd: '<rect class="f1" width="300" height="200"/>' + loop(3, function (r) { return loop(8, function (i) { var x = 12 + i * 40 + (r % 2) * 20, y = 92 + r * 38; return '<circle class="' + (r === 2 ? 'f3' : 'f2') + '" cx="' + x + '" cy="' + y + '" r="13"/><path class="' + (r === 2 ? 'f3' : 'f2') + '" d="M' + (x - 19) + ' ' + (y + 46) + 'q0-30 19-30t19 30z"/>'; }); }) + '<rect class="f4" x="0" y="190" width="300" height="10"/>',
    portrait: '<rect class="f1" width="300" height="200"/><circle class="f3" cx="150" cy="84" r="34"/><path class="f3" d="M78 200q0-72 72-72t72 72z"/>',
    rain: '<rect class="f1" width="300" height="200"/><path class="f2" d="M36 72a24 24 0 0 1 44-14 30 30 0 0 1 56 10 20 20 0 0 1 0 40H48a20 20 0 0 1-12-36zM170 52a20 20 0 0 1 38-10 26 26 0 0 1 48 8 17 17 0 0 1 0 34h-80a17 17 0 0 1-6-32z"/><path class="s3" d="' + loop(14, function (i) { var x = 30 + i * 18; return 'M' + x + ' ' + (118 + (i % 3) * 6) + 'l-6 14'; }) + '"/><path class="f3" d="M0 168q75-10 150 0t150 0v32H0z"/><path class="f4" d="M196 150a30 30 0 0 1 60 0z"/><path class="s3" d="M226 150v18"/>',
    metro: '<rect class="f1" width="300" height="200"/><path class="f2" d="M0 120V84h26V66h30v54h20V74h34v46h40V60h36v60h22V82h30v38h62z"/><rect class="f3" y="128" width="300" height="9"/><path class="f3" d="M60 137h12v63H60zM200 137h12v63h-12z"/><rect class="f4" x="54" y="98" width="190" height="30" rx="8"/><path class="f1" d="' + loop(7, function (i) { return 'M' + (68 + i * 25) + ' 106h16v10h-16z'; }) + '"/>',
    stage: '<rect class="f3" width="300" height="200"/><path class="f4" opacity=".35" d="M70 0l42 172H28zM230 0l42 172h-84z"/><path class="f2" d="M0 172h300v28H0z"/><circle class="f1" cx="150" cy="112" r="11"/><path class="f1" d="M134 172q0-40 16-40t16 40z"/>',
    textile: '<rect class="f1" width="300" height="200"/><rect class="f2" y="150" width="300" height="50"/>' + loop(2, function (r) { return loop(6, function (i) { var x = 34 + i * 46 + (r ? 23 : 0), y = r ? 96 : 130; return '<circle class="' + ((i + r) % 2 ? 'f3' : 'f4') + '" cx="' + x + '" cy="' + y + '" r="22"/><circle class="f1" cx="' + x + '" cy="' + y + '" r="5"/>'; }); }),
    books: '<rect class="f1" width="300" height="200"/><rect class="f2" y="168" width="300" height="32"/>' + loop(6, function (i) { return '<rect class="' + ['f3','f4','f2','f3','f4','f3'][i] + '" x="' + (84 + (i % 2) * 10) + '" y="' + (148 - i * 18) + '" width="' + (130 - (i % 3) * 12) + '" height="16" rx="2"/>'; }),
    bridge: '<rect class="f1" width="300" height="200"/><path class="f3" opacity=".22" d="M0 138h300v62H0z"/><path class="f3" d="M84 138V36h10v102zM206 138V36h10v102zM0 122h300v8H0z"/><path class="s3" d="' + loop(5, function (i) { return 'M89 40L' + (10 + i * 15) + ' 122M89 40L' + (168 - i * 15) + ' 122M211 40L' + (132 + i * 15) + ' 122M211 40L' + (290 - i * 15) + ' 122'; }) + '"/><circle class="f4" cx="150" cy="60" r="14"/>'
  };



  /* ---------- Photo slots ---------- */
  function paintPhotos(root) {
    $$('.ph[data-scene]', root).forEach(function (f) {
      if (f.querySelector('svg,img')) return;
      var k = f.getAttribute('data-scene');
      f.insertAdjacentHTML('afterbegin', '<svg viewBox="0 0 300 200" preserveAspectRatio="xMidYMid slice" role="img" aria-label="' + (f.getAttribute('data-alt') || '') + '">' + (SCENES[k] || SCENES.city) + '</svg>');
    });
  }

  /* ---------- Date line: Bangla (Bangladesh revised calendar), English, Hijri ---------- */
  function dateLine() {
    var els = $$('[data-dateline]'); if (!els.length) return;
    var d = new Date();
    var days = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];
    var enM = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
    var bnM = ['বৈশাখ', 'জ্যৈষ্ঠ', 'আষাঢ়', 'শ্রাবণ', 'ভাদ্র', 'আশ্বিন', 'কার্তিক', 'অগ্রহায়ণ', 'পৌষ', 'মাঘ', 'ফাল্গুন', 'চৈত্র'];
    var y = d.getFullYear(), start = new Date(y, 3, 14);
    if (d < start) { y -= 1; start = new Date(y, 3, 14); }
    var leap = function (yr) { return (yr % 4 === 0 && yr % 100 !== 0) || yr % 400 === 0; };
    var len = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, leap(y + 1) ? 30 : 29, 30];
    var diff = Math.floor((new Date(d.getFullYear(), d.getMonth(), d.getDate()) - start) / 864e5), m = 0;
    while (m < 11 && diff >= len[m]) { diff -= len[m]; m++; }
    var bangla = bn(diff + 1) + ' ' + bnM[m] + ' ' + bn(y - 593);
    var hijri = '';
    try {
      var hm = ['মহররম', 'সফর', 'রবিউল আউয়াল', 'রবিউস সানি', 'জমাদিউল আউয়াল', 'জমাদিউস সানি', 'রজব', 'শাবান', 'রমজান', 'শাওয়াল', 'জিলকদ', 'জিলহজ'];
      var p = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura-nu-latn', { day: 'numeric', month: 'numeric', year: 'numeric' }).formatToParts(d);
      var g = function (t) { return (p.filter(function (x) { return x.type === t; })[0] || {}).value; };
      hijri = bn(g('day')) + ' ' + hm[+g('month') - 1] + ' ' + bn(parseInt(g('year'), 10)) + ' হিজরি';
    } catch (e) { hijri = ''; }
    var text = days[d.getDay()] + ', ' + bangla + ' · ' + bn(d.getDate()) + ' ' + enM[d.getMonth()] + ' ' + bn(d.getFullYear()) + (hijri ? ' · ' + hijri : '');
    els.forEach(function (el) { el.textContent = el.hasAttribute('data-short') ? bn(d.getDate()) + ' ' + enM[d.getMonth()] + ' ' + bn(d.getFullYear()) : text; });
  }

  function lock(on) { document.documentElement.classList.toggle('is-locked', on); }

  /* ---------- Drawer (sections sheet) ---------- */
  function drawer() {
    var dr = $('#drawer'); if (!dr) return;
    function set(o) {
      dr.classList.toggle('hidden', !o); dr.setAttribute('aria-hidden', String(!o)); lock(o);
      $$('[data-drawer-open]').forEach(function (b) { b.setAttribute('aria-expanded', String(o)); });
      if (o) { var f = $('a,button', dr); if (f) f.focus(); }
    }
    $$('[data-drawer-open]').forEach(function (b) { b.addEventListener('click', function () { set(dr.classList.contains('hidden')); }); });
    $$('[data-drawer-close]').forEach(function (b) { b.addEventListener('click', function () { set(false); }); });
    dr.addEventListener('click', function (e) { if (e.target === dr) set(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !dr.classList.contains('hidden')) set(false); });
  }

  /* ---------- Search (dialog + search page) ---------- */
  function searchRows(q, limit) {
    var idx = window.SAM_INDEX || [];
    q = (q || '').trim();
    var list = q ? idx.filter(function (s) { return (s.t + ' ' + s.d + ' ' + s.c + ' ' + s.k + ' ' + (s.l || '')).indexOf(q) > -1; }) : idx.slice(0, 6);
    return list.slice(0, limit || 50);
  }
  function hl(t, q) {
    t = t.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; });
    q = (q || '').trim(); if (!q) return t;
    var i = t.indexOf(q); if (i < 0) return t;
    return t.slice(0, i) + '<mark class="bg-brand-tint text-ink">' + t.slice(i, i + q.length) + '</mark>' + t.slice(i + q.length);
  }
  function rowHtml(s, q) {
    return '<li class="border-b border-line"><a class="story flex gap-3 py-3" href="' + s.u + '"><span class="flex-1"><span class="kick block mb-1">' + s.c + ' · ' + s.a + '</span><span class="hl block text-[17px]">' + hl(s.t, q) + '</span></span></a></li>';
  }
  function search() {
    var dlg = $('#search');
    if (dlg) {
      var input = $('#q', dlg), out = $('#results', dlg), cnt = $('#results-count', dlg);
      var run = function () {
        if (!out || !(window.SAM_INDEX || []).length) return;
        var q = input.value, list = searchRows(q, 12);
        out.innerHTML = list.map(function (s) { return rowHtml(s, q); }).join('') || '<li class="py-6 text-muted">“' + q.replace(/</g, '&lt;') + '” লিখে কোনো খবর পাওয়া যায়নি। জায়গা, দল বা বিষয়ের নাম লিখে দেখুন।</li>';
        cnt.textContent = q.trim() ? bn(list.length) + 'টি ফলাফল' : 'সর্বশেষ খবর';
      };
      input.addEventListener('input', run);
      $$('[data-search-open]').forEach(function (b) { b.addEventListener('click', function () { run(); dlg.showModal(); lock(true); setTimeout(function () { input.focus(); }, 30); }); });
      $$('[data-q]', dlg).forEach(function (b) { b.addEventListener('click', function () { input.value = b.getAttribute('data-q'); run(); input.focus(); }); });
      dlg.addEventListener('close', function () { lock(false); });
      dlg.addEventListener('click', function (e) { if (e.target === dlg || e.target.closest('[data-close]')) dlg.close(); });
      $('form', dlg).addEventListener('submit', function (e) { if (!input.value.trim()) e.preventDefault(); });
      $$('[data-q]', dlg).forEach(function (b) { b.addEventListener('click', function () { $('form', dlg).submit(); }); });
    }
    var page = $('#search-page');
    if (page && $('#sres')) {
      var inp = $('#sq'), res = $('#sres'), sc = $('#scount'), cat = $('#scat');
      var q0 = ''; try { q0 = new URLSearchParams(location.search).get('q') || ''; } catch (e) {}
      inp.value = q0;
      var go = function () {
        var list = searchRows(inp.value, 50).filter(function (s) { return !cat.value || s.c === cat.value; });
        res.innerHTML = list.map(function (s) { return rowHtml(s, inp.value); }).join('') || '<li class="py-8 text-muted">কোনো ফলাফল নেই। বানান পরীক্ষা করুন বা অন্য শব্দ লিখুন।</li>';
        sc.textContent = inp.value.trim() ? '“' + inp.value + '” লিখে ' + bn(list.length) + 'টি খবর' : 'সর্বশেষ খবর';
      };
      inp.addEventListener('input', go); cat.addEventListener('change', go);
      $('#sform').addEventListener('submit', function (e) { e.preventDefault(); go(); });
      go();
    }
  }

  /* ---------- Tabs: [data-tabs] > [role=tab][aria-controls] ---------- */
  function tabs() {
    $$('[data-tabs]').forEach(function (g) {
      var ts = $$('[role=tab]', g);
      ts.forEach(function (t) {
        t.addEventListener('click', function () {
          ts.forEach(function (x) { var on = x === t; x.setAttribute('aria-selected', String(on)); var p = document.getElementById(x.getAttribute('aria-controls')); if (p) p.hidden = !on; });
        });
      });
    });
  }

  /* ---------- Carousels ---------- */
  function carousels() {
    $$('[data-carousel]').forEach(function (c) {
      var track = $('[data-track]', c), prev = $('[data-prev]', c), next = $('[data-next]', c);
      if (!track) return;
      var upd = function () { if (prev) prev.disabled = track.scrollLeft < 8; if (next) next.disabled = track.scrollLeft + track.clientWidth > track.scrollWidth - 8; };
      if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -track.clientWidth * 0.8, behavior: 'smooth' }); });
      if (next) next.addEventListener('click', function () { track.scrollBy({ left: track.clientWidth * 0.8, behavior: 'smooth' }); });
      track.addEventListener('scroll', upd, { passive: true });
      if ('ResizeObserver' in window) { var ro = new ResizeObserver(upd); ro.observe(track); } else upd();
    });
  }

  /* ---------- Ticker, dismiss, show-more ---------- */
  function small() {
    $$('[data-ticker-toggle]').forEach(function (b) {
      var host = b.closest('[data-ticker]');
      b.addEventListener('click', function () {
        var p = host.classList.toggle('is-paused');
        b.setAttribute('aria-pressed', String(p)); b.textContent = p ? 'চালু' : 'থামান';
        b.setAttribute('aria-label', p ? 'টিকার চালু করুন' : 'টিকার থামান');
      });
    });
    $$('[data-more]').forEach(function (b) {
      var list = document.getElementById(b.getAttribute('data-more'));
      b.addEventListener('click', function () {
        var hidden = $$('[data-extra]', list), open = b.getAttribute('aria-expanded') === 'true';
        hidden.forEach(function (x) { x.hidden = open; });
        b.setAttribute('aria-expanded', String(!open)); b.textContent = open ? b.getAttribute('data-more-label') : 'কম দেখুন';
      });
    });
  }

  /* ---------- Toast for actions that belong to the Laravel build ---------- */
  var tt;
  function toast(msg) {
    var el = $('.toast') || document.body.appendChild(Object.assign(document.createElement('div'), { className: 'toast', role: 'status' }));
    el.textContent = msg; el.hidden = false; clearTimeout(tt); tt = setTimeout(function () { el.hidden = true; }, 2800);
  }
  window.samToast = toast;
  function demos() {
    document.addEventListener('click', function (e) {
      var a = e.target.closest('[data-demo]'); if (!a) return;
      e.preventDefault(); toast(a.getAttribute('data-demo'));
    });
    $$('form[data-demo-form]').forEach(function (f) {
      f.addEventListener('submit', function (e) { e.preventDefault(); toast(f.getAttribute('data-demo-form')); });
    });
  }

  /* ---------- Article: text size + copy link ---------- */
  function article() {
    var body = $('[data-article-body]'); if (!body) return;
    var sizes = [16, 18, 20, 22], i = +(store('sam-fs') || 1);
    var apply = function () { body.style.fontSize = sizes[i] + 'px'; store('sam-fs', i); };
    apply();
    $$('[data-fs]').forEach(function (b) { b.addEventListener('click', function () { i = Math.max(0, Math.min(sizes.length - 1, i + (+b.getAttribute('data-fs')))); apply(); }); });
    $$('[data-copy]').forEach(function (b) {
      b.addEventListener('click', function () {
        var url = location.href;
        if (navigator.clipboard) navigator.clipboard.writeText(url).then(function () { toast('লিংক কপি হয়েছে'); }, function () { toast(url); });
        else toast(url);
      });
    });
  }

  /* ---------- Location picker (division → district → upazila) ---------- */
  function location_() {
    var root = $('#loc'); if (!root) return;
    var L = window.SAM_LOC, dv = $('#ldiv'), ds = $('#ldis'), up = $('#lupa'), out = $('#lres'), head = $('#lhead');
    var opt = function (arr, first) { return '<option value="">' + first + '</option>' + arr.map(function (x) { return '<option>' + x + '</option>'; }).join(''); };
    dv.innerHTML = opt(Object.keys(L.div), 'সব বিভাগ');
    var draw = function () {
      var list = (window.SAM_INDEX || []).filter(function (s) {
        if (!s.loc) return false;
        return (!dv.value || s.loc[0] === dv.value) && (!ds.value || s.loc[1] === ds.value) && (!up.value || s.loc[2] === up.value);
      });
      head.textContent = (up.value || ds.value || dv.value || 'সারাদেশ') + ': ' + bn(list.length) + 'টি খবর';
      out.innerHTML = list.map(function (s) { return '<li class="border-b border-line"><a class="story grid grid-cols-[1fr_96px] gap-4 py-4" href="' + s.u + '"><span><span class="kick block mb-1">' + s.loc.filter(Boolean).join(' › ') + '</span><span class="hl block text-[18px]">' + s.t + '</span><span class="meta block mt-1">' + s.a + '</span></span><span class="ph aspect-square" data-scene="' + s.s + '" data-tone="' + s.tn + '"></span></a></li>'; }).join('') || '<li class="py-10 text-muted">এই এলাকার কোনো খবর এখনো নেই। আশপাশের জেলা বা পুরো বিভাগ বেছে দেখুন।</li>';
      paintPhotos(out);
      store('sam-loc', JSON.stringify([dv.value, ds.value, up.value]));
    };
    dv.addEventListener('change', function () { ds.innerHTML = opt(dv.value ? L.div[dv.value] : [], 'সব জেলা'); ds.disabled = !dv.value; up.innerHTML = opt([], 'সব উপজেলা'); up.disabled = true; draw(); });
    ds.addEventListener('change', function () { var u = L.upa[ds.value] || []; up.innerHTML = opt(u, u.length ? 'সব উপজেলা' : 'উপজেলা তালিকা প্রোডাকশনে'); up.disabled = !u.length; draw(); });
    up.addEventListener('change', draw);
    ds.innerHTML = opt([], 'সব জেলা'); up.innerHTML = opt([], 'সব উপজেলা');
    var saved = null; try { saved = JSON.parse(store('sam-loc') || 'null'); } catch (e) {}
    var preset = root.getAttribute('data-preset');
    if (preset) saved = preset.split('|');
    if (saved && saved[0]) { dv.value = saved[0]; dv.dispatchEvent(new Event('change')); if (saved[1]) { ds.value = saved[1]; ds.dispatchEvent(new Event('change')); if (saved[2]) { up.value = saved[2]; } } }
    draw();
  }

  /* ---------- E-paper viewer ---------- */
  function epaper() {
    var v = $('#epaper'); if (!v) return;
    var pages = $$('[data-page-thumb]'), cur = 0, zoom = 1, view = $('#ep-view'), lbl = $('#ep-label');
    var show = function (i) {
      cur = Math.max(0, Math.min(pages.length - 1, i));
      pages.forEach(function (p, j) { p.setAttribute('aria-current', j === cur ? 'true' : 'false'); });
      $$('[data-ep-page]', view).forEach(function (p, j) { p.hidden = j !== cur; });
      lbl.textContent = 'পাতা ' + bn(cur + 1) + ' / ' + bn(pages.length);
      $('#ep-prev').disabled = cur === 0; $('#ep-next').disabled = cur === pages.length - 1;
    };
    pages.forEach(function (p, j) { p.addEventListener('click', function () { show(j); }); });
    $('#ep-prev').addEventListener('click', function () { show(cur - 1); });
    $('#ep-next').addEventListener('click', function () { show(cur + 1); });
    $$('[data-zoom]').forEach(function (b) { b.addEventListener('click', function () { zoom = Math.max(1, Math.min(2, zoom + (+b.getAttribute('data-zoom')) * 0.25)); $('#ep-inner').style.width = (zoom * 100) + '%'; }); });
    document.addEventListener('keydown', function (e) { if (e.target.closest('input,select')) return; if (e.key === 'ArrowRight') show(cur + 1); if (e.key === 'ArrowLeft') show(cur - 1); });
    var date = $('#ep-date'); if (date) date.addEventListener('change', function () { toast(bn(date.value) + ' তারিখের সংস্করণ প্রোডাকশনে আর্কাইভ থেকে খুলবে'); });
    show(0);
  }

  /* ---------- Active section highlighting ---------- */
  function activeNav() {
    var nav = $('[data-nav]'); if (!nav || !('IntersectionObserver' in window)) return;
    var links = $$('a[href^="#"]', nav), map = {};
    links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (en) { if (!en.isIntersecting) return; links.forEach(function (a) { a.removeAttribute('aria-current'); }); var a = map[en.target.id]; if (a) a.setAttribute('aria-current', 'true'); });
    }, { rootMargin: '-35% 0px -60% 0px' });
    Object.keys(map).forEach(function (id) { var el = document.getElementById(id); if (el) io.observe(el); });
  }


  /* ---------- Subcategory filter on section pages ---------- */
  function subfilter() {
    var g = $('[data-subfilters]'); if (!g) return;
    var items = $$('[data-subitem]'), empty = $('[data-subempty]');
    $$('button', g).forEach(function (b) {
      b.addEventListener('click', function () {
        var v = b.getAttribute('data-sub'), n = 0;
        $$('button', g).forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
        items.forEach(function (it) { var on = !v || it.getAttribute('data-subitem') === v; it.hidden = !on; if (on) n++; });
        if (empty) empty.classList.toggle('hidden', n > 0);
      });
    });
  }


  /* ---------- Photocard: drawn by the browser (correct Bangla shaping), uploaded as PNG ---------- */
  function loadImg(src) {
    return new Promise(function (res) {
      if (!src) return res(null);
      var i = new Image();
      if (new URL(src, location.href).origin !== location.origin) i.crossOrigin = 'anonymous';
      i.onload = function () { res(i); }; i.onerror = function () { res(null); }; i.src = src;
    });
  }
  function wrap(ctx, text, maxW) {
    var words = text.split(/\s+/), lines = [], line = '';
    words.forEach(function (w) { var t = line ? line + ' ' + w : w; if (ctx.measureText(t).width > maxW && line) { lines.push(line); line = w; } else line = t; });
    if (line) lines.push(line);
    return lines;
  }
  async function drawCard(cfg) {
    var W = 1080, H = 1350, PH = 730, c = document.createElement('canvas'); c.width = W; c.height = H;
    var x = c.getContext('2d');
    try { await document.fonts.load('800 60px "Anek Bangla"'); await document.fonts.load('600 30px "Anek Bangla"'); } catch (e) {}
    x.fillStyle = '#0a0a0a'; x.fillRect(0, 0, W, H);
    var img = await loadImg(cfg.image);
    x.fillStyle = '#2b2b2b'; x.fillRect(0, 0, W, PH);
    if (img) { var s = Math.max(W / img.width, PH / img.height), w = img.width * s, h = img.height * s; x.drawImage(img, (W - w) / 2, (PH - h) / 2, w, h); }
    x.font = '700 34px "Anek Bangla"'; var kw = x.measureText(cfg.kicker).width;
    x.fillStyle = '#cf030b'; x.fillRect(40, 40, kw + 36, 58); x.fillStyle = '#fff'; x.textBaseline = 'middle'; x.fillText(cfg.kicker, 58, 71);
    x.save(); x.translate(110, PH); x.transform(1, 0, -0.45, 1, 0, 0); x.fillStyle = '#cf030b'; x.fillRect(-18, -60, 36, 150); x.restore();
    var size = 76, lines;
    do { x.font = '800 ' + size + 'px "Anek Bangla"'; lines = wrap(x, cfg.title, W - 120); size -= 4; } while (lines.length > 4 && size > 40);
    x.fillStyle = '#fff'; x.textBaseline = 'top';
    var lh = (size + 4) * 1.32, y = PH + 70 + Math.max(0, (4 - lines.length)) * lh * 0.25;
    lines.slice(0, 4).forEach(function (l, i) { x.fillText(l, 60, y + i * lh); });
    x.fillStyle = '#333'; x.fillRect(60, H - 130, W - 120, 2);
    var logo = await loadImg(cfg.logo);
    if (logo) { var lh2 = 78, lw = logo.width * lh2 / logo.height; x.drawImage(logo, 60, H - 108, lw, lh2); }
    x.font = '500 32px "Anek Bangla"'; x.fillStyle = '#bdbdbd'; x.textAlign = 'right'; x.textBaseline = 'middle'; x.fillText(cfg.date, W - 60, H - 69);
    return new Promise(function (res) { c.toBlob(res, 'image/png'); });
  }
  function photocards() {
    var src = $('#card-src'); if (!src) return;
    $$('form[data-card-form]').forEach(function (f) {
      f.addEventListener('submit', function (e) {
        if (f.dataset.ready) return;
        e.preventDefault();
        var btn = $('button', f); if (btn) { btn.disabled = true; btn.dataset.label = btn.textContent; btn.textContent = '…'; }
        var titleInput = $('#ed-title');
        drawCard({ title: (titleInput && titleInput.value) || src.dataset.title, kicker: src.dataset.kicker, image: src.dataset.image, logo: src.dataset.logo, date: src.dataset.date }).then(function (blob) {
          try { var dt = new DataTransfer(); dt.items.add(new File([blob], 'card.png', { type: 'image/png' })); $('input[name=card]', f).files = dt.files; } catch (err) {}
          f.dataset.ready = '1'; f.submit();
        }, function () { f.dataset.ready = '1'; f.submit(); });
      });
    });
  }
  function adsense() {
    $$('ins.adsbygoogle').forEach(function () { try { (window.adsbygoogle = window.adsbygoogle || []).push({}); } catch (e) {} });
    var ep = $('[data-epaper-date] select'); if (ep) ep.addEventListener('change', function () { location.href = '/epaper/' + ep.value; });
  }

  /* ================= Admin ================= */
  function i18n() {
    var btns = $$('[data-lang]'); if (!btns.length && !$('[data-en]')) return;
    var set = function (l) {
      document.documentElement.lang = l === 'en' ? 'en' : 'bn';
      $$('[data-en]').forEach(function (el) {
        if (!el.hasAttribute('data-bn')) el.setAttribute('data-bn', el.textContent);
        el.textContent = l === 'en' ? el.getAttribute('data-en') : el.getAttribute('data-bn');
      });
      $$('[data-en-ph]').forEach(function (el) {
        if (!el.hasAttribute('data-bn-ph')) el.setAttribute('data-bn-ph', el.getAttribute('placeholder') || '');
        el.setAttribute('placeholder', l === 'en' ? el.getAttribute('data-en-ph') : el.getAttribute('data-bn-ph'));
      });
      btns.forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-lang') === l)); });
      store('sam-admin-lang', l);
    };
    btns.forEach(function (b) { b.addEventListener('click', function () { set(b.getAttribute('data-lang')); }); });
    var saved = store('sam-admin-lang'); if (saved === 'en') set('en');
  }

  function adminUi() {
    // Mobile sidebar
    var sb = $('#sidebar');
    $$('[data-sidebar]').forEach(function (b) { b.addEventListener('click', function () { var o = sb.classList.toggle('-translate-x-full'); b.setAttribute('aria-expanded', String(!o)); $('#sb-scrim').classList.toggle('hidden', o); }); });
    var scrim = $('#sb-scrim'); if (scrim) scrim.addEventListener('click', function () { sb.classList.add('-translate-x-full'); scrim.classList.add('hidden'); });
    // OTP boxes
    var boxes = $$('[data-otp] input[data-digit]');
    var otpForm = $('[data-otp]') && $('[data-otp]').closest('form');
    if (otpForm) otpForm.addEventListener('submit', function () { var h = $('input[name=code]', otpForm); if (h) h.value = boxes.map(function (b) { return b.value; }).join(''); });
    boxes.forEach(function (b, i) {
      b.addEventListener('input', function () { b.value = b.value.replace(/\D/g, '').slice(-1); if (b.value && boxes[i + 1]) boxes[i + 1].focus(); });
      b.addEventListener('keydown', function (e) { if (e.key === 'Backspace' && !b.value && boxes[i - 1]) boxes[i - 1].focus(); });
      b.addEventListener('paste', function (e) { var t = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6); if (!t) return; e.preventDefault(); t.split('').forEach(function (c, j) { if (boxes[j]) boxes[j].value = c; }); (boxes[t.length] || boxes[5]).focus(); });
    });
    // Toggle switches
    $$('[data-switch]').forEach(function (s) { s.addEventListener('click', function () { var on = s.getAttribute('aria-checked') !== 'true'; s.setAttribute('aria-checked', String(on)); }); });
    // Live counters & photocard preview
    $$('[data-count]').forEach(function (inp) {
      var out = document.getElementById(inp.getAttribute('data-count')), max = +inp.getAttribute('maxlength') || 0;
      var u = function () { out.textContent = bn(inp.value.length) + (max ? ' / ' + bn(max) : ''); };
      inp.addEventListener('input', u); u();
    });
    $$('[data-mirror]').forEach(function (inp) {
      var targets = $$('[data-mirror-to="' + inp.getAttribute('data-mirror') + '"]');
      var u = function () { targets.forEach(function (t) { t.textContent = inp.value || t.getAttribute('data-empty') || ''; }); };
      inp.addEventListener('input', u); u();
    });
    // Cascading location selects in editor
    var ed = $('#ed-div');
    if (ed && window.SAM_LOC) {
      var L = window.SAM_LOC, d2 = $('#ed-dis'), d3 = $('#ed-upa');
      var o = function (a, f) { return '<option value="">' + f + '</option>' + a.map(function (x) { return '<option>' + x + '</option>'; }).join(''); };
      ed.innerHTML = o(Object.keys(L.div), '— বিভাগ —');
      ed.addEventListener('change', function () { d2.innerHTML = o(L.div[ed.value] || [], '— জেলা —'); d3.innerHTML = o([], '— উপজেলা —'); });
      d2.addEventListener('change', function () { d3.innerHTML = o(L.upa[d2.value] || [], '— উপজেলা —'); });
      ed.value = 'চট্টগ্রাম'; ed.dispatchEvent(new Event('change')); d2.value = 'নোয়াখালী'; d2.dispatchEvent(new Event('change')); d3.value = 'সুবর্ণচর';
    }
    // Modal dialogs: [data-open-dialog=id]
    $$('[data-open-dialog]').forEach(function (b) { b.addEventListener('click', function () { var d = document.getElementById(b.getAttribute('data-open-dialog')); if (d) { d.showModal(); lock(true); } }); });
    $$('dialog[data-modal]').forEach(function (d) {
      d.addEventListener('close', function () { lock(false); });
      d.addEventListener('click', function (e) { if (e.target === d || e.target.closest('[data-close]')) d.close(); });
    });
    // Reveal secret once (API token / recovery codes)
    $$('[data-reveal]').forEach(function (b) { b.addEventListener('click', function () { var t = document.getElementById(b.getAttribute('data-reveal')); t.hidden = false; b.hidden = true; }); });
    // Password visibility
    $$('[data-pw]').forEach(function (b) { b.addEventListener('click', function () { var i = document.getElementById(b.getAttribute('data-pw')); var show = i.type === 'password'; i.type = show ? 'text' : 'password'; b.setAttribute('aria-pressed', String(show)); }); });
    // Table filter tabs on posts list
    $$('[data-filter-tabs]').forEach(function (g) {
      var rows = $$('[data-status]', document.getElementById(g.getAttribute('data-filter-tabs')));
      $$('button', g).forEach(function (b) {
        b.addEventListener('click', function () {
          $$('button', g).forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
          var f = b.getAttribute('data-f');
          rows.forEach(function (r) { r.hidden = f !== 'all' && r.getAttribute('data-status') !== f; });
        });
      });
    });
    // Simple sortable lists (category order) with up/down buttons — keyboard accessible
    $$('[data-move]').forEach(function (b) {
      b.addEventListener('click', function () {
        var li = b.closest('li'), up = b.getAttribute('data-move') === 'up';
        var sib = up ? li.previousElementSibling : li.nextElementSibling; if (!sib) return;
        if (up) li.parentNode.insertBefore(li, sib); else li.parentNode.insertBefore(sib, li);
        b.focus(); toast('ক্রম বদলানো হয়েছে (প্রোটোটাইপ: সংরক্ষণ হয় না)');
      });
    });
    // Editor toolbar: real formatting inside the contenteditable body
    $$('[data-cmd]').forEach(function (b) {
      b.addEventListener('mousedown', function (e) { e.preventDefault(); });
      b.addEventListener('click', function () {
        var c = b.getAttribute('data-cmd'), v = b.getAttribute('data-val') || null;
        if (c === 'createLink') { v = 'https://'; }
        try { document.execCommand(c, false, v); } catch (e) {}
      });
    });
    var body = $('#ed-body');
    var edForm = $('[data-editor-form]');
    if (body && edForm) edForm.addEventListener('submit', function () { $('#ed-body-input').value = body.innerHTML; });
    if (body) {
      var wc = $('#ed-words');
      var w = function () { var n = (body.innerText || '').trim().split(/\s+/).filter(Boolean).length; wc.textContent = bn(n) + ' শব্দ'; };
      body.addEventListener('input', w); w();
      body.addEventListener('paste', function (e) {
        // Paste as plain text: strips foreign markup/scripts (security) and keeps Unicode only
        e.preventDefault();
        var t = (e.clipboardData || window.clipboardData).getData('text/plain');
        document.execCommand('insertText', false, t);
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    paintPhotos(document); dateLine(); drawer(); search(); tabs(); carousels(); small(); demos(); article(); location_(); epaper(); activeNav(); subfilter(); i18n(); adminUi(); photocards(); adsense();
  });
})();

/* Slow admin actions (source tests, discovery): show progress and block double submits */
document.querySelectorAll('form[data-busy]').forEach(function (f) {
  f.addEventListener('submit', function () {
    var b = f.querySelector('button');
    if (b) { b.disabled = true; b.dataset.label = b.textContent; b.textContent = document.documentElement.lang === 'en' ? 'Working…' : 'চলছে…'; }
  });
});
