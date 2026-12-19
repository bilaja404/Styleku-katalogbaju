<?php
// ============================================================
// proses_checkout.php - PROSES checkout (METHOD POST)
// INPUT (form) -> PROSES (validasi, diskon, simpan) -> OUTPUT (struk.php)
// ============================================================
require_once "koneksi.php";
require_once "email_invoice.php";

if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["submit_checkout"])) {
    header("Location: keranjang.php");
    exit;
}

function gagal($pesan)
{
    setFlash("danger", $pesan);
    header("Location: keranjang.php");
    exit;
}

// ---------- INPUT ----------
$nama    = trim($_POST["nama"] ?? "");
$no_wa   = preg_replace("/[^0-9]/", "", $_POST["no_wa"] ?? "");
$email   = trim($_POST["email"] ?? "");
$alamat  = trim($_POST["alamat"] ?? "");
$metode  = $_POST["metode"] ?? "";
$catatan = trim($_POST["catatan"] ?? "");

// ---------- PROSES: validasi dengan percabangan IF ----------
if ($nama == "" || $no_wa == "" || $alamat == "") {
    gagal("Nama, nomor WhatsApp, dan alamat wajib diisi.");
}
if (strlen($no_wa) < 10 || strlen($no_wa) > 15) {
    gagal("Nomor WhatsApp harus 10-15 digit angka.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    gagal("Format email tidak valid.");
}
if (!array_key_exists($metode, daftarPembayaran())) {
    gagal("Pilih metode pembayaran terlebih dahulu.");
}
if (empty($_SESSION["keranjang"])) {
    gagal("Keranjang masih kosong.");
}

mysqli_begin_transaction($koneksi);

// Kunci baris produk & cek stok (jumlah per produk, semua ukuran digabung)
$perProduk = [];
foreach ($_SESSION["keranjang"] as $row) {
    $id = (int)$row["id"];
    $perProduk[$id] = ($perProduk[$id] ?? 0) + (int)$row["jumlah"];
}

$stmtCari = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id_produk = ? FOR UPDATE");
$dataProduk = [];
foreach ($perProduk as $id => $pcs) {
    mysqli_stmt_bind_param($stmtCari, "i", $id);
    mysqli_stmt_execute($stmtCari);
    $p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCari));

    if (!$p) {
        mysqli_rollback($koneksi);
        gagal("Ada produk di keranjang yang sudah tidak tersedia.");
    }
    if ($pcs > $p["stok"]) {
        mysqli_rollback($koneksi);
        gagal("Stok " . $p["nama"] . " tidak cukup (sisa " . $p["stok"] . " pcs). Silakan ubah jumlahnya.");
    }
    $dataProduk[$id] = $p;
}

// ---------- PROSES: hitung subtotal & diskon ----------
$subtotal = 0;
$totalPcs = 0;
foreach ($_SESSION["keranjang"] as $row) {
    $p = $dataProduk[(int)$row["id"]];
    $subtotal += $p["harga"] * (int)$row["jumlah"];
    $totalPcs += (int)$row["jumlah"];
}
$persen = hitungPersenDiskon($totalPcs, $subtotal);
$diskon = (int)round($subtotal * $persen / 100);
$total  = $subtotal - $diskon;

// ---------- PROSES: status awal pesanan (PERCABANGAN IF) ----------
// COD dibayar saat barang tiba -> langsung diproses.
// Metode lain menunggu pembayaran dulu.
if ($metode == "cod") {
    $statusAwal = "Pesanan Diproses";
} else {
    $statusAwal = "Menunggu Pembayaran";
}

// ---------- PROSES: simpan ke database ----------
$kode = "INV-" . date("Ymd") . "-" . strtoupper(substr(md5(uniqid("", true)), 0, 5));
// PIN 4 digit acak: dipakai pelanggan untuk membuka riwayat & invoice
$pin  = str_pad((string)random_int(0, 9999), 4, "0", STR_PAD_LEFT);

$stmt = mysqli_prepare($koneksi,
    "INSERT INTO pesanan (kode_pesanan, nama_pelanggan, no_wa, email, pin, alamat, metode_pembayaran, subtotal, diskon, total_bayar, catatan, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sssssssiiiss",
    $kode, $nama, $no_wa, $email, $pin, $alamat, $metode, $subtotal, $diskon, $total, $catatan, $statusAwal);
$ok = mysqli_stmt_execute($stmt);
$idPesanan = mysqli_insert_id($koneksi);

if ($ok) {
    $stmtDetail = mysqli_prepare($koneksi,
        "INSERT INTO detail_pesanan (id_pesanan, id_produk, nama_produk, harga, ukuran, jumlah, subtotal)
         VALUES (?, ?, ?, ?, ?, ?, ?)");

    foreach ($_SESSION["keranjang"] as $row) {
        $p        = $dataProduk[(int)$row["id"]];
        $idProduk = (int)$p["id_produk"];
        $namaP    = $p["nama"];
        $hargaP   = (int)$p["harga"];
        $ukuranP  = $row["ukuran"];
        $jumlahP  = (int)$row["jumlah"];
        $subP     = $hargaP * $jumlahP;

        mysqli_stmt_bind_param($stmtDetail, "iisisii",
            $idPesanan, $idProduk, $namaP, $hargaP, $ukuranP, $jumlahP, $subP);
        $ok = $ok && mysqli_stmt_execute($stmtDetail);
    }
}

// Kurangi stok
if ($ok) {
    $stmtStok = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok - ? WHERE id_produk = ?");
    foreach ($perProduk as $id => $pcs) {
        mysqli_stmt_bind_param($stmtStok, "ii", $pcs, $id);
        $ok = $ok && mysqli_stmt_execute($stmtStok);
    }
}

if (!$ok) {
    mysqli_rollback($koneksi);
    gagal("Gagal menyimpan pesanan. Silakan coba lagi.");
}

mysqli_commit($koneksi);

// ---------- OUTPUT ----------
// Izin lihat invoice sementara untuk pesanan yang baru dibuat
beriAkses($kode);
$_SESSION["keranjang"] = [];

// Kirim invoice ke email (jika server email belum diatur, pesanan tetap aman)
if (kirimInvoiceEmail($koneksi, $kode)) {
    setFlash("success", "Pesanan dibuat. Invoice sudah dikirim ke " . $email . ".");
} else {
    setFlash("warning", "Pesanan dibuat. Invoice belum bisa dikirim ke email (server email belum diatur), tapi bisa dilihat dan dicetak di bawah.");
}

header("Location: struk.php?kode=" . urlencode($kode));
exit;
