/* ZooFlow — small progressive enhancements. Everything works without JS too. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var focusable = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), summary';

  /* ---- Sidebar overlay (≤800px): focus containment, Esc, backdrop, focus return ---- */
  var sidebar = $('#sidebar'), toggle = $('.menu-toggle'), scrim = $('.scrim');
  var mobile = window.matchMedia('(max-width: 800px)');
  function setNav(open) {
    if (!sidebar || !toggle) return;
    var on = open && mobile.matches;
    document.body.classList.toggle('nav-open', on);
    toggle.setAttribute('aria-expanded', String(on));
    if (scrim) scrim.hidden = !on;
    if ('inert' in sidebar) sidebar.inert = mobile.matches && !on;
    if (on) { var f = $('a[aria-current], a', sidebar); if (f) f.focus(); }
  }
  if (toggle) {
    toggle.addEventListener('click', function () { setNav(!document.body.classList.contains('nav-open')); });
    if (scrim) scrim.addEventListener('click', function () { setNav(false); toggle.focus(); });
    var onChange = function () { setNav(false); };
    if (mobile.addEventListener) mobile.addEventListener('change', onChange); else if (mobile.addListener) mobile.addListener(onChange);
    setNav(false);
  }

  /* ---- Popover menus (account menu, row action menus) ---- */
  function closeMenu(btn, restore) {
    var pop = document.getElementById(btn.getAttribute('aria-controls'));
    if (pop) pop.hidden = true;
    btn.setAttribute('aria-expanded', 'false');
    if (restore) btn.focus();
  }
  $$('[data-menu]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var pop = document.getElementById(btn.getAttribute('aria-controls'));
      var open = btn.getAttribute('aria-expanded') !== 'true';
      $$('[data-menu][aria-expanded="true"]').forEach(function (b) { if (b !== btn) closeMenu(b); });
      pop.hidden = !open;
      btn.setAttribute('aria-expanded', String(open));
      if (open) { var f = $(focusable, pop); if (f) f.focus(); }
    });
  });
  document.addEventListener('click', function (e) {
    $$('[data-menu][aria-expanded="true"]').forEach(function (b) {
      var pop = document.getElementById(b.getAttribute('aria-controls'));
      if (!pop.contains(e.target)) closeMenu(b);
    });
    $$('details.more[open]').forEach(function (d) { if (!d.contains(e.target)) d.open = false; });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var open = $('[data-menu][aria-expanded="true"]');
      if (open) { closeMenu(open, true); return; }
      var more = $('details.more[open]');
      if (more) { more.open = false; $('summary', more).focus(); return; }
      if (document.body.classList.contains('nav-open')) { setNav(false); toggle.focus(); }
      return;
    }
    if (e.key === 'Tab' && document.body.classList.contains('nav-open')) {
      var items = $$(focusable, sidebar).filter(function (n) { return n.getClientRects().length; });
      if (!items.length) return;
      var first = items[0], last = items[items.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  /* ---- Tbilisi clock ---- */
  var clock = $('.clock');
  if (clock && window.Intl) {
    var fmt = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Tbilisi', hour: '2-digit', minute: '2-digit' });
    var tick = function () { clock.textContent = fmt.format(new Date()); };
    tick(); setInterval(tick, 30000);
  }

  /* ---- Spending chart: period aware, values on hover AND focus ---- */
  var chart = $('#spend-chart');
  if (chart) {
    var series = JSON.parse(chart.getAttribute('data-series') || '[]');
    var bars = $('.bars', chart), axis = $('.axis', chart), legend = $('.chart-value', chart), period = $('#chart-period');
    var money = function (v) { return String(Math.round(v)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₾'; };
    var draw = function () {
      var n = period ? parseInt(period.value, 10) : 6;
      var rows = series.slice(-n), max = 0, total = 0;
      rows.forEach(function (r) { max = Math.max(max, r.v); total += r.v; });
      legend.textContent = 'სულ ' + money(total) + ' · ' + n + ' თვე';
      bars.innerHTML = rows.map(function (r) {
        var h = max ? Math.max(2, r.v / max * 100) : 2;
        return '<button type="button" class="bar' + (r.v === max && max > 0 ? ' peak' : '') + '" style="height:' + h + '%" aria-label="' + r.l + ' · ' + money(r.v) + '"></button>';
      }).join('');
      axis.innerHTML = rows.map(function (r) { return '<span>' + r.s + '</span>'; }).join('');
      $$('button', bars).forEach(function (b) {
        b.onfocus = b.onpointerenter = b.onclick = function () { legend.textContent = b.getAttribute('aria-label'); };
      });
    };
    if (period) period.addEventListener('change', draw);
    draw();
  }

  /* ---- Confirmations for destructive or irreversible actions ---- */
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-confirm]');
    if (!el) return;
    var need = el.getAttribute('data-needs-comment'), box = need && document.getElementById(need);
    if (box && !box.value.trim()) return; /* the comment check below blocks it first */
    if (!window.confirm(el.getAttribute('data-confirm'))) { e.preventDefault(); e.stopImmediatePropagation(); }
  }, true);

  /* ---- Decision form: reject / ask-info need a comment ---- */
  $$('[data-needs-comment]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      var box = document.getElementById(btn.getAttribute('data-needs-comment'));
      if (box && !box.value.trim()) {
        e.preventDefault();
        var msg = $('#' + box.id + '-error');
        if (msg) { msg.hidden = false; }
        box.setAttribute('aria-invalid', 'true');
        box.focus();
      }
    });
  });

  /* ---- Busy submit: block double submits, keep the clicked button's name/value ---- */
  $$('form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.getAttribute('data-busy') === '1') { e.preventDefault(); return; }
      if (form.method && form.method.toLowerCase() === 'get') return;
      form.setAttribute('data-busy', '1');
      var btn = e.submitter || $('button[type="submit"], button:not([type])', form);
      if (btn) { btn.setAttribute('aria-busy', 'true'); }
      var status = $('.busy-status', form);
      if (status) status.textContent = 'იგზავნება…';
    });
  });
  window.addEventListener('pageshow', function () {
    $$('form[data-busy]').forEach(function (f) { f.removeAttribute('data-busy'); });
    $$('[aria-busy="true"]').forEach(function (b) { b.removeAttribute('aria-busy'); });
  });

  /* ---- Error summary gets focus so screen readers announce it ---- */
  var summary = $('.error-summary');
  if (summary) summary.focus();

  /* ---- Inline category rename: open/close with explicit buttons ---- */
  $$('[data-edit-open]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = document.getElementById(b.getAttribute('data-edit-open'));
      d.open = true; b.setAttribute('aria-expanded', 'true');
      var input = $('input[type="text"]', d); if (input) { input.focus(); input.select(); }
    });
  });
  $$('[data-edit-cancel]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = document.getElementById(b.getAttribute('data-edit-cancel'));
      d.open = false;
      var opener = $('[data-edit-open="' + d.id + '"]') || $('summary', d);
      if (opener) { if (opener.hasAttribute('aria-expanded')) opener.setAttribute('aria-expanded', 'false'); opener.focus(); }
    });
  });

  /* ---- Login: password reveal + Caps Lock hint ---- */
  var pw = $('#login-password'), reveal = $('#reveal'), caps = $('#caps');
  if (pw && reveal) {
    reveal.hidden = false;
    reveal.addEventListener('click', function () {
      var show = pw.type === 'password';
      pw.type = show ? 'text' : 'password';
      reveal.setAttribute('aria-pressed', String(show));
      reveal.setAttribute('aria-label', show ? 'პაროლის დამალვა' : 'პაროლის ჩვენება');
    });
    var capsCheck = function (e) { if (caps) caps.hidden = !(e.getModifierState && e.getModifierState('CapsLock')); };
    pw.addEventListener('keydown', capsCheck); pw.addEventListener('keyup', capsCheck);
    pw.addEventListener('blur', function () { if (caps) caps.hidden = true; });
  }
})();
