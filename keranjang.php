<?php
// ============================================================
// keranjang.php - Halaman keranjang + form checkout
// ============================================================
require_once "koneksi.php";

$items = ambilItemKeranjang($koneksi);

// ---------- PROSES: hitung total & diskon ----------
$subtotal = 0;
$totalPcs = 0;
foreach ($items as $it) {
    $subtotal += $it["subtotal"];
    $totalPcs += $it["jumlah"];
}
$persen = hitungPersenDiskon($totalPcs, $subtotal);
$diskon = (int)round($subtotal * $persen / 100);
$total  = $subtotal - $diskon;

$metodeList = daftarPembayaran();
?>
<?php
$judul = "Keranjang | StyleKu";
$halaman = "keranjang";
include "partials/head.php";
include "partials/navbar.php";

// Progres menuju diskon maksimal (30% tercapai di 11 pcs)
$pcsMaks = 11;
$progres = min(100, (int)round($totalPcs / $pcsMaks * 100));
?>

<div class="container-xxl py-5">

  <ol class="tahap" aria-label="Langkah pemesanan">
    <li class="selesai"><span class="no"><i class="bi bi-check"></i></span>Pilih baju</li>
    <li class="aktif"><span class="no">2</span>Data dan pembayaran</li>
    <li><span class="no">3</span>Invoice</li>
  </ol>

  <h1 class="fw-bold mb-4">Keranjang belanja</h1>

  <?php tampilFlash(); ?>

  <?php if (count($items) == 0): ?>
    <div class="kosong">
      <i class="bi bi-bag"></i>
      <h2 class="h5 fw-bold mt-3">Keranjangmu masih kosong</h2>
      <p class="text-secondary">Pilih baju dulu, nanti muncul di sini.</p>
      <a href="index.php#katalog" class="btn btn-primary">Lihat katalog</a>
    </div>

  <?php else: ?>
  <!-- Form checkout kosong; semua kolom di bawah terhubung lewat atribut form="formCheckout" -->
  <form method="POST" action="proses_checkout.php" id="formCheckout" novalidate></form>

  <div class="row g-4 align-items-start">

    <!-- ============ KIRI: ITEM + DATA + PEMBAYARAN ============ -->
    <div class="col-md-7 col-xl-8 d-flex flex-column gap-4">

      <div class="kartu">
        <h2 class="h6 fw-bold mb-3">Item belanja (<?= $totalPcs ?> pcs)</h2>
        <?php foreach ($items as $it): ?>
          <?php $p = $it["produk"]; ?>
          <div class="item-keranjang">
            <img src="<?= e($p["foto"]) ?>" alt="<?= e($p["nama"]) ?>" onerror="this.onerror=null;this.src='https://placehold.co/200x250/faf4f6/c2255c?text=Baju';">
            <div class="flex-grow-1 min-w-0">
              <div class="d-flex justify-content-between gap-3">
                <div>
                  <h3 class="h6 fw-bold mb-1"><?= e($p["nama"]) ?></h3>
                  <div class="small text-secondary">Ukuran <?= e($it["ukuran"]) ?> &bull; <?= rupiah($p["harga"]) ?></div>
                </div>
                <div class="fw-bold text-nowrap"><?= rupiah($it["subtotal"]) ?></div>
              </div>
              <div class="d-flex align-items-center gap-3 mt-3">
                <form method="POST" action="keranjang_aksi.php">
                  <input type="hidden" name="aksi" value="ubah">
                  <input type="hidden" name="key" value="<?= e($it["key"]) ?>">
                  <div class="stepper">
                    <button type="button" data-qty="-1" aria-label="Kurangi">&minus;</button>
                    <input type="number" name="jumlah" value="<?= $it["jumlah"] ?>" min="0" max="<?= (int)$p["stok"] ?>" aria-label="Jumlah">
                    <button type="button" data-qty="1" aria-label="Tambah">+</button>
                  </div>
                </form>
                <form method="POST" action="keranjang_aksi.php">
                  <input type="hidden" name="aksi" value="hapus">
                  <input type="hidden" name="key" value="<?= e($it["key"]) ?>">
                  <button class="btn btn-sm text-danger" type="submit"><i class="bi bi-trash3 me-1"></i>Hapus</button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
        <form method="POST" action="keranjang_aksi.php" class="mt-2" data-konfirm="Semua baju di keranjang akan dihapus.">
          <input type="hidden" name="aksi" value="kosongkan">
          <button class="btn btn-sm text-danger px-0" type="submit"><i class="bi bi-x-circle me-1"></i>Kosongkan keranjang</button>
        </form>
      </div>

      <div class="kartu">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-lines-fill text-primary me-2"></i>Data pemesan</h2>
        <div class="row g-3">
          <div class="col-6">
            <label class="form-label fw-semibold small" for="nama">Nama lengkap</label>
            <input type="text" id="nama" name="nama" form="formCheckout" class="form-control" required placeholder="Contoh: Siti Aminah" autocomplete="name">
            <div class="invalid-feedback">Isi nama lengkap.</div>
          </div>
          <div class="col-6">
            <label class="form-label fw-semibold small" for="no_wa">Nomor WhatsApp</label>
            <input type="tel" id="no_wa" name="no_wa" form="formCheckout" class="form-control" required pattern="[0-9]{10,15}" placeholder="08xxxxxxxxxx" autocomplete="tel">
            <div class="invalid-feedback">Isi 10-15 digit angka, tanpa spasi.</div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold small" for="email">Email (untuk invoice dan cek riwayat)</label>
            <input type="email" id="email" name="email" form="formCheckout" class="form-control" required placeholder="nama@email.com" autocomplete="email">
            <div class="invalid-feedback">Isi email yang valid.</div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold small" for="alamat">Alamat pengiriman</label>
            <textarea id="alamat" name="alamat" form="formCheckout" class="form-control" rows="2" required placeholder="Alamat lengkap" autocomplete="street-address"></textarea>
            <div class="invalid-feedback">Isi alamat pengiriman.</div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold small" for="catatan">Catatan (opsional)</label>
            <input type="text" id="catatan" name="catatan" form="formCheckout" class="form-control" maxlength="200">
          </div>
        </div>
      </div>

      <div class="kartu">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-wallet2 text-primary me-2"></i>Metode pembayaran</h2>
        <div class="row g-2">
          <?php foreach ($metodeList as $kode => $m): ?>
            <div class="col-6 col-xl-4">
              <label class="opsi-bayar">
                <input type="radio" name="metode" form="formCheckout" value="<?= $kode ?>" data-ket="<?= e($m["ket"]) ?>" required>
                <i class="bi <?= $m["ikon"] ?>"></i>
                <span><?= e($m["label"]) ?></span>
              </label>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="small text-secondary mt-3" id="infoBayar" role="status">Pilih salah satu metode pembayaran.</div>
      </div>
    </div>

    <!-- ============ KANAN: RINGKASAN (sticky) ============ -->
    <div class="col-md-5 col-xl-4">
      <div class="kartu ringkasan">
        <h2 class="h6 fw-bold mb-3">Ringkasan belanja</h2>
        <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Subtotal (<?= $totalPcs ?> pcs)</span><span class="fw-semibold"><?= rupiah($subtotal) ?></span></div>
        <div class="d-flex justify-content-between mb-2 text-success">
          <span>Diskon <?= $persen > 0 ? "(" . formatPersen($persen) . "%)" : "" ?></span>
          <span class="fw-semibold">- <?= rupiah($diskon) ?></span>
        </div>
        <hr>
        <div class="d-flex justify-content-between align-items-baseline">
          <span class="fw-semibold">Total bayar</span>
          <strong class="font-display fs-3 text-primary"><?= rupiah($total) ?></strong>
        </div>

        <?php
          if ($totalPcs < 3) {
              $tips = "Tambah " . (3 - $totalPcs) . " pcs lagi untuk diskon 10%.";
          } elseif ($persen < 30) {
              $berikutnya = min(30, $persen + 2.5);
              $tips = "Tambah 1 pcs lagi untuk diskon " . formatPersen($berikutnya) . "%.";
          } else {
              $tips = "Diskon maksimal 30% sudah aktif.";
          }
        ?>
        <div class="kotak-tips my-4">
          <div class="fw-semibold"><i class="bi bi-tag me-1"></i><?= $tips ?></div>
          <div class="progress mt-2" style="height:8px" role="progressbar" aria-label="Progres menuju diskon maksimal" aria-valuenow="<?= $progres ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar" style="width:<?= $progres ?>%;background:var(--brand)"></div>
          </div>
        </div>

        <button type="submit" form="formCheckout" name="submit_checkout" class="btn btn-primary btn-lg w-100"><i class="bi bi-bag-check me-1"></i>Buat pesanan</button>
        <a href="index.php#katalog" class="btn btn-link w-100 mt-2 text-decoration-none">&larr; Lanjut belanja</a>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php include "partials/footer.php"; ?>
