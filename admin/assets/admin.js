(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  function toast(msg, type) {
    var t = document.createElement('div'); t.className = 'toast toast--' + (type || 'info'); t.setAttribute('role', 'status'); t.textContent = msg;
    document.body.appendChild(t); setTimeout(function () { t.classList.add('is-out'); setTimeout(function () { t.remove(); }, 450); }, 4000);
  }

  // mobile sidebar
  var btn = $('#menuBtn'), side = $('#side');
  if (btn && side) {
    btn.addEventListener('click', function (e) { e.stopPropagation(); side.classList.toggle('open'); });
    document.addEventListener('click', function (e) { if (side.classList.contains('open') && !side.contains(e.target)) side.classList.remove('open'); });
  }

  // nicer confirm dialog for destructive actions
  var dlg = $('#dlg'), pending = null;
  function closeDlg() { dlg.hidden = true; pending = null; }
  document.addEventListener('submit', function (e) {
    var f = e.target, m = f.getAttribute && f.getAttribute('data-confirm');
    if (!m || f.__ok || !dlg) return;
    e.preventDefault(); pending = f; $('#dlgMsg').textContent = m; dlg.hidden = false; $('[data-dlg-no]', dlg).focus();
  });
  if (dlg) {
    $('[data-dlg-yes]', dlg).addEventListener('click', function () { var f = pending; closeDlg(); if (f) { f.__ok = true; f.submit(); } });
    $('[data-dlg-no]', dlg).addEventListener('click', closeDlg);
    dlg.addEventListener('click', function (e) { if (e.target === dlg) closeDlg(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !dlg.hidden) closeDlg(); });
  }

  // live image preview
  $$('input[type=file][data-preview]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var img = inp.closest('.img-field').querySelector('[data-current]');
      if (inp.files && inp.files[0] && img) {
        if (inp.files[0].size > 5 * 1024 * 1024) { toast('This image is larger than 5 MB.', 'error'); inp.value = ''; return; }
        img.src = URL.createObjectURL(inp.files[0]); img.hidden = false;
      }
    });
  });

  // speciality (many) search
  $$('[data-many-search]').forEach(function (s) {
    var box = document.getElementById(s.getAttribute('data-many-search'));
    s.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    s.addEventListener('input', function () {
      var t = s.value.trim().toLowerCase();
      $$('.check', box).forEach(function (c) { c.hidden = t && c.getAttribute('data-label').indexOf(t) === -1; });
    });
  });


  // ---- Speciality picker: chips + search + "Add Speciality" (creates it via AJAX) ----
  $$('[data-picker]').forEach(function (pk) {
    var list = $('[data-list]', pk), chips = $('[data-chips]', pk), count = $('[data-count]', pk),
        search = $('[data-picker-search]', pk), panel = $('[data-picker-new]', pk), empty = $('[data-empty]', pk),
        nName = $('[data-new-name]', pk), nKw = $('[data-new-keywords]', pk), msg = $('[data-new-msg]', pk),
        field = pk.getAttribute('data-field'), url = pk.getAttribute('data-add-url');
    var csrf = function () { var m = $('meta[name=csrf]'); return m ? m.content : ''; };
    var labels = function () { return $$('.check', list); };
    function mk(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

    function renderChips() {
      chips.innerHTML = '';
      var on = labels().filter(function (l) { return $('input', l).checked; });
      count.textContent = on.length;
      if (!on.length) { chips.appendChild(mk('span', 'picker__none', 'Nothing selected yet')); return; }
      on.forEach(function (l) {
        var chip = mk('span', 'chip', $('span', l).textContent), x = mk('button', '', '×');
        x.type = 'button'; x.setAttribute('aria-label', 'Remove ' + chip.firstChild.textContent);
        x.addEventListener('click', function () { $('input', l).checked = false; renderChips(); });
        chip.appendChild(x); chips.appendChild(chip);
      });
    }
    function filter() {
      var t = search.value.trim().toLowerCase(), shown = 0;
      labels().forEach(function (l) { var hide = t && l.getAttribute('data-label').indexOf(t) === -1; l.hidden = !!hide; if (!hide) shown++; });
      empty.hidden = shown > 0;
    }
    function openPanel() {
      panel.hidden = false; msg.textContent = '';
      if (!nName.value) nName.value = search.value.trim();
      nName.focus();
    }
    function closePanel() { panel.hidden = true; nName.value = ''; nKw.value = ''; var nf0 = $('[data-new-image]', pk); if (nf0) nf0.value = ''; msg.textContent = ''; }

    list.addEventListener('change', renderChips);
    search.addEventListener('input', filter);
    search.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      var vis = labels().filter(function (l) { return !l.hidden; });
      if (vis.length === 1) { var cb = $('input', vis[0]); cb.checked = !cb.checked; renderChips(); }
      else if (!vis.length && search.value.trim()) openPanel();
    });
    $('[data-picker-add]', pk).addEventListener('click', function () { panel.hidden ? openPanel() : closePanel(); });
    $('[data-new-cancel]', pk).addEventListener('click', closePanel);
    [nName, nKw].forEach(function (i) { i.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); save(); } }); });
    $('[data-new-save]', pk).addEventListener('click', save);

    function save() {
      var name = nName.value.trim();
      if (name.length < 2) { msg.textContent = 'Please type the speciality name.'; msg.className = 'is-err'; nName.focus(); return; }
      var btn = $('[data-new-save]', pk); btn.disabled = true; msg.className = ''; msg.textContent = 'Saving…';
      var fd = new FormData(); fd.append('name', name); fd.append('keywords', nKw.value.trim()); fd.append('csrf', csrf()); var nf = $('[data-new-image]', pk); if (nf && nf.files[0]) fd.append('image', nf.files[0]);
      fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) { msg.className = 'is-err'; msg.textContent = d.error || 'Could not save.'; return; }
          var label = labels().filter(function (l) { return $('input', l).value === String(d.id); })[0];
          if (!label) {
            label = mk('label', 'check check--sm'); label.setAttribute('data-label', d.name.toLowerCase());
            var cb = document.createElement('input'); cb.type = 'checkbox'; cb.name = field; cb.value = d.id;
            label.appendChild(cb); label.appendChild(document.createTextNode(' ')); label.appendChild(mk('span', '', d.name));
            list.insertBefore(label, list.firstChild);
          }
          $('input', label).checked = true; label.hidden = false;
          search.value = ''; filter(); renderChips(); closePanel();
          var f = mk('div', 'picker__flash', d.existing ? '“' + d.name + '” already existed – selected it.' : '“' + d.name + '” added and selected.');
          pk.insertBefore(f, $('.picker__bar', pk)); setTimeout(function () { f.remove(); }, 3500);
        })
        .catch(function () { msg.className = 'is-err'; msg.textContent = 'Network error. Please try again.'; })
        .then(function () { btn.disabled = false; });
    }
    renderChips();
  });

  // auto-hide toast
  $$('[data-toast]').forEach(function (t) { setTimeout(function () { t.classList.add('is-out'); setTimeout(function () { t.remove(); }, 450); }, 4500); });

  // drag & drop highlight on file inputs
  $$('input[type=file]').forEach(function (i) {
    ['dragenter', 'dragover'].forEach(function (ev) { i.addEventListener(ev, function () { i.classList.add('is-drag'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { i.addEventListener(ev, function () { i.classList.remove('is-drag'); }); });
  });

  // member positions repeater
  $$('[data-roles]').forEach(function (box) {
    var rows = $('[data-rows]', box), tpl = $('[data-row-tpl]', box);
    $('[data-add-role]', box).addEventListener('click', function () {
      rows.appendChild(tpl.content.cloneNode(true));
      var last = rows.lastElementChild; if (last) $('select', last).focus();
    });
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-remove-role]'); if (!b) return;
      var row = b.closest('[data-row]');
      if (rows.children.length > 1) row.remove();
      else $$('select, input', row).forEach(function (x) { x.value = ''; });
    });
  });

  // rich-text toolbar (wraps the selection in simple HTML tags)
  $$('[data-rich]').forEach(function (box) {
    var ta = $('textarea', box);
    $$('[data-tag]', box).forEach(function (b) {
      b.addEventListener('click', function () {
        var tag = b.getAttribute('data-tag'), st = ta.selectionStart, en = ta.selectionEnd, sel = ta.value.slice(st, en), out;
        if (tag === 'a') {
          var href = window.prompt('Link address (https://…)', 'https://'); if (!href) return;
          out = '<a href="' + href.replace(/"/g, '&quot;') + '">' + (sel || href) + '</a>';
        } else if (tag === 'ul') {
          out = '<ul>\n' + (sel || 'Item').split(/\n+/).map(function (l) { return '  <li>' + l + '</li>'; }).join('\n') + '\n</ul>';
        } else out = '<' + tag + '>' + (sel || 'text') + '</' + tag + '>';
        ta.setRangeText(out, st, en, 'end'); ta.focus(); ta.dispatchEvent(new Event('input'));
      });
    });
  });

  // tabs: every <h2 data-tab-title> starts a tab; fields until the next heading belong to it
  $$('[data-tabs]').forEach(function (bar) {
    var grid = bar.parentNode.querySelector('[data-tab-grid]'); if (!grid) return;
    var groups = [], cur = null;
    Array.prototype.slice.call(grid.children).forEach(function (n) {
      if (n.hasAttribute('data-tab-title')) { cur = { title: n.textContent.trim(), nodes: [n] }; groups.push(cur); } else if (cur) cur.nodes.push(n);
    });
    if (groups.length < 2) return;
    var start = Math.max(0, groups.map(function (g) { return g.title; }).indexOf(decodeURIComponent((location.hash || '').slice(1))));
    function show(i) {
      groups.forEach(function (g, k) { g.nodes.forEach(function (n) { n.toggleAttribute('data-tab-hide', k !== i); }); });
      $$('button', bar).forEach(function (b, k) { b.classList.toggle('is-on', k === i); });
      try { history.replaceState(null, '', '#' + encodeURIComponent(groups[i].title)); } catch (e) {}
    }
    groups.forEach(function (g, i) {
      var b = document.createElement('button'); b.type = 'button'; b.textContent = g.title; b.addEventListener('click', function () { show(i); }); bar.appendChild(b);
      g.nodes[0].style.display = 'none';
    });
    show(start);
  });
})();
