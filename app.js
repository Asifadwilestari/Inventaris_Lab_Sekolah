/* Inventaris Lab Sekolah — interaksi sisi klien */
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---- Tema gelap / terang ---- */
  var root = document.documentElement, themeBtn = $('#themeToggle');
  function setIcon() {
    if (!themeBtn) return;
    themeBtn.innerHTML = root.getAttribute('data-bs-theme') === 'dark'
      ? '<i class="bi bi-sun-fill" style="color:#fbbf24"></i>' : '<i class="bi bi-moon-stars-fill"></i>';
  }
  setIcon();
  if (themeBtn) themeBtn.addEventListener('click', function () {
    var t = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-bs-theme', t);
    try { localStorage.setItem('tema', t); } catch (e) {}
    setIcon();
    document.dispatchEvent(new Event('themechange'));
  });

  /* ---- Sidebar mobile ---- */
  var tg = $('#sidebarToggle'), ov = $('#sidebarOverlay');
  if (tg) tg.addEventListener('click', function () { document.body.classList.toggle('sb-open'); });
  if (ov) ov.addEventListener('click', function () { document.body.classList.remove('sb-open'); });

  /* ---- Toast notifikasi ---- */
  var icons = { success: 'check-circle-fill', danger: 'x-octagon-fill', warning: 'exclamation-triangle-fill', info: 'info-circle-fill' };
  window.showToast = function (msg, type) {
    type = icons[type] ? type : 'info';
    var box = $('#toastBox'); if (!box) return;
    var el = document.createElement('div');
    el.className = 'toast show toast-' + type; el.setAttribute('role', 'alert');
    el.innerHTML = '<div class="toast-body"><i class="bi bi-' + icons[type] + '"></i><span class="flex-grow-1"></span>' +
      '<button type="button" class="btn-close btn-close-white" aria-label="Tutup"></button></div><div class="bar"></div>';
    el.querySelector('span').textContent = msg;
    function close() { el.style.transition = 'all .3s'; el.style.opacity = 0; el.style.transform = 'translateX(60px)'; setTimeout(function () { el.remove(); }, 300); }
    el.querySelector('.btn-close').addEventListener('click', close);
    box.appendChild(el); setTimeout(close, 5000);
  };
  (window.FLASH || []).forEach(function (f, i) { setTimeout(function () { showToast(f.m, f.t); }, 250 + i * 180); });

  /* ---- Angka berjalan & progress ---- */
  $$('[data-count]').forEach(function (el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0, dur = 900, t0 = null;
    function step(ts) {
      if (!t0) t0 = ts; var p = Math.min((ts - t0) / dur, 1), e = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(target * e).toLocaleString('id-ID');
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  });
  setTimeout(function () { $$('[data-w]').forEach(function (b) { b.style.width = b.getAttribute('data-w') + '%'; }); }, 150);

  /* ---- Pindahkan semua modal ke <body> agar tidak terjebak di bawah lapisan gelap ---- */
  $$('.modal').forEach(function (m) { if (m.parentNode !== document.body) document.body.appendChild(m); });

  /* ---- Modal hapus ---- */
  var mh = $('#modalHapus');
  if (mh) mh.addEventListener('show.bs.modal', function (e) {
    var b = e.relatedTarget; if (!b) return;
    $('#hapusId').value = b.getAttribute('data-id');
    $('#hapusNama').textContent = b.getAttribute('data-nama') || 'Data terpilih';
  });

  /* ---- Modal form tambah/edit generik ---- */
  $$('[data-form-modal]').forEach(function (modal) {
    modal.addEventListener('show.bs.modal', function (e) {
      var form = $('form', modal), trg = e.relatedTarget, row = null;
      form.reset();
      if (trg && trg.getAttribute('data-row')) { try { row = JSON.parse(trg.getAttribute('data-row')); } catch (x) {} }
      if (row) Object.keys(row).forEach(function (k) { var f = form.elements[k]; if (f && f.type !== 'file') f.value = row[k] == null ? '' : row[k]; });
      var title = $('.modal-title span', modal);
      if (title) title.textContent = row ? modal.getAttribute('data-title-edit') : modal.getAttribute('data-title-add');
      var ev = new CustomEvent('formfill', { detail: row }); modal.dispatchEvent(ev);
    });
    modal.addEventListener('shown.bs.modal', function () { var f = $('input:not([type=hidden]),select,textarea', modal); if (f) f.focus(); });
  });
  // Buka otomatis modal bila halaman dimuat dengan ?edit=ID (dari PHP: data-autoopen)
  var auto = $('[data-autoopen]');
  if (auto) bootstrap.Modal.getOrCreateInstance(auto).show();

  /* ---- Tabel interaktif: cari, saring, urut, halaman ---- */
  $$('table[data-table]').forEach(function (table) {
    var id = table.id, tbody = table.tBodies[0];
    var rows = $$('tr', tbody).filter(function (r) { return !r.classList.contains('empty-row'); });
    var tool = $('[data-for="' + id + '"]'), info = $('#' + id + '-info'), pager = $('#' + id + '-pager');
    var st = { q: '', f: {}, col: -1, dir: 1, page: 1, size: 10 };
    var sizeSel = tool && $('[data-pagesize]', tool); if (sizeSel) st.size = parseInt(sizeSel.value, 10);
    var empty = document.createElement('tr'); empty.className = 'empty-row'; empty.style.display = 'none';
    empty.innerHTML = '<td colspan="' + table.tHead.rows[0].cells.length + '"><i class="bi bi-inbox"></i>Tidak ada data yang cocok.</td>';
    tbody.appendChild(empty);
    function val(r, c) { var td = r.cells[c]; if (!td) return ''; return td.hasAttribute('data-v') ? td.getAttribute('data-v') : td.textContent.trim(); }
    function render() {
      var list = rows.filter(function (r) {
        if (st.q && r.textContent.toLowerCase().indexOf(st.q) < 0) return false;
        for (var c in st.f) { if (st.f[c] && val(r, +c) !== st.f[c]) return false; }
        return true;
      });
      if (st.col >= 0) list.sort(function (a, b) {
        var x = val(a, st.col), y = val(b, st.col), nx = parseFloat(x), ny = parseFloat(y);
        if (!isNaN(nx) && !isNaN(ny) && /^-?[\d.]+$/.test(x) && /^-?[\d.]+$/.test(y)) return (nx - ny) * st.dir;
        return x.localeCompare(y, 'id') * st.dir;
      });
      var pages = Math.max(1, Math.ceil(list.length / st.size)); if (st.page > pages) st.page = pages;
      var s = (st.page - 1) * st.size, e = s + st.size;
      rows.forEach(function (r) { r.style.display = 'none'; });
      list.forEach(function (r, i) { tbody.insertBefore(r, empty); r.style.display = (i >= s && i < e) ? '' : 'none'; });
      empty.style.display = list.length ? 'none' : '';
      if (info) info.textContent = list.length ? ('Menampilkan ' + (s + 1) + '–' + Math.min(e, list.length) + ' dari ' + list.length + ' data') : '0 data';
      if (pager) {
        var h = '<button data-p="' + (st.page - 1) + '"' + (st.page <= 1 ? ' disabled' : '') + '><i class="bi bi-chevron-left"></i></button>';
        for (var p = 1; p <= pages; p++) {
          if (p === 1 || p === pages || Math.abs(p - st.page) <= 1) h += '<button data-p="' + p + '"' + (p === st.page ? ' class="on"' : '') + '>' + p + '</button>';
          else if (Math.abs(p - st.page) === 2) h += '<button disabled>…</button>';
        }
        h += '<button data-p="' + (st.page + 1) + '"' + (st.page >= pages ? ' disabled' : '') + '><i class="bi bi-chevron-right"></i></button>';
        pager.innerHTML = h;
      }
    }
    if (pager) pager.addEventListener('click', function (e) { var b = e.target.closest('button[data-p]'); if (b && !b.disabled) { st.page = +b.getAttribute('data-p'); render(); } });
    $$('th.sortable', table).forEach(function (th) {
      th.addEventListener('click', function () {
        var c = th.cellIndex; st.dir = (st.col === c) ? -st.dir : 1; st.col = c;
        $$('th.sortable', table).forEach(function (x) { x.classList.remove('asc', 'desc'); });
        th.classList.add(st.dir === 1 ? 'asc' : 'desc'); render();
      });
    });
    if (tool) {
      var q = $('[data-search]', tool);
      if (q) q.addEventListener('input', function () { st.q = q.value.toLowerCase().trim(); st.page = 1; render(); });
      $$('select[data-col]', tool).forEach(function (sel) {
        sel.addEventListener('change', function () { st.f[sel.getAttribute('data-col')] = sel.value; st.page = 1; render(); });
      });
      if (sizeSel) sizeSel.addEventListener('change', function () { st.size = parseInt(sizeSel.value, 10); st.page = 1; render(); });
      var rs = $('[data-reset]', tool);
      if (rs) rs.addEventListener('click', function () {
        if (q) q.value = ''; st.q = ''; st.f = {}; $$('select[data-col]', tool).forEach(function (s) { s.value = ''; }); st.page = 1; render();
      });
    }
    render();
  });

  /* ---- Pintasan: tekan "/" untuk fokus ke pencarian ---- */
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName || '')) {
      var s = $('[data-search]'); if (s) { e.preventDefault(); s.focus(); }
    }
  });
})();
