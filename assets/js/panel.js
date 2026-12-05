// Navigasi panel mobile dan pencarian tabel pada halaman yang menyediakan input pencarian.
(() => {
  const body = document.body, menu = document.getElementById('pnSidebar'), toggle = document.getElementById('pnBurger'), overlay = document.getElementById('pnOverlay');
  const mobile = window.matchMedia('(max-width: 960px)');
  function setOpen(open, restore = false) {
    if (!menu || !toggle) return;
    open = open && mobile.matches;
    body.classList.toggle('pn-nav-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    menu.inert = mobile.matches && !open;
    if (open) menu.querySelector('.pn-menu a')?.focus();
    else if (restore && mobile.matches) toggle.focus();
  }
  if (menu && toggle) {
    setOpen(false);
    toggle.addEventListener('click', () => setOpen(!body.classList.contains('pn-nav-open'), true));
    overlay?.addEventListener('click', () => setOpen(false, true));
    menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', e => {
      if (!body.classList.contains('pn-nav-open')) return;
      if (e.key === 'Escape') { setOpen(false, true); return; }
      if (e.key === 'Tab') {
        const nodes = [...menu.querySelectorAll('a[href], button:not([disabled])')];
        if (!nodes.length) return;
        const first = nodes[0], last = nodes[nodes.length-1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
    const reset = () => setOpen(false);
    if (mobile.addEventListener) mobile.addEventListener('change', reset); else mobile.addListener(reset);
  }
  document.querySelectorAll('[data-pn-search]').forEach(input => {
    const table = document.getElementById(input.dataset.pnSearch);
    if (!table) return;
    const rows = [...table.querySelectorAll('[data-pn-row]')];
    const empty = table.querySelector('[data-pn-no-match]');
    const count = document.getElementById(input.dataset.pnCount || '');
    const apply = () => {
      const query = input.value.toLocaleLowerCase('id').trim();
      let n = 0;
      rows.forEach(row => { row.hidden = !row.textContent.toLocaleLowerCase('id').includes(query); if (!row.hidden) n++; });
      if (empty) empty.hidden = n !== 0 || rows.length === 0;
      if (count) count.textContent = n + ' data ditampilkan';
    };
    input.addEventListener('input', apply); apply();
  });
})();
