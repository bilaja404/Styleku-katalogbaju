<?php
// partials/navbar.php - navbar + mini-cart. $halaman: katalog | keranjang | riwayat | struk
require_once __DIR__ . "/../koneksi.php";
global $koneksi;   // koneksi database dari koneksi.php
$halaman = $halaman ?? "";
$jml = jumlahKeranjang();
$miniItems = ambilItemKeranjang($koneksi);
$miniTotal = 0;
foreach ($miniItems as $mi) { $miniTotal += $mi["subtotal"]; }
?>
<header class="nav-top sticky-top no-print">
  <nav class="navbar navbar-expand py-2">
    <div class="container-xxl gap-3 gap-lg-4 flex-wrap">
      <a href="index.php" class="navbar-brand d-flex align-items-center gap-2 me-2">
        <span class="logo-mark"><i class="bi bi-bag-heart-fill"></i></span>StyleKu
      </a>
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link <?= $halaman == "katalog" ? "active" : "" ?>" href="index.php#katalog">Katalog</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php#cara-pesan">Cara pesan</a></li>
        <li class="nav-item"><a class="nav-link <?= ($halaman == "riwayat" || $halaman == "struk") ? "active" : "" ?>" href="riwayat.php">Riwayat pesanan</a></li>
      </ul>

      <form class="nav-cari d-none d-lg-block" action="index.php#katalog" method="GET" role="search">
        <i class="bi bi-search"></i>
        <input type="search" name="cari" class="form-control" placeholder="Cari baju..." aria-label="Cari baju">
      </form>

      <!-- Mini-cart -->
      <div class="dropdown" id="miniCartWrap">
        <button class="btn btn-primary position-relative d-flex align-items-center gap-2" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Buka keranjang">
          <i class="bi bi-bag"></i>Keranjang
          <span class="badge-keranjang <?= $jml > 0 ? "" : "d-none" ?>" data-cart-count><?= $jml ?></span>
        </button>
        <div class="dropdown-menu dropdown-menu-end mini-cart p-0" id="miniCartMenu">
          <?php if (count($miniItems) == 0): ?>
            <div class="text-center text-secondary py-4 px-3"><i class="bi bi-bag fs-2 d-block mb-1"></i>Keranjangmu masih kosong</div>
          <?php else: ?>
            <div class="mini-list">
              <?php foreach (array_slice($miniItems, 0, 4) as $mi): ?>
                <div class="d-flex gap-3 p-3 border-bottom">
                  <img src="<?= e($mi["produk"]["foto"]) ?>" alt="" onerror="this.onerror=null;this.src='https://placehold.co/120x150/faf4f6/c2255c?text=Baju';">
                  <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold text-truncate"><?= e($mi["produk"]["nama"]) ?></div>
                    <small class="text-secondary">Ukuran <?= e($mi["ukuran"]) ?> &times; <?= (int)$mi["jumlah"] ?></small>
                  </div>
                  <div class="fw-semibold small"><?= rupiah($mi["subtotal"]) ?></div>
                </div>
              <?php endforeach; ?>
              <?php if (count($miniItems) > 4): ?><div class="px-3 py-2 small text-secondary">+ <?= count($miniItems) - 4 ?> item lainnya</div><?php endif; ?>
            </div>
            <div class="p-3">
              <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Subtotal</span><strong><?= rupiah($miniTotal) ?></strong></div>
              <a href="keranjang.php" class="btn btn-primary w-100">Lihat keranjang &amp; checkout</a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>
</header>
