/**
 * @file
 * Tombol "Salin tautan". Tampil hanya bila browser mendukung clipboard (https atau localhost).
 */
(function (Drupal, once) {
  Drupal.behaviors.khShare = {
    attach(context) {
      if (!navigator.clipboard) return;
      once('kh-share', '[data-kh-copy]', context).forEach((btn) => {
        const status = btn.parentNode.querySelector('.share-status');
        btn.hidden = false;
        btn.addEventListener('click', () => {
          navigator.clipboard.writeText(btn.dataset.khCopy).then(
            () => { status.textContent = 'Tautan disalin.'; },
            () => { status.textContent = 'Gagal menyalin tautan.'; },
          );
        });
      });
    },
  };
})(Drupal, once);
