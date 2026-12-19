<?php
// ============================================================
// pesanan_aksi.php - Aksi pada pesanan (METHOD POST)
// aksi: bayar_berhasil | bayar_gagal | cod_diterima | batal | kirim_email
// Pembayaran di sini adalah SIMULASI (untuk tugas). Di toko asli,
// status dikonfirmasi otomatis oleh payment gateway / admin.
// ============================================================
require_once "koneksi.php";
require_once "email_invoice.php";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: riwayat.php");
    exit;
}

$aksi = $_POST["aksi"] ?? "";
$kode = trim($_POST["kode"] ?? "");

$kembali = "struk.php?kode=" . urlencode($kode);

// Hanya pemilik pesanan (browser yang membuat / mencari pesanan ini)
if ($kode == "" || !punyaAkses($kode)) {
    setFlash("danger", "Pesanan tidak ditemukan atau Anda belum membukanya lewat Riwayat Pesanan.");
    header("Location: riwayat.php");
    exit;
}

// Ubah status + kembalikan stok (untuk gagal / batal)
function batalkanPesanan($koneksi, $idPesanan, $statusBaru)
{
    $stmt = mysqli_prepare($koneksi, "UPDATE pesanan SET status = ? WHERE id_pesanan = ?");
    mysqli_stmt_bind_param($stmt, "si", $statusBaru, $idPesanan);
    mysqli_stmt_execute($stmt);

    $stmtDetail = mysqli_prepare($koneksi, "SELECT id_produk, jumlah FROM detail_pesanan WHERE id_pesanan = ?");
    mysqli_stmt_bind_param($stmtDetail, "i", $idPesanan);
    mysqli_stmt_execute($stmtDetail);
    $hasil = mysqli_stmt_get_result($stmtDetail);

    $stmtStok = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok + ? WHERE id_produk = ?");
    while ($row = mysqli_fetch_assoc($hasil)) {
        $jumlah = (int)$row["jumlah"];
        $idProd = (int)$row["id_produk"];
        mysqli_stmt_bind_param($stmtStok, "ii", $jumlah, $idProd);
        mysqli_stmt_execute($stmtStok);
    }
}

mysqli_begin_transaction($koneksi);

$stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE kode_pesanan = ? FOR UPDATE");
mysqli_stmt_bind_param($stmt, "s", $kode);
mysqli_stmt_execute($stmt);
$d = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$d) {
    mysqli_rollback($koneksi);
    setFlash("danger", "Pesanan tidak ditemukan.");
    header("Location: riwayat.php");
    exit;
}

$status = $d["status"];
$kirimEmail = false;

// ---------- PROSES: percabangan SWITCH berdasarkan aksi ----------
switch ($aksi) {

    case "bayar_berhasil":
        if ($status != "Menunggu Pembayaran") {
            setFlash("warning", "Pesanan ini tidak sedang menunggu pembayaran.");
            break;
        }
        $stmtU = mysqli_prepare($koneksi,
            "UPDATE pesanan SET status = 'Pembayaran Berhasil', tgl_bayar = NOW() WHERE id_pesanan = ?");
        mysqli_stmt_bind_param($stmtU, "i", $d["id_pesanan"]);
        mysqli_stmt_execute($stmtU);
        setFlash("success", "Pembayaran berhasil! Terima kasih, pesanan Anda segera kami proses.");
        $kirimEmail = true;
        break;

    case "bayar_gagal":
        if ($status != "Menunggu Pembayaran") {
            setFlash("warning", "Pesanan ini tidak sedang menunggu pembayaran.");
            break;
        }
        batalkanPesanan($koneksi, $d["id_pesanan"], "Pembayaran Gagal");
        setFlash("danger", "Pembayaran gagal. Stok baju dikembalikan, silakan pesan ulang.");
        break;

    case "cod_diterima":
        if ($status != "Pesanan Diproses" || $d["metode_pembayaran"] != "cod") {
            setFlash("warning", "Aksi ini hanya untuk pesanan COD yang sedang diproses.");
            break;
        }
        $stmtU = mysqli_prepare($koneksi,
            "UPDATE pesanan SET status = 'Pembayaran Berhasil', tgl_bayar = NOW() WHERE id_pesanan = ?");
        mysqli_stmt_bind_param($stmtU, "i", $d["id_pesanan"]);
        mysqli_stmt_execute($stmtU);
        setFlash("success", "Pesanan sudah diterima dan dibayar tunai. Terima kasih!");
        $kirimEmail = true;
        break;

    case "batal":
        if ($status == "Menunggu Pembayaran" || $status == "Pesanan Diproses") {
            batalkanPesanan($koneksi, $d["id_pesanan"], "Dibatalkan");
            setFlash("info", "Pesanan dibatalkan dan stok baju dikembalikan.");
        } else {
            setFlash("warning", "Pesanan dengan status \"" . $status . "\" tidak bisa dibatalkan.");
        }
        break;

    case "kirim_email":
        $kirimEmail = true;
        break;

    default:
        setFlash("danger", "Aksi tidak dikenal.");
}

mysqli_commit($koneksi);

// Kirim email setelah data tersimpan
if ($kirimEmail) {
    if (kirimInvoiceEmail($koneksi, $kode)) {
        setFlash("success", ($aksi == "bayar_berhasil" ? "Pembayaran berhasil. " : "") . "Invoice sudah dikirim ke " . $d["email"] . ".");
    } elseif ($aksi == "kirim_email") {
        setFlash("warning", "Email belum bisa dikirim (server email belum diatur). Invoice tetap bisa dicetak.");
    }
}

header("Location: " . $kembali);
exit;
