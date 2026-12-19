<?php
// ============================================================
// keranjang_aksi.php - Proses keranjang (METHOD POST)
// aksi: tambah | ubah | hapus | kosongkan
// ============================================================
require_once "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit;
}

$aksi    = $_POST["aksi"] ?? "";
$kembali = $_POST["kembali"] ?? "index.php";

// Hanya izinkan kembali ke halaman internal
if (!preg_match('/^(index|keranjang)\.php[?#A-Za-z0-9_=&%+.\[\]\-]*$/', $kembali)) {
    $kembali = "index.php";
}
if (strpos($kembali, "index.php") === 0 && strpos($kembali, "#") === false) {
    $kembali .= "#katalog";
}

if (!isset($_SESSION["keranjang"]) || !is_array($_SESSION["keranjang"])) {
    $_SESSION["keranjang"] = [];
}

// Ambil data produk
function cariProduk($koneksi, $id)
{
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id_produk = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// Total pcs satu produk di keranjang (semua ukuran), kecuali satu item
function pcsProdukDiKeranjang($id, $kecualiKey = "")
{
    $total = 0;
    foreach ($_SESSION["keranjang"] as $key => $item) {
        if ($key != $kecualiKey && (int)$item["id"] == $id) {
            $total += (int)$item["jumlah"];
        }
    }
    return $total;
}

// ---------- PROSES: percabangan SWITCH berdasarkan aksi ----------
switch ($aksi) {

    case "tambah":
        $id     = (int)($_POST["id_produk"] ?? 0);
        $ukuran = trim($_POST["ukuran"] ?? "");
        $produk = cariProduk($koneksi, $id);

        if (!$produk) {
            setFlash("danger", "Produk tidak ditemukan.");
            break;
        }
        $ukuranValid = array_map("trim", explode(",", $produk["ukuran"]));
        if (!in_array($ukuran, $ukuranValid)) {
            setFlash("danger", "Ukuran tidak tersedia untuk baju ini.");
            break;
        }
        if ($produk["stok"] == 0) {
            setFlash("danger", $produk["nama"] . " sedang habis.");
            break;
        }

        $key        = $id . "-" . $ukuran;
        $sudahAda   = pcsProdukDiKeranjang($id);
        if ($sudahAda + 1 > $produk["stok"]) {
            setFlash("warning", "Stok " . $produk["nama"] . " hanya " . $produk["stok"] . " pcs, sudah semua ada di keranjang.");
            break;
        }

        if (isset($_SESSION["keranjang"][$key])) {
            $_SESSION["keranjang"][$key]["jumlah"]++;
        } else {
            $_SESSION["keranjang"][$key] = ["id" => $id, "ukuran" => $ukuran, "jumlah" => 1];
        }
        setFlash("success", $produk["nama"] . " (ukuran " . $ukuran . ") masuk keranjang.");
        break;

    case "ubah":
        $key    = $_POST["key"] ?? "";
        $jumlah = (int)($_POST["jumlah"] ?? 0);
        $kembali = "keranjang.php";

        if (!isset($_SESSION["keranjang"][$key])) {
            break;
        }
        if ($jumlah <= 0) {
            unset($_SESSION["keranjang"][$key]);
            setFlash("info", "Item dihapus dari keranjang.");
            break;
        }

        $id     = (int)$_SESSION["keranjang"][$key]["id"];
        $produk = cariProduk($koneksi, $id);
        $batas  = $produk ? $produk["stok"] - pcsProdukDiKeranjang($id, $key) : 0;

        if ($jumlah > $batas) {
            $jumlah = max($batas, 1);
            setFlash("warning", "Jumlah disesuaikan dengan sisa stok.");
        } else {
            setFlash("success", "Jumlah diperbarui.");
        }
        $_SESSION["keranjang"][$key]["jumlah"] = $jumlah;
        break;

    case "hapus":
        $key = $_POST["key"] ?? "";
        $kembali = "keranjang.php";
        if (isset($_SESSION["keranjang"][$key])) {
            unset($_SESSION["keranjang"][$key]);
            setFlash("info", "Item dihapus dari keranjang.");
        }
        break;

    case "kosongkan":
        $kembali = "keranjang.php";
        $_SESSION["keranjang"] = [];
        setFlash("info", "Keranjang dikosongkan.");
        break;

    default:
        setFlash("danger", "Aksi tidak dikenal.");
}

header("Location: " . $kembali);
exit;
