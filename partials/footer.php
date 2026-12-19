<?php
// partials/footer.php - footer, modal konfirmasi, wadah toast, dan script
// $footerPenuh = true -> footer lengkap (halaman katalog)
?>
<footer class="footer-brand mt-auto no-print">
  <div class="container-xxl">
    <?php if (!empty($footerPenuh)): ?>
    <div class="row py-4 g-4 border-bottom border-secondary-subtle border-opacity-25">
      <div class="col-md-4"><strong class="fs-5 font-display">StyleKu</strong><p class="mb-0 mt-2 small">Kemeja, kaos, jaket, dan dress pilihan dengan diskon otomatis sampai 30%.</p></div>
      <div class="col-md-4"><strong>Pembayaran</strong><p class="mb-0 mt-2 small">QRIS &bull; COD &bull; BRI &bull; BCA &bull; BTN</p></div>
      <div class="col-md-4"><strong>Bantuan</strong><p class="mb-0 mt-2 small"><a href="index.php#cara-pesan">Cara pesan</a> &bull; <a href="riwayat.php">Cek pesanan</a></p></div>
    </div>
    <?php endif; ?>
    <div class="d-flex justify-content-between py-3 small">
      <span>&copy; <?= date("Y") ?> StyleKu - Web Katalog Baju | Tugas Praktikum Pemrograman Web</span>
    </div>
  </div>
</footer>

<!-- Modal konfirmasi (pengganti confirm() bawaan browser) -->
<div class="modal fade no-print" id="modalKonfirm" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content text-center p-3">
      <div class="ikon-konfirm"><i class="bi bi-exclamation-triangle"></i></div>
      <h5 class="fw-bold">Yakin?</h5>
      <p class="text-secondary small" id="isiKonfirm"></p>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary flex-fill" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger flex-fill" id="tombolLanjut">Ya, lanjutkan</button>
      </div>
    </div>
  </div>
</div>

<!-- Wadah toast -->
<div class="toast-container position-fixed bottom-0 end-0 p-4 no-print" id="toastWrap" aria-live="polite"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js?v=<?= @filemtime(__DIR__ . "/../assets/js/script.js") ?>"></script>
</body>
</html>
