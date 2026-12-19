<?php
// ============================================================
// struk.php - INVOICE pesanan + status pembayaran + cetak
// ============================================================
require_once "koneksi.php";
require_once "email_invoice.php";

$kode = isset($_GET["kode"]) && is_string($_GET["kode"]) ? trim($_GET["kode"]) : "";
$boleh = ($kode != "" && punyaAkses($kode));

$d = null;
$detail = [];
if ($boleh) {
    list($d, $detail) = ambilDataInvoice($koneksi, $kode);
}
$metodeList = daftarPembayaran();
?>
<?php
$judul = "Invoice " . $kode;
$halaman = "struk";
$cetakCss = true;
include "partials/head.php";
include "partials/navbar.php";
?>

<div class="container-xxl py-5">

<?php tampilFlash(); ?>

<?php if (!$d): ?>
  <div class="kosong mx-auto" style="max-width:520px">
    <i class="bi bi-lock"></i>
    <h1 class="h5 fw-bold mt-3">Invoice tidak bisa dibuka</h1>
    <p class="text-secondary">Buka invoice lewat menu Riwayat pesanan, lalu isi nomor invoice dan email saat memesan.</p>
    <a href="riwayat.php" class="btn btn-primary">Ke riwayat pesanan</a>
  </div>
<?php else: ?>
  <?php
    $status    = $d["status"];
    $badge     = statusPesanan($status);
    $adalahCod = ($d["metode_pembayaran"] == "cod");
    $labelMetode = isset($metodeList[$d["metode_pembayaran"]]) ? $metodeList[$d["metode_pembayaran"]]["label"] : $d["metode_pembayaran"];

    // PERCABANGAN: keterangan diskon
    if ($d["diskon"] > 0) {
        $persenDiskon = round($d["diskon"] / $d["subtotal"] * 100, 1);
        $ketDiskon = "Diskon (" . formatPersen($persenDiskon) . "%)";
    } else {
        $ketDiskon = "Diskon";
    }

    // PERCABANGAN (SWITCH): langkah timeline status
    if ($adalahCod) {
        $namaLangkah = ["Pesanan dibuat", "Diproses", "Bayar saat tiba"];
    } else {
        $namaLangkah = ["Pesanan dibuat", "Pembayaran", "Diproses"];
    }
    $s2 = "";
    $s3 = "";
    switch ($status) {
        case "Menunggu Pembayaran": $s2 = "aktif";   $s3 = "";        break;
        case "Pembayaran Berhasil": $s2 = "selesai"; $s3 = "selesai"; break;
        case "Pembayaran Gagal":    $s2 = "gagal";   $s3 = "";        break;
        case "Pesanan Diproses":    $s2 = "selesai"; $s3 = "aktif";   break;
    }
    $tampilTimeline = ($status != "Dibatalkan");

    // Kelas Bootstrap untuk titik & teks timeline
    $kelasTitik = [
        "selesai" => "bg-success text-white",
        "aktif"   => "bg-warning text-dark",
        "gagal"   => "bg-danger text-white",
        ""        => "bg-secondary-subtle text-secondary",
    ];
    $kelasTeks = [
        "selesai" => "text-success fw-semibold",
        "aktif"   => "text-warning-emphasis fw-semibold",
        "gagal"   => "text-danger fw-semibold",
        ""        => "text-secondary",
    ];
    $langkahTimeline = [
        ["", "selesai", $namaLangkah[0], "bi-check-lg"],
        ["", $s2, $namaLangkah[1], $s2 == "gagal" ? "bi-x-lg" : ($s2 == "selesai" ? "bi-check-lg" : "bi-three-dots")],
        ["", $s3, $namaLangkah[2], $s3 == "selesai" ? "bi-check-lg" : "bi-three-dots"],
    ];
  ?>

  <div class="row g-4 justify-content-center">
  <!-- ================= KIRI: INVOICE ================= -->
  <div class="col-auto">
  <div class="struk" id="areaCetak">
    <div class="d-flex align-items-start justify-content-between gap-2">
      <div>
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-bag-heart-fill text-primary me-1"></i>StyleKu</h1>
        <small class="text-secondary">Invoice pemesanan</small>
      </div>
      <span class="badge rounded-pill fs-6 <?= kelasBadge($badge["warna"]) ?>"><i class="bi <?= $badge["ikon"] ?> me-1"></i><?= e($status) ?></span>
    </div>

    <?php if ($tampilTimeline): ?>
      <div class="timeline-status">
        <?php foreach ($langkahTimeline as $l): ?>
          <div class="<?= $kelasTeks[$l[1]] ?>">
            <div class="titik <?= $kelasTitik[$l[1]] ?>"><i class="bi <?= $l[3] ?>"></i></div>
            <?= $l[2] ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <hr class="garis">

    <table class="table table-sm table-borderless mb-2">
      <tr><td class="ps-0" style="width:38%">No. Invoice</td><td>: <strong><?= e($d["kode_pesanan"]) ?></strong></td></tr>
      <tr><td class="ps-0">Tanggal</td><td>: <?= date("d-m-Y H:i", strtotime($d["tanggal"])) ?></td></tr>
      <tr><td class="ps-0">Nama</td><td>: <?= e($d["nama_pelanggan"]) ?></td></tr>
      <tr><td class="ps-0">No. WhatsApp</td><td>: <?= e($d["no_wa"]) ?></td></tr>
      <tr><td class="ps-0">Email</td><td>: <?= e($d["email"]) ?></td></tr>
      <tr><td class="ps-0">Alamat</td><td>: <?= e($d["alamat"]) ?></td></tr>
      <?php if ($d["catatan"] != ""): ?>
        <tr><td class="ps-0">Catatan</td><td>: <?= e($d["catatan"]) ?></td></tr>
      <?php endif; ?>
      <?php if ($d["tgl_bayar"] != null): ?>
        <tr><td class="ps-0">Dibayar</td><td>: <?= date("d-m-Y H:i", strtotime($d["tgl_bayar"])) ?></td></tr>
      <?php endif; ?>
    </table>
    <hr class="garis">

    <!-- Daftar baju yang dibeli (PERULANGAN FOREACH) -->
    <table class="table table-sm table-borderless mb-2">
      <thead><tr class="small text-secondary"><th class="ps-0">Baju</th><th class="text-center">Qty</th><th class="pe-0 text-end">Subtotal</th></tr></thead>
      <tbody>
      <?php foreach ($detail as $row): ?>
        <tr>
          <td class="ps-0"><?= e($row["nama_produk"]) ?><br><small class="text-secondary">Ukuran <?= e($row["ukuran"]) ?> &bull; <?= rupiah($row["harga"]) ?></small></td>
          <td class="text-center"><?= (int)$row["jumlah"] ?></td>
          <td class="pe-0 text-end"><?= rupiah($row["subtotal"]) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <hr class="garis">

    <table class="table table-sm table-borderless mb-0">
      <tr><td class="ps-0">Subtotal</td><td class="pe-0 text-end"><?= rupiah($d["subtotal"]) ?></td></tr>
      <tr><td class="ps-0"><?= $ketDiskon ?></td><td class="pe-0 text-end text-success">- <?= rupiah($d["diskon"]) ?></td></tr>
      <tr class="fs-5"><td class="ps-0"><strong>Total bayar</strong></td><td class="pe-0 text-end"><strong><?= rupiah($d["total_bayar"]) ?></strong></td></tr>
    </table>
    <hr class="garis">

    <p class="mb-1"><strong>Pembayaran:</strong> <?= e($labelMetode) ?></p>
    <p class="mb-2 small"><?= e(infoPembayaran($d["metode_pembayaran"])) ?></p>

    <?php if ($d["metode_pembayaran"] == "qris" && $status == "Menunggu Pembayaran"): ?>
      <?php $fileQr = pathQris(); ?>
      <div class="my-3 text-center">
        <?php if ($fileQr !== null): ?>
          <img class="mx-auto d-block" src="assets/img/<?= e(basename($fileQr)) ?>?v=<?= filemtime($fileQr) ?>" alt="QRIS" style="max-width:220px;width:100%;border:1px solid #ddd">
          <div class="mt-1 small text-secondary">Scan QRIS di atas, lalu bayar sesuai total.</div>
        <?php else: ?>
          <img class="mx-auto d-block" src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=<?= urlencode("QRIS-" . $d["kode_pesanan"] . "-" . $d["total_bayar"]) ?>" alt="QRIS" width="180" height="180">
          <div class="mt-1 small text-secondary">QR contoh untuk tugas praktikum</div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <hr class="garis">

    <p class="text-center small mb-0">Terima kasih telah berbelanja di StyleKu!<br>Simpan invoice ini sebagai bukti pesanan.</p>
  </div>
  </div>

  <!-- ================= KANAN: AKSI (tidak ikut dicetak) ================= -->
  <div class="col no-print" style="max-width:420px">
    <div class="kotak-tips mb-3 p-3">
      <div class="small">Nomor invoice kamu</div>
      <div class="font-display fs-3 fw-bold user-select-all"><?= e($d["kode_pesanan"]) ?></div>
      <div class="small">Simpan nomor ini. Dibutuhkan bersama email untuk membuka pesanan lagi.</div>
    </div>

    <?php if ($adalahCod && $status == "Pesanan Diproses"): ?>
      <div class="kartu mb-3">
        <h2 class="h6 fw-bold"><i class="bi bi-truck me-1"></i>Simulasi COD</h2>
        <p class="small text-secondary">Pesanan sedang diproses dan dibayar tunai ke kurir saat tiba. Untuk tugas praktikum, kedatangan pesanan disimulasikan dengan tombol.</p>
        <form method="POST" action="pesanan_aksi.php">
          <input type="hidden" name="kode" value="<?= e($d["kode_pesanan"]) ?>">
          <input type="hidden" name="aksi" value="cod_diterima">
          <button class="btn btn-success w-100"><i class="bi bi-box2-heart me-1"></i>Pesanan tiba &amp; dibayar tunai</button>
        </form>
      </div>
    <?php endif; ?>

    <?php if ($status == "Menunggu Pembayaran"): ?>
      <div class="kartu mb-3">
        <h2 class="h6 fw-bold"><i class="bi bi-credit-card me-1"></i>Simulasi pembayaran</h2>
        <p class="small text-secondary">Karena ini tugas praktikum, pembayaran disimulasikan dengan tombol. Di toko sungguhan, status diperbarui otomatis oleh payment gateway.</p>
        <div class="d-flex gap-2">
          <form method="POST" action="pesanan_aksi.php" class="flex-fill">
            <input type="hidden" name="kode" value="<?= e($d["kode_pesanan"]) ?>">
            <input type="hidden" name="aksi" value="bayar_berhasil">
            <button class="btn btn-success w-100"><i class="bi bi-check-circle me-1"></i>Bayar berhasil</button>
          </form>
          <form method="POST" action="pesanan_aksi.php" class="flex-fill">
            <input type="hidden" name="kode" value="<?= e($d["kode_pesanan"]) ?>">
            <input type="hidden" name="aksi" value="bayar_gagal">
            <button class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i>Bayar gagal</button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap gap-2">
      <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak invoice</button>
      <form method="POST" action="pesanan_aksi.php">
        <input type="hidden" name="kode" value="<?= e($d["kode_pesanan"]) ?>">
        <input type="hidden" name="aksi" value="kirim_email">
        <button class="btn btn-outline-primary"><i class="bi bi-envelope me-1"></i>Kirim ke email</button>
      </form>
      <?php if ($status == "Menunggu Pembayaran" || $status == "Pesanan Diproses"): ?>
        <form method="POST" action="pesanan_aksi.php" data-konfirm="Pesanan dibatalkan dan stok baju dikembalikan.">
          <input type="hidden" name="kode" value="<?= e($d["kode_pesanan"]) ?>">
          <input type="hidden" name="aksi" value="batal">
          <button class="btn btn-outline-danger"><i class="bi bi-slash-circle me-1"></i>Batalkan pesanan</button>
        </form>
      <?php endif; ?>
      <a href="riwayat.php" class="btn btn-link text-decoration-none"><i class="bi bi-clock-history me-1"></i>Riwayat</a>
    </div>
  </div>
  </div>

<?php endif; ?>
</div>

<?php include "partials/footer.php"; ?>
