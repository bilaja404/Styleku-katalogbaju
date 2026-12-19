<?php
// ============================================================
// riwayat.php - Cek pesanan dengan No. Invoice + email
// ============================================================
require_once "koneksi.php";

$kode = "";
$email = "";
$pesanError = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kode  = is_string($_POST["kode"] ?? null) ? strtoupper(trim($_POST["kode"])) : "";
    $email = is_string($_POST["email"] ?? null) ? trim($_POST["email"]) : "";

    $stmt = mysqli_prepare($koneksi,
        "SELECT kode_pesanan FROM pesanan WHERE kode_pesanan = ? AND LOWER(email) = LOWER(?)");
    mysqli_stmt_bind_param($stmt, "ss", $kode, $email);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($row) {
        beriAkses($row["kode_pesanan"]);
        header("Location: struk.php?kode=" . urlencode($row["kode_pesanan"]));
        exit;
    }
    $pesanError = "Data tidak cocok. Periksa nomor invoice dan email Anda.";
}
?>
<?php
$judul = "Riwayat Pesanan | StyleKu";
$halaman = "riwayat";
include "partials/head.php";
include "partials/navbar.php";
?>

<div class="container-xxl py-5" style="max-width:560px">

  <?php tampilFlash(); ?>

  <div class="kartu p-4 p-xl-5">
    <div class="ikon-besar"><i class="bi bi-receipt"></i></div>
    <h1 class="h3 fw-bold">Cek pesanan</h1>
    <p class="text-secondary mb-4">Masukkan nomor invoice dan email yang kamu pakai saat checkout.</p>

    <?php if ($pesanError != ""): ?>
      <div class="alert alert-danger py-2 small" role="alert"><i class="bi bi-exclamation-circle-fill me-2"></i><?= e($pesanError) ?></div>
    <?php endif; ?>

    <form method="POST" action="riwayat.php">
      <div class="mb-3">
        <label class="form-label fw-semibold small" for="kode">Nomor invoice</label>
        <input type="text" id="kode" name="kode" class="form-control" placeholder="INV-20260101-AB12C" required value="<?= e($kode) ?>" autocapitalize="characters">
      </div>
      <div class="mb-4">
        <label class="form-label fw-semibold small" for="email">Email</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="nama@email.com" required value="<?= e($email) ?>">
      </div>
      <button type="submit" class="btn btn-primary btn-lg w-100">Buka pesanan</button>
    </form>
  </div>
</div>

<?php include "partials/footer.php"; ?>
