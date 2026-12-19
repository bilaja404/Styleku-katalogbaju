<?php
// ============================================================
// koneksi.php - Koneksi database (MySQLi) + fungsi bantu
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();   // keranjang disimpan di $_SESSION['keranjang']
}

$db_host = "localhost";
$db_user = "root";
$db_pass = "";              // XAMPP/Laragon default: kosong
$db_name = "db_katalog_baju";

$koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error()
        . "<br>Pastikan MySQL menyala dan database.sql sudah di-import.");
}
mysqli_set_charset($koneksi, "utf8mb4");

// Format angka ke Rupiah
function rupiah($angka)
{
    return "Rp " . number_format($angka, 0, ",", ".");
}

// Amankan output HTML (cegah XSS)
function e($teks)
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, "UTF-8");
}

// PERCABANGAN (SWITCH CASE): label & warna badge status stok
function statusStok($stok)
{
    switch (true) {
        case ($stok == 0):
            return ["label" => "Habis", "warna" => "danger"];
        case ($stok <= 5):
            return ["label" => "Stok Terbatas", "warna" => "warning text-dark"];
        default:
            return ["label" => "Tersedia", "warna" => "success"];
    }
}

// PERCABANGAN (IF): persen diskon otomatis
//  - beli 3 pcs = 10%
//  - setiap tambah 1 pcs naik 2,5%
//  - maksimal 30%
function hitungPersenDiskon($totalPcs, $subtotal = 0)
{
    if ($totalPcs >= 3) {
        $persen = 10 + ($totalPcs - 3) * 2.5;
    } else {
        $persen = 0;
    }

    if ($persen > 30) {
        $persen = 30;      // batas maksimal diskon
    }
    return $persen;
}

// Tampilkan persen rapi: 12.5 -> "12,5", 10.0 -> "10"
function formatPersen($angka)
{
    return rtrim(rtrim(number_format($angka, 1, ",", ""), "0"), ",");
}

// PERCABANGAN (SWITCH CASE): tampilan badge status pesanan
function statusPesanan($status)
{
    switch ($status) {
        case "Menunggu Pembayaran":
            return ["warna" => "warning text-dark", "ikon" => "bi-hourglass-split"];
        case "Pembayaran Berhasil":
            return ["warna" => "success", "ikon" => "bi-check-circle-fill"];
        case "Pembayaran Gagal":
            return ["warna" => "danger", "ikon" => "bi-x-circle-fill"];
        case "Pesanan Diproses":
            return ["warna" => "primary", "ikon" => "bi-box-seam"];
        case "Dibatalkan":
            return ["warna" => "secondary", "ikon" => "bi-slash-circle"];
        default:
            return ["warna" => "secondary", "ikon" => "bi-question-circle"];
    }
}

// Izin lihat invoice: berlaku 5 menit, setelah itu harus verifikasi lagi
define("LAMA_AKSES", 300);

function beriAkses($kode)
{
    if (!isset($_SESSION["akses_pesanan"]) || !is_array($_SESSION["akses_pesanan"])) {
        $_SESSION["akses_pesanan"] = [];
    }
    $_SESSION["akses_pesanan"][$kode] = time() + LAMA_AKSES;
}

function punyaAkses($kode)
{
    return isset($_SESSION["akses_pesanan"][$kode]) && $_SESSION["akses_pesanan"][$kode] > time();
}

// Total pcs di keranjang (untuk badge navbar)
function jumlahKeranjang()
{
    $total = 0;
    if (!empty($_SESSION["keranjang"])) {
        foreach ($_SESSION["keranjang"] as $item) {
            $total += (int)$item["jumlah"];
        }
    }
    return $total;
}

// Ambil isi keranjang lengkap dengan data produk dari database
function ambilItemKeranjang($koneksi)
{
    $items = [];
    if (empty($_SESSION["keranjang"])) {
        return $items;
    }
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id_produk = ?");
    foreach ($_SESSION["keranjang"] as $key => $row) {
        $id = (int)$row["id"];
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$p) {                       // produk sudah tidak ada
            unset($_SESSION["keranjang"][$key]);
            continue;
        }
        $items[] = [
            "key"      => $key,
            "produk"   => $p,
            "ukuran"   => $row["ukuran"],
            "jumlah"   => (int)$row["jumlah"],
            "subtotal" => $p["harga"] * (int)$row["jumlah"],
        ];
    }
    return $items;
}

// Pesan singkat (flash message) antar halaman
function setFlash($tipe, $pesan)
{
    $_SESSION["flash"] = ["tipe" => $tipe, "pesan" => $pesan];
}

function tampilFlash()
{
    if (!empty($_SESSION["flash"])) {
        $f = $_SESSION["flash"];
        unset($_SESSION["flash"]);
        echo '<div class="alert alert-' . e($f["tipe"]) . ' alert-dismissible fade show alert-flash no-print" role="alert">'
           . e($f["pesan"])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// Daftar metode pembayaran
function daftarPembayaran()
{
    return [
        "qris" => ["label" => "QRIS",                  "ikon" => "bi-qr-code-scan",
                   "ket"   => "Scan kode QR memakai e-wallet atau m-banking apa saja."],
        "cod"  => ["label" => "COD (Bayar di Tempat)", "ikon" => "bi-cash-coin",
                   "ket"   => "Bayar tunai ke kurir saat pesanan sampai."],
        "bri"  => ["label" => "Debit BRI",             "ikon" => "bi-credit-card-2-front",
                   "ket"   => "Bayar via kartu debit / transfer BRI."],
        "bca"  => ["label" => "Debit BCA",             "ikon" => "bi-credit-card-2-front",
                   "ket"   => "Bayar via kartu debit / transfer BCA."],
        "btn"  => ["label" => "Debit BTN",             "ikon" => "bi-credit-card-2-front",
                   "ket"   => "Bayar via kartu debit / transfer BTN."],
    ];
}

// PERCABANGAN (SWITCH CASE): petunjuk pembayaran di struk
// Nomor rekening di bawah ini hanya DATA CONTOH untuk tugas.
function infoPembayaran($metode)
{
    switch ($metode) {
        case "qris":
            return "Scan kode QRIS di bawah ini, lalu selesaikan pembayaran sesuai total.";
        case "cod":
            return "Siapkan uang tunai sesuai total. Bayar langsung ke kurir saat pesanan tiba.";
        case "bri":
            return "Transfer / debit ke Bank BRI, No. Rek 0123-01-045678-50-1 a.n. StyleKu.";
        case "bca":
            return "Transfer / debit ke Bank BCA, No. Rek 123 456 7890 a.n. StyleKu.";
        case "btn":
            return "Transfer / debit ke Bank BTN, No. Rek 0001-2345-6789-0 a.n. StyleKu.";
        default:
            return "Metode pembayaran tidak dikenal.";
    }
}