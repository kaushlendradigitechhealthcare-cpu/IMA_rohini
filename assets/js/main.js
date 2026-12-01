/* DoctorHub – front-end behaviour (vanilla JS, no dependencies) */
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var BASE = (window.APP && APP.base) || '';
  var csrf = function () { var m = $('meta[name=csrf]'); return m ? m.content : ''; };
  var store = {
    get: function (k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} }
  };
  var debounce = function (fn, ms) { var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms); }; };
  var el = function (tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };

  /* ---------------- Header ---------------- */
  var header = $('#siteHeader');
  var toTop = $('#toTop');
  function onScroll() {
    var y = window.pageYOffset;
    if (header) header.classList.toggle('is-stuck', y > 10);
    if (toTop) toTop.hidden = y < 400;
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (toTop) toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });

  var navToggle = $('.nav-toggle'), mainNav = $('#mainNav');
  var navMQ = window.matchMedia ? window.matchMedia('(max-width: 1180px)') : { matches: window.innerWidth <= 1180 };
  function placeNav() { // sit the mobile menu directly under the header, whatever is above it (top bar, scroll position)
    if (!mainNav || !header) return;
    mainNav.style.setProperty('--nav-top', Math.max(0, Math.round(header.getBoundingClientRect().bottom)) + 'px');
  }
  function setNav(open) {
    if (!navToggle || !mainNav) return;
    if (open) placeNav();
    mainNav.classList.toggle('open', open);
    navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    navToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    if (open) { document.body.classList.add('no-scroll'); }
    else {
      $$('.has-sub.open', mainNav).forEach(function (li) { li.classList.remove('open'); var b = $('.sub-toggle', li); if (b) b.setAttribute('aria-expanded', 'false'); });
      if (!$$('.modal').some(function (x) { return !x.hidden; })) document.body.classList.remove('no-scroll');
    }
  }
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function () { setNav(!mainNav.classList.contains('open')); });
    // close after choosing a link / the CTA, or when tapping outside the panel on the header
    mainNav.addEventListener('click', function (e) { if (e.target.closest('a[href], .nav-cta')) setNav(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && mainNav.classList.contains('open')) { setNav(false); navToggle.focus(); } });
    window.addEventListener('resize', debounce(function () { if (!navMQ.matches && mainNav.classList.contains('open')) setNav(false); else if (mainNav.classList.contains('open')) placeNav(); }, 100));
    window.addEventListener('orientationchange', function () { setTimeout(function () { if (mainNav.classList.contains('open')) placeNav(); }, 250); });
  }
  $$('.sub-toggle').forEach(function (b) {
    b.addEventListener('click', function () {
      var li = b.parentNode, open = !li.classList.contains('open');
      if (navMQ.matches) $$('.has-sub.open').forEach(function (o) { if (o !== li) { o.classList.remove('open'); var ob = $('.sub-toggle', o); if (ob) ob.setAttribute('aria-expanded', 'false'); } });
      li.classList.toggle('open', open);
      b.setAttribute('aria-expanded', open);
    });
  });
  document.addEventListener('click', function (e) {
    $$('.has-sub.open').forEach(function (li) { if (!li.contains(e.target) && !navMQ.matches) { li.classList.remove('open'); var b = $('.sub-toggle', li); if (b) b.setAttribute('aria-expanded', 'false'); } });
  });

  /* ---------------- Hero slider ---------------- */
  $$('[data-hero]').forEach(function (hero) {
    var slides = $$('.hero__slide', hero), dots = $$('.hero__dots button', hero);
    if (slides.length < 2) return;
    var i = 0, timer, interval = parseInt(hero.getAttribute('data-interval'), 10) || 5000;
    function go(n) {
      slides[i].classList.remove('is-active'); if (dots[i]) dots[i].classList.remove('is-active');
      $$('a', slides[i]).forEach(function (a) { a.tabIndex = -1; });
      i = (n + slides.length) % slides.length;
      slides[i].classList.add('is-active'); if (dots[i]) dots[i].classList.add('is-active');
      $$('a', slides[i]).forEach(function (a) { a.tabIndex = 0; });
    }
    function play() { stop(); timer = setInterval(function () { go(i + 1); }, interval); }
    function stop() { clearInterval(timer); }
    $('.hero__prev', hero).addEventListener('click', function () { go(i - 1); play(); });
    $('.hero__next', hero).addEventListener('click', function () { go(i + 1); play(); });
    dots.forEach(function (d, n) { d.addEventListener('click', function () { go(n); play(); }); });
    hero.addEventListener('mouseenter', stop); hero.addEventListener('mouseleave', play);
    var sx = 0;
    hero.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; stop(); }, { passive: true });
    hero.addEventListener('touchend', function (e) { var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 40) go(i + (dx < 0 ? 1 : -1)); play(); });
    document.addEventListener('visibilitychange', function () { document.hidden ? stop() : play(); });
    play();
  });

  /* ---------------- Card sliders ---------------- */
  $$('[data-slider]').forEach(function (s) {
    var track = $('.slider__track', s), prev = $('.slider__prev', s), next = $('.slider__next', s);
    function step() { var slide = $('.slide', track); return slide ? slide.getBoundingClientRect().width + 20 : track.clientWidth; }
    function upd() {
      if (!prev) return;
      prev.disabled = track.scrollLeft < 5;
      next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 5;
      var hide = track.scrollWidth <= track.clientWidth + 5;
      prev.hidden = next.hidden = hide;
    }
    if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); });
    if (next) next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); });
    track.addEventListener('scroll', debounce(upd, 60), { passive: true });
    window.addEventListener('resize', debounce(upd, 150));
    upd();
  });

  /* ---------------- Modal helper ---------------- */
  var lastFocus = null;
  function openModal(m) {
    if (!m) return;
    lastFocus = document.activeElement;
    m.hidden = false; document.body.classList.add('no-scroll');
    var f = $('input:not([type=hidden]):not(.hp), button.btn, .modal__close', m);
    if (f && window.innerWidth > 700) setTimeout(function () { try { f.focus(); } catch (e) {} }, 60);
  }
  function closeModal(m) {
    if (!m || m.hidden) return;
    m.hidden = true;
    if (m.id === 'videoModal') $('#videoFrame').innerHTML = '';
    if (m.id === 'promoModal') $('#promoBody').innerHTML = '';
    if (!$$('.modal').some(function (x) { return !x.hidden; }) && !(mainNav && mainNav.classList.contains('open'))) document.body.classList.remove('no-scroll');
    if (lastFocus && lastFocus.focus) try { lastFocus.focus(); } catch (e) {}
  }
  document.addEventListener('click', function (e) {
    var open = e.target.closest('[data-modal-open]');
    if (open) { e.preventDefault(); openModal(document.getElementById(open.getAttribute('data-modal-open'))); return; }
    if (e.target.closest('[data-close]')) { closeModal(e.target.closest('.modal')); return; }
    if (e.target.classList && e.target.classList.contains('modal')) closeModal(e.target);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') $$('.modal').forEach(closeModal);
    var lb = $('#lightbox');
    if (lb && !lb.hidden) { if (e.key === 'ArrowLeft') lbStep(-1); if (e.key === 'ArrowRight') lbStep(1); }
  });

  /* ---------------- Video modal ---------------- */
  document.addEventListener('click', function (e) {
    var v = e.target.closest('[data-video]');
    if (!v) return;
    var id = v.getAttribute('data-video');
    if (!/^[\w-]{11}$/.test(id)) return;
    var f = document.createElement('iframe');
    f.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0';
    f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen'; f.allowFullscreen = true; f.title = 'Video player';
    var frame = $('#videoFrame'); frame.innerHTML = ''; frame.appendChild(f);
    openModal($('#videoModal'));
  });

  /* ---------------- Lightbox ---------------- */
  var lbItems = [], lbIndex = 0;
  function lbShow() {
    var a = lbItems[lbIndex]; if (!a) return;
    $('#lbImg').src = a.getAttribute('href'); $('#lbImg').alt = a.getAttribute('data-caption') || '';
    $('#lbCap').textContent = a.getAttribute('data-caption') || '';
    var multi = lbItems.length > 1; $('.lb-prev').hidden = $('.lb-next').hidden = !multi;
  }
  function lbStep(d) { lbIndex = (lbIndex + d + lbItems.length) % lbItems.length; lbShow(); }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-lightbox]');
    if (a) {
      e.preventDefault();
      var g = a.getAttribute('data-lightbox');
      lbItems = $$('[data-lightbox="' + g + '"]'); lbIndex = lbItems.indexOf(a); lbShow(); openModal($('#lightbox')); return;
    }
    if (e.target.closest('.lb-prev')) lbStep(-1);
    if (e.target.closest('.lb-next')) lbStep(1);
  });

  /* ---------------- Search suggestions ---------------- */
  function suggestUrl(kind, item) {
    return kind === 'spec' ? BASE + '/doctors.php?spec[]=' + item.id : item.url;
  }
  function initSuggest(input, box, opts) {
    opts = opts || {};
    var hl = -1, req = 0;
    function render(data, term) {
      box.innerHTML = '';
      var rows = [];
      if (!opts.onlyDoctors && data.specialties.length) {
        box.appendChild(el('h6', '', 'Specialities'));
        data.specialties.forEach(function (s) {
          var a = el('a'); a.href = suggestUrl('spec', s); a.appendChild(el('span', '', s.name)); box.appendChild(a); rows.push(a);
        });
      }
      if (data.doctors.length) {
        box.appendChild(el('h6', '', 'Doctors'));
        data.doctors.forEach(function (d) {
          var a = opts.pick ? el('button') : el('a'); if (opts.pick) a.type = 'button'; else a.href = d.url;
          var img = el('img'); img.src = d.img; img.alt = ''; img.width = 32; img.height = 32; a.appendChild(img);
          var w = el('span'); w.appendChild(document.createTextNode(d.name)); var sm = el('small', '', d.designation || ''); w.appendChild(sm); a.appendChild(w);
          if (opts.pick) a.addEventListener('click', function () { opts.pick(d); box.hidden = true; });
          box.appendChild(a); rows.push(a);
        });
      }
      if (!rows.length) box.appendChild(el('div', 'none', 'No matches for “' + term + '”. Press Enter to search anyway.'));
      box.hidden = false; hl = -1;
    }
    var run = debounce(function () {
      var term = input.value.trim();
      if (term.length < 2) { box.hidden = true; return; }
      var my = ++req;
      fetch(BASE + '/api/suggest.php?q=' + encodeURIComponent(term) + (opts.onlyDoctors ? '&type=doctor' : ''), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (my === req) render(d, term); })
        .catch(function () {});
    }, 200);
    input.addEventListener('input', run);
    input.addEventListener('focus', function () { if (input.value.trim().length >= 2 && box.children.length) box.hidden = false; });
    input.addEventListener('keydown', function (e) {
      var rows = $$('a, button', box);
      if (box.hidden || !rows.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); hl = (hl + (e.key === 'ArrowDown' ? 1 : -1) + rows.length) % rows.length;
        rows.forEach(function (r, i) { r.classList.toggle('is-hl', i === hl); });
      } else if (e.key === 'Enter' && hl > -1) { e.preventDefault(); rows[hl].click(); if (rows[hl].href) location.href = rows[hl].href; }
      else if (e.key === 'Escape') box.hidden = true;
    });
    document.addEventListener('click', function (e) { if (!box.contains(e.target) && e.target !== input) box.hidden = true; });
  }
  $$('[data-suggest]').forEach(function (inp) { var box = inp.closest('.suggest-wrap').querySelector('.suggest'); if (box) initSuggest(inp, box); });

  $$('select[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

  /* ---------------- Speciality modal search ---------------- */
  var specSearch = $('#specSearch');
  if (specSearch) {
    specSearch.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    specSearch.addEventListener('input', function () {
      var t = specSearch.value.trim().toLowerCase(), any = false;
      $$('#specList [data-group]').forEach(function (g) {
        var vis = 0;
        $$('.check', g).forEach(function (c) { var m = !t || c.getAttribute('data-name').indexOf(t) > -1; c.classList.toggle('is-hidden', !m); if (m) vis++; });
        g.hidden = vis === 0; if (vis) any = true;
      });
      $('.spec-empty').hidden = any;
    });
  }

  /* ---------------- Appointment modal ---------------- */
  var appt = $('#apptModal');
  if (appt) {
    var apptSubDefault = $('#apptSub').textContent, form = $('#apptForm'), idEl = $('#apptDoctorId'), pick = $('#apptDoctorPick'), shown = $('#apptDoctorShown'), nameEl = $('#apptDoctorName');
    function setDoctor(id, name) {
      idEl.value = id || '';
      if (id) { nameEl.textContent = name; shown.hidden = false; pick.hidden = true; $('#apptSub').textContent = 'with ' + name; }
      else { shown.hidden = true; pick.hidden = false; $('#apptSub').textContent = apptSubDefault; }
    }
    $('#apptDoctorClear').addEventListener('click', function () { setDoctor('', ''); });
    initSuggest($('#apptDoctorSearch'), $('#apptDoctorList'), { onlyDoctors: true, pick: function (d) { setDoctor(d.id, d.name); } });

    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-book]');
      if (!b) return;
      e.preventDefault();
      if (mainNav && mainNav.classList.contains('open')) { mainNav.classList.remove('open'); document.body.classList.remove('no-scroll'); }
      $('#apptFormWrap').hidden = false; $('#apptDone').hidden = true; $('#apptError').hidden = true;
      setDoctor(b.getAttribute('data-doctor-id'), b.getAttribute('data-doctor-name'));
      var note = b.getAttribute('data-note'), msg = $('#apptMsg');   // e.g. “Health package: Heart Care Package (₹4,999)”
      if (msg) { if (note) msg.value = note; else if (/^Health package:/.test(msg.value)) msg.value = ''; }
      openModal(appt);
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var err = $('#apptError'), btn = $('#apptSubmit');
      err.hidden = true;
      if (form.name.value.trim().length < 2) { err.textContent = 'Please enter your name.'; err.hidden = false; return; }
      if (form.phone.value.replace(/\D/g, '').length < 7) { err.textContent = 'Please enter a valid mobile number.'; err.hidden = false; return; }
      btn.disabled = true; btn.textContent = 'Sending…';
      fetch(BASE + '/api/appointment.php', { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf() } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) { err.textContent = d.error || 'Something went wrong.'; err.hidden = false; return; }
          $('#apptDoneMsg').textContent = d.message || 'Thank you!';
          var wa = $('#apptWaBtn'); if (d.wa) { wa.href = d.wa; wa.hidden = false; } else wa.hidden = true;
          $('#apptFormWrap').hidden = true; $('#apptDone').hidden = false; form.reset();
        })
        .catch(function () { err.textContent = 'Network error. Please try again.'; err.hidden = false; })
        .then(function () { btn.disabled = false; btn.textContent = 'Submit Request'; });
    });
  }

  /* ---------------- Contact form ---------------- */
  var cf = $('#contactForm');
  if (cf) {
    cf.addEventListener('submit', function (e) {
      e.preventDefault();
      var err = $('#contactError'), ok = $('#contactOk'), btn = $('#contactSubmit');
      err.hidden = ok.hidden = true; btn.disabled = true;
      fetch(BASE + '/api/contact.php', { method: 'POST', body: new FormData(cf), credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf() } })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (d.ok) { ok.hidden = false; cf.reset(); } else { err.textContent = d.error || 'Something went wrong.'; err.hidden = false; } })
        .catch(function () { err.textContent = 'Network error. Please try again.'; err.hidden = false; })
        .then(function () { btn.disabled = false; });
    });
  }

  /* ---------------- Chat bot ---------------- */
  var bot = $('#bot');
  if (bot) {
    var msgs = $('#botMsgs'), inp = $('#botInput'), greeted = false;
    function say(html, me) {
      var m = el('div', 'bot__msg ' + (me ? 'bot__msg--me' : 'bot__msg--bot'));
      if (me) m.textContent = html; else {
        m.innerHTML = html;
        $$('a[href]', m).forEach(function (a) { var h = a.getAttribute('href'); if (!/^(https?:|\/|#|tel:|mailto:)/i.test(h)) a.setAttribute('href', BASE + '/' + h); });
      }
      msgs.appendChild(m); msgs.scrollTop = msgs.scrollHeight;
    }
    function ask(q) {
      if (!q) return; say(q, true);
      fetch(BASE + '/api/bot.php?q=' + encodeURIComponent(q)).then(function (r) { return r.json(); })
        .then(function (d) { say(d.answer); }).catch(function () { say('Sorry, something went wrong. Please call us.'); });
    }
    $('#botOpen').addEventListener('click', function () {
      bot.hidden = !bot.hidden;
      if (!bot.hidden && !greeted) { greeted = true; say('Hello! 👋 I can help with appointments, timings and finding doctors. What do you need?'); }
      if (!bot.hidden) inp.focus();
    });
    $('#botClose').addEventListener('click', function () { bot.hidden = true; });
    $('#botForm').addEventListener('submit', function (e) { e.preventDefault(); var q = inp.value.trim(); inp.value = ''; ask(q); });
    $$('#botQuick button').forEach(function (b) { b.addEventListener('click', function () { ask(b.textContent === 'Cancer care' ? 'cancer' : b.getAttribute('data-q')); }); });
  }

  /* ---------------- Home popups (event banner + promo, timers from admin) ---------------- */
  var pd = $('#popupData'), pm = $('#promoModal');
  if (pd && pm) {
    var list = [];
    try { list = JSON.parse(pd.textContent) || []; } catch (e) {}
    var queue = [], showing = false;
    /* Event popup details: title, date, venue and a live countdown to the event day (India time). */
    function eventInfo(p) {
      var box = el('div', 'pop-event');
      var target = p.ts ? Date.parse(p.ts) : NaN, cd = null;
      if (!isNaN(target)) {
        cd = el('div', 'pop-count'); box.appendChild(cd);
        var started = false;
        var tick = function () {
          if (started && !cd.isConnected) return;     // popup closed -> stop the timer
          started = true;
          var d = target - Date.now();
          if (d <= 0) { cd.className = 'pop-count pop-count--now'; cd.textContent = d > -86400000 ? 'Happening today' : ''; if (d <= -86400000) cd.hidden = true; return; }
          var parts = [[Math.floor(d / 864e5), 'Days'], [Math.floor(d % 864e5 / 36e5), 'Hrs'], [Math.floor(d % 36e5 / 6e4), 'Min'], [Math.floor(d % 6e4 / 1e3), 'Sec']];
          cd.innerHTML = '';
          parts.forEach(function (x) { var u = el('span', 'pop-count__u'); u.appendChild(el('b', '', (x[0] < 10 ? '0' : '') + x[0])); u.appendChild(el('small', '', x[1])); cd.appendChild(u); });
          setTimeout(tick, 1000);
        };
        tick();
      }
      if (p.title) box.appendChild(el('h3', '', p.title));
      var meta = [];
      if (p.date) meta.push(p.date); if (p.place) meta.push(p.place);
      if (meta.length) box.appendChild(el('p', 'pop-event__meta', meta.join('  \u2022  ')));
      return box;
    }
    function showNext() {
      if (showing || !queue.length) return;
      var p = queue.shift(); showing = true;
      var body = $('#promoBody'); body.innerHTML = '';
      var img = el('img'); img.src = p.image; img.alt = p.alt || '';
      if (p.link) { var a = el('a'); a.href = p.link; a.appendChild(img); body.appendChild(a); } else body.appendChild(img);
      if (p.type === 'promo' && (p.title || p.text)) {
        var t = el('div', 'pop-text'); if (p.title) t.appendChild(el('h3', '', p.title)); if (p.text) t.appendChild(el('p', '', p.text)); body.appendChild(t);
      }
      if (p.type === 'event') body.appendChild(eventInfo(p));
      var acts = el('div', 'pop-actions');
      if (p.link) { var b = el('a', 'btn btn-accent pop-btn', p.button || 'Learn More'); b.href = p.link; acts.appendChild(b); }
      var later = el('button', 'pop-later', 'Maybe later'); later.type = 'button'; later.setAttribute('data-close', ''); acts.appendChild(later);
      body.appendChild(acts);
      store.set('popup_' + p.key, '1'); openModal(pm);
    }
    new MutationObserver(function () { if (pm.hidden) { showing = false; setTimeout(showNext, 400); } }).observe(pm, { attributes: true, attributeFilter: ['hidden'] });
    list.forEach(function (p) {
      if (!p.image || store.get('popup_' + p.key)) return;
      setTimeout(function () {
        queue.push(p);
        var busy = $$('.modal').some(function (m) { return !m.hidden; });
        if (!busy) showNext();
      }, Math.max(0, p.delay || 0) * 1000);
    });
  }

  var reduceMotion = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------------- Hero frame: pictures + videos (cross-fade) ---------------- */
  $$('[data-fader]').forEach(function (box) {
    var slides = $$('.hx-frame__slide', box), dots = $$('.hx-frame__dots button', box);
    if (slides.length < 2) return;
    var i = 0, timer, x0 = null, visible = true, delay = parseInt(box.getAttribute('data-interval'), 10) || 5000;
    function vid(n) { return $('video[data-hxvideo]', slides[n]); }
    function resetYT(sl) {
      var f = $('iframe', sl), b = $('.hx-yt', sl);
      if (f) f.remove();
      if (b) b.hidden = false;
    }
    function setPlayIcon(v) { var b = $('[data-vplay]', v.parentNode); if (b) { b.classList.toggle('is-paused', v.paused); b.setAttribute('aria-label', v.paused ? 'Play video' : 'Pause video'); } }
    function tryPlay(v) { if (reduceMotion || !visible) return; var p = v.play(); if (p && p.catch) p.catch(function () {}); }
    function activate() {
      slides.forEach(function (sl, k) {
        var v = $('video[data-hxvideo]', sl);
        if (k !== i) { if (v) v.pause(); resetYT(sl); }
      });
      var v = vid(i); if (v) { try { v.currentTime = 0; } catch (e) {} tryPlay(v); }
    }
    function go(n) {
      slides[i].classList.remove('is-active'); if (dots[i]) dots[i].classList.remove('is-active');
      $$('a', slides[i]).forEach(function (a) { a.tabIndex = -1; });
      i = (n + slides.length) % slides.length;
      slides[i].classList.add('is-active'); if (dots[i]) dots[i].classList.add('is-active');
      $$('a', slides[i]).forEach(function (a) { a.tabIndex = 0; });
      activate(); play();
    }
    function stop() { clearTimeout(timer); }
    /* Picture slides advance after the interval; an uploaded video advances when it has finished (max 60 s); a YouTube video holds the slider while it plays. */
    function play() {
      stop(); if (reduceMotion || !visible) return;
      var v = vid(i), yt = $('iframe', slides[i]);
      if (yt) return;
      timer = setTimeout(function () { go(i + 1); }, v ? 60000 : delay);
    }
    $$('video[data-hxvideo]', box).forEach(function (v) {
      v.addEventListener('ended', function () { if (slides[i].contains(v)) go(i + 1); });
      v.addEventListener('play', function () { setPlayIcon(v); }); v.addEventListener('pause', function () { setPlayIcon(v); });
      v.addEventListener('error', function () { if (slides[i].contains(v)) go(i + 1); }, true);
      if (reduceMotion) v.controls = true;
    });
    $$('[data-vplay]', box).forEach(function (b) { b.addEventListener('click', function () {
      var v = $('video', b.parentNode.parentNode); if (!v) return;
      if (v.paused) { v.play(); play(); } else { v.pause(); stop(); }
    }); });
    $$('[data-vmute]', box).forEach(function (b) { b.addEventListener('click', function () {
      var v = $('video', b.parentNode.parentNode); if (!v) return;
      v.muted = !v.muted; b.setAttribute('aria-pressed', String(!v.muted)); b.setAttribute('aria-label', v.muted ? 'Unmute video' : 'Mute video');
      var on = $('[data-on]', b), off = $('[data-off]', b); if (on) on.hidden = v.muted; if (off) off.hidden = !v.muted;
    }); });
    $$('.hx-yt', box).forEach(function (b) { b.addEventListener('click', function () {
      var f = document.createElement('iframe');
      f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(b.getAttribute('data-yt')) + '?autoplay=1&rel=0&playsinline=1&modestbranding=1';
      f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen'; f.allowFullscreen = true; f.title = 'Video'; f.className = 'hx-yt__frame';
      b.hidden = true; b.parentNode.insertBefore(f, b); stop();
    }); });
    dots.forEach(function (d, k) { d.addEventListener('click', function () { go(k); }); });
    box.addEventListener('mouseenter', function () { if (!vid(i)) stop(); }); box.addEventListener('mouseleave', play);
    box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', function (e) { if (x0 !== null) { var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) go(i + (dx < 0 ? 1 : -1)); } x0 = null; });
    document.addEventListener('visibilitychange', function () {
      var v = vid(i);
      if (document.hidden) { stop(); if (v) v.pause(); } else { if (v) tryPlay(v); play(); }
    });
    if ('IntersectionObserver' in window) new IntersectionObserver(function (en) {
      visible = en[0].isIntersecting; var v = vid(i);
      if (!visible) { stop(); if (v) v.pause(); } else { if (v) tryPlay(v); play(); }
    }, { threshold: 0.25 }).observe(box);
    activate(); play();
  });

  /* ---------------- Home advertisement banner ---------------- */
  $$('[data-adslider]').forEach(function (box) {
    var track = $('.hx-adslider__track', box), slides = $$('.hx-adslider__slide', box);
    if (!track || slides.length < 2) return;
    var dots = $$('.hx-adslider__dots button', box), i = 0, timer, x0 = null, delay = parseInt(box.getAttribute('data-interval'), 10) || 5000;
    function go(n) {
      i = (n + slides.length) % slides.length;
      track.style.transform = 'translateX(' + (-i * 100) + '%)';
      dots.forEach(function (d, k) { d.classList.toggle('is-active', k === i); });
      slides.forEach(function (sl, k) { $$('a', sl).forEach(function (a) { a.tabIndex = k === i ? 0 : -1; }); });
    }
    function stop() { clearInterval(timer); }
    function play() { stop(); if (!reduceMotion) timer = setInterval(function () { go(i + 1); }, delay); }
    var pv = $('.hx-adslider__prev', box), nx = $('.hx-adslider__next', box);
    if (pv) pv.addEventListener('click', function () { go(i - 1); play(); });
    if (nx) nx.addEventListener('click', function () { go(i + 1); play(); });
    dots.forEach(function (d, k) { d.addEventListener('click', function () { go(k); play(); }); });
    box.addEventListener('mouseenter', stop); box.addEventListener('mouseleave', play);
    box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; stop(); }, { passive: true });
    box.addEventListener('touchend', function (e) { if (x0 !== null) { var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) go(dx < 0 ? i + 1 : i - 1); } x0 = null; play(); });
    document.addEventListener('visibilitychange', function () { document.hidden ? stop() : play(); });
    go(0); play();
  });

  /* ---------------- Hero search: “condition” fills the search box when it is empty ---------------- */
  $$('[data-herosearch]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var q = f.elements.q, c = f.elements.cond;
      if (c) { if (q && !q.value.trim() && c.value) q.value = c.value; c.disabled = true; }
      if (f.elements['spec[]'] && !f.elements['spec[]'].value) f.elements['spec[]'].disabled = true;
    });
  });

  /* ---------------- FAQ accordion (one open at a time) ---------------- */
  $$('[data-accordion]').forEach(function (acc) {
    $$('details', acc).forEach(function (d) {
      d.addEventListener('toggle', function () { if (d.open) $$('details', acc).forEach(function (o) { if (o !== d) o.open = false; }); });
    });
  });

  /* ---------------- Locations: switch map + directions ---------------- */
  $$('.hx-loc').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('.hx-loc').forEach(function (o) { o.classList.toggle('is-active', o === b); });
      var map = $('#hxMap'), dir = $('#hxDirections');
      if (map && b.getAttribute('data-map')) map.src = b.getAttribute('data-map');
      if (dir && b.getAttribute('data-dir')) dir.href = b.getAttribute('data-dir');
    });
  });

  /* ---------------- Scroll reveal + stat count-up ---------------- */
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var revealEls = $$('[data-reveal]');
  if (revealEls.length) {
    if (!('IntersectionObserver' in window) || reduce) { revealEls.forEach(function (n) { n.classList.add('is-in'); }); }
    else {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
      revealEls.forEach(function (n) { io.observe(n); });
      // safety net: never leave content hidden if the observer is slow
      setTimeout(function () { revealEls.forEach(function (n) { n.classList.add('is-in'); }); }, 4000);
    }
  }
  $$('.stat strong').forEach(function (n) {
    var m = n.textContent.match(/^(\D*)([\d,]+)(.*)$/);
    if (!m || reduce || !('IntersectionObserver' in window)) return;
    var target = parseInt(m[2].replace(/,/g, ''), 10), pre = m[1], post = m[3];
    if (!target) return;
    var co = new IntersectionObserver(function (en) {
      if (!en[0].isIntersecting) return; co.disconnect();
      var t0 = null;
      (function tick(ts) {
        t0 = t0 || ts; var p = Math.min(1, (ts - t0) / 1200), v = Math.round(target * (1 - Math.pow(1 - p, 3)));
        n.textContent = pre + v.toLocaleString('en-IN') + post; if (p < 1) requestAnimationFrame(tick);
      })(performance.now());
    }); co.observe(n);
  });
})();
