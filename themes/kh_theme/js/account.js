/**
 * @file
 * Menu akun di header: buka dan tutup lewat tombol, Esc, klik di luar.
 *
 * Tanpa JavaScript panel tetap terjangkau: tombolnya adalah tautan ke halaman
 * profil lewat atribut data-fallback, jadi tidak ada jalan buntu.
 */
(function (Drupal, once) {
  Drupal.behaviors.khAccount = {
    attach(context) {
      once('kh-account', '[data-kh-account]', context).forEach((root) => {
        const btn = root.querySelector('.account-toggle');
        const menu = root.querySelector('.account-menu');
        if (!btn || !menu) return;

        const setOpen = (open) => {
          btn.setAttribute('aria-expanded', open ? 'true' : 'false');
          menu.hidden = !open;
          root.classList.toggle('is-open', open);
        };

        btn.addEventListener('click', () => {
          const open = btn.getAttribute('aria-expanded') !== 'true';
          setOpen(open);
          if (open) {
            const first = menu.querySelector('a');
            if (first) first.focus();
          }
        });

        // Esc menutup dan mengembalikan fokus ke tombol.
        root.addEventListener('keydown', (e) => {
          if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') {
            e.preventDefault();
            setOpen(false);
            btn.focus();
          }
        });

        // Fokus keluar dari menu (Tab dari item terakhir) menutupnya juga.
        root.addEventListener('focusout', () => {
          window.setTimeout(() => {
            if (!root.contains(document.activeElement)) setOpen(false);
          }, 0);
        });

        document.addEventListener('click', (e) => {
          if (!root.contains(e.target)) setOpen(false);
        });
      });
    },
  };
})(Drupal, once);
