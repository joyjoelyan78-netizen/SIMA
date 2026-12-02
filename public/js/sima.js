/* ---------- Chart.js: default global (dijalankan sebelum grafik dibuat) ---------- */
if (window.Chart) {
  window.SIMA_COLORS = {
    navy: '#0b2a5b', blue: '#1d5fd1', sky: '#5b9bff', green: '#16a34a', orange: '#f59e0b',
    red: '#dc2626', purple: '#7c3aed', cyan: '#0891b2'
  };
  Chart.defaults.font.family = getComputedStyle(document.body || document.documentElement).fontFamily || 'system-ui, sans-serif';
  Chart.defaults.font.size = 12;
  Chart.defaults.color = '#5d6f8f';
  Chart.defaults.borderColor = '#e8edf6';
  Chart.defaults.responsive = true;
  Chart.defaults.maintainAspectRatio = false;   // tinggi diatur oleh .chart-box
  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  Chart.defaults.plugins.legend.labels.boxWidth = 8;
  Chart.defaults.plugins.legend.labels.boxHeight = 8;
  Chart.defaults.plugins.tooltip.backgroundColor = '#0b2a5b';
  Chart.defaults.plugins.tooltip.padding = 10;
  Chart.defaults.plugins.tooltip.cornerRadius = 8;
  Chart.defaults.elements.bar.borderRadius = 6;
  Chart.defaults.elements.line.borderWidth = 2.5;
  Chart.defaults.elements.point.radius = 3;
  Chart.defaults.elements.point.hoverRadius = 5;
}

document.addEventListener('DOMContentLoaded', function () {
  var sb = document.getElementById('simaSidebar'), bd = document.getElementById('simaBackdrop');
  var tg = document.getElementById('sidebarToggle'), cl = document.getElementById('sidebarClose');

  /* ---------- Sidebar drawer (mobile/tablet) ---------- */
  function setDrawer(open) {
    if (!sb) return;
    sb.classList.toggle('show', open);
    if (bd) bd.classList.toggle('show', open);
    document.body.classList.toggle('drawer-open', open);
    if (tg) tg.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (tg) tg.addEventListener('click', function () { setDrawer(!sb.classList.contains('show')); });
  if (cl) cl.addEventListener('click', function () { setDrawer(false); if (tg) tg.focus(); });
  if (bd) bd.addEventListener('click', function () { setDrawer(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && sb && sb.classList.contains('show')) { setDrawer(false); if (tg) tg.focus(); } });
  window.addEventListener('resize', function () { if (window.innerWidth >= 992) setDrawer(false); });
  if (sb) {
    var active = sb.querySelector('a.nav-link.active');
    if (active && active.scrollIntoView) active.scrollIntoView({block: 'center'});
  }

  /* ---------- Konfirmasi sebelum menghapus ---------- */
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!confirm(f.getAttribute('data-confirm') || 'Yakin menghapus data ini?')) e.preventDefault();
    });
  });
  /* ---------- Auto-submit filter ---------- */
  document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });
  /* ---------- Auto-hide alert sukses ---------- */
  setTimeout(function () { document.querySelectorAll('.alert-success.auto-hide').forEach(function (a) { a.remove(); }); }, 5000);

  /* ---------- Tabel: pastikan selalu punya container scroll sendiri ---------- */
  document.querySelectorAll('.sima-content table.table').forEach(function (t) {
    if (t.closest('.table-responsive')) return;
    var w = document.createElement('div');
    w.className = 'table-responsive';
    t.parentNode.insertBefore(w, t);
    w.appendChild(t);
  });
  /* Tabel yang bisa di-scroll horizontal dapat difokus keyboard */
  document.querySelectorAll('.table-responsive').forEach(function (w) {
    if (w.scrollWidth > w.clientWidth + 1 && !w.hasAttribute('tabindex')) w.setAttribute('tabindex', '0');
  });

  /* ---------- Tombol aksi: ukuran seragam untuk tombol yang hanya berisi ikon ---------- */
  document.querySelectorAll('.btn-sm').forEach(function (b) {
    if (b.querySelector('i.bi') && b.textContent.trim() === '') b.classList.add('btn-icon');
  });
  /* Sel aksi di tabel: rata kanan & tidak terpecah */
  document.querySelectorAll('td.text-end.text-nowrap').forEach(function (td) { td.classList.add('table-actions'); });

  /* ---------- Tampilkan/sembunyikan kata sandi ---------- */
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    var input = document.getElementById(btn.getAttribute('data-toggle-password'));
    if (!input) return;
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      var i = btn.querySelector('i'); if (i) i.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
  });
});
