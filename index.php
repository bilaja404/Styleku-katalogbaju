<?php
// ============================================================
// index.php - Halaman utama katalog (Frontend)
// FORM INPUT (GET) -> PROSES (query) -> OUTPUT (grid card)
// Sidebar kategori + filter berada di sisi KIRI (lembar bawah di HP).
// ============================================================
require_once "koneksi.php";

// ---------- Fungsi bantu halaman ini ----------
// Ambil array dari GET, hanya nilai yang ada di daftar yang diizinkan
function ambilDaftarGet($nama, $boleh)
{
    if (!isset($_GET[$nama]) || !is_array($_GET[$nama])) {
        return [];
    }
    $bersih = array_filter($_GET[$nama], "is_string");
    return array_values(array_intersect($boleh, $bersih));
}

// Buat URL index.php dengan mempertahankan filter lain
function urlFilter($ganti = [])
{
    $q = $_GET;
    foreach ($ganti as $k => $v) {
        $q[$k] = $v;
    }
    return "index.php?" . http_build_query($q) . "#katalog";
}

// Buat URL yang menghapus satu filter (untuk chip filter aktif)
function urlHapus($k, $v = null)
{
    $q = $_GET;
    if ($v !== null && isset($q[$k]) && is_array($q[$k])) {
        $q[$k] = array_values(array_diff($q[$k], [$v]));
        if (count($q[$k]) == 0) { unset($q[$k]); }
    } else {
        unset($q[$k]);
    }
    return "index.php" . (count($q) ? "?" . http_build_query($q) : "") . "#katalog";
}

// Cetak input hidden agar parameter GET lain tidak hilang saat submit
function hiddenParam($lewati = [])
{
    $out = "";
    foreach ($_GET as $k => $v) {
        if (in_array($k, $lewati)) {
            continue;
        }
        if (is_array($v)) {
            foreach ($v as $item) {
                if (is_string($item)) {
                    $out .= '<input type="hidden" name="' . e($k) . '[]" value="' . e($item) . '">';
                }
            }
        } elseif (is_string($v)) {
            $out .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
        }
    }
    return $out;
}

// ---------- INPUT: ambil parameter GET ----------
$kategoriList = ["Semua", "Kemeja", "Kaos", "Jaket", "Dress"];
$ukuranList   = ["S", "M", "L", "XL", "XXL"];
$stokList     = ["tersedia" => "Tersedia", "terbatas" => "Stok Terbatas", "habis" => "Habis"];
$hargaList    = [
    ""       => "Semua harga",
    "murah"  => "Di bawah Rp 100.000",
    "sedang" => "Rp 100.000 - Rp 250.000",
    "mahal"  => "Di atas Rp 250.000",
];
$urutList = [
    "terbaru"    => "Terbaru",
    "harga_asc"  => "Harga Terendah",
    "harga_desc" => "Harga Tertinggi",
    "nama"       => "Nama A-Z",
];

$kategori = isset($_GET["kategori"]) && is_string($_GET["kategori"]) ? $_GET["kategori"] : "Semua";
$cari     = isset($_GET["cari"]) && is_string($_GET["cari"]) ? trim($_GET["cari"]) : "";
$harga    = isset($_GET["harga"]) && is_string($_GET["harga"]) ? $_GET["harga"] : "";
$urut     = isset($_GET["urut"]) && is_string($_GET["urut"]) ? $_GET["urut"] : "terbaru";
$ukuranPilih = ambilDaftarGet("ukuran", $ukuranList);
$stokPilih   = ambilDaftarGet("stok", array_keys($stokList));

if (!in_array($kategori, $kategoriList)) { $kategori = "Semua"; }
if (!array_key_exists($harga, $hargaList)) { $harga = ""; }
if (!array_key_exists($urut, $urutList))   { $urut = "terbaru"; }

// ---------- PROSES: susun query dengan percabangan IF / SWITCH ----------
$sql    = "SELECT * FROM produk WHERE 1=1";
$tipe   = "";
$params = [];

if ($kategori != "Semua") {
    $sql     .= " AND kategori = ?";
    $tipe    .= "s";
    $params[] = $kategori;
}
if ($cari != "") {
    $sql     .= " AND nama LIKE ?";
    $tipe    .= "s";
    $params[] = "%" . $cari . "%";
}
if (count($ukuranPilih) > 0) {
    $kondisi = [];
    foreach ($ukuranPilih as $u) {
        $kondisi[] = "FIND_IN_SET(?, REPLACE(ukuran, ' ', '')) > 0";
        $tipe     .= "s";
        $params[]  = $u;
    }
    $sql .= " AND (" . implode(" OR ", $kondisi) . ")";
}
if (count($stokPilih) > 0) {
    $kondisi = [];
    foreach ($stokPilih as $s) {
        switch ($s) {
            case "tersedia": $kondisi[] = "stok > 5"; break;
            case "terbatas": $kondisi[] = "(stok BETWEEN 1 AND 5)"; break;
            case "habis":    $kondisi[] = "stok = 0"; break;
        }
    }
    $sql .= " AND (" . implode(" OR ", $kondisi) . ")";
}
switch ($harga) {
    case "murah":  $sql .= " AND harga < 100000"; break;
    case "sedang": $sql .= " AND harga BETWEEN 100000 AND 250000"; break;
    case "mahal":  $sql .= " AND harga > 250000"; break;
}
switch ($urut) {
    case "harga_asc":  $sql .= " ORDER BY harga ASC"; break;
    case "harga_desc": $sql .= " ORDER BY harga DESC"; break;
    case "nama":       $sql .= " ORDER BY nama ASC"; break;
    default:           $sql .= " ORDER BY id_produk DESC";
}

$stmt = mysqli_prepare($koneksi, $sql);
if ($tipe != "") {
    mysqli_stmt_bind_param($stmt, $tipe, ...$params);
}
mysqli_stmt_execute($stmt);
$hasil      = mysqli_stmt_get_result($stmt);
$jumlahBaju = mysqli_num_rows($hasil);

// Alamat halaman ini (untuk kembali setelah tambah keranjang)
$kembali = "index.php" . ($_SERVER["QUERY_STRING"] != "" ? "?" . $_SERVER["QUERY_STRING"] : "");
$adaFilter = (count($ukuranPilih) + count($stokPilih) > 0) || $harga != "" || $cari != "" || $kategori != "Semua";
?>
<?php
$judul = "StyleKu | Katalog Baju";
$halaman = "katalog";
$cetakCss = true;
$footerPenuh = true;
include "partials/head.php";
include "partials/navbar.php";
?>

<!-- ================= HERO ================= -->
<?php
// Foto latar hero: 5 foto produk acak dari database
$fotoHero = [];
$qHero = mysqli_query($koneksi, "SELECT foto FROM produk WHERE foto <> '' ORDER BY RAND() LIMIT 5");
if ($qHero) { while ($r = mysqli_fetch_assoc($qHero)) { $fotoHero[] = $r["foto"]; } }
?>
<section class="hero no-print">
  <div class="hero-bg" aria-hidden="true">
    <?php foreach ($fotoHero as $f): ?><img src="<?= e($f) ?>" alt="" onerror="this.style.display='none'"><?php endforeach; ?>
  </div>
  <div class="container-xxl">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="badge rounded-pill text-bg-light mb-3 px-3 py-2"><i class="bi bi-stars text-primary me-1"></i>Diskon otomatis sampai 30%</span>
        <h1>Belanja lebih banyak, bayar lebih sedikit.</h1>
        <p class="lead mt-3">Kemeja, kaos, jaket, dan dress pilihan. Beli 3 pcs diskon 10%, tiap tambah 1 pcs naik 2,5% sampai maksimal 30%.</p>
        <a href="#katalog" class="btn btn-primary btn-lg mt-2 px-4">Lihat katalog <i class="bi bi-arrow-down ms-1"></i></a>
        <div class="hero-trust">
          <span><i class="bi bi-qr-code-scan"></i>QRIS &amp; transfer</span>
          <span><i class="bi bi-cash-coin"></i>COD tersedia</span>
          <span><i class="bi bi-receipt"></i>Invoice otomatis</span>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="row g-3" aria-label="Tingkat diskon">
          <?php foreach ([3, 5, 7, 9, 11] as $n): ?>
            <div class="col-4"><div class="tiket <?= $n == 11 ? "maks" : "" ?>"><strong><?= formatPersen(hitungPersenDiskon($n)) ?>%</strong><span>beli <?= $n ?> pcs</span></div></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<main class="container-xxl py-5" id="katalog">

  <?php tampilFlash(); ?>

  <div class="print-only text-center mb-3">
    <h2>Katalog Baju - StyleKu</h2>
    <p>Kategori: <?= e($kategori) ?><?= $cari != "" ? " | Pencarian: " . e($cari) : "" ?> | Dicetak: <?= date("d-m-Y H:i") ?></p>
  </div>

  <!-- Area yang diganti lewat AJAX saat filter berubah -->
  <div id="areaKatalog">

    <!-- FORM FILTER (METHOD GET): semua input memakai form="formFilter" -->
    <form method="GET" action="index.php#katalog" id="formFilter" class="d-none">
      <?= hiddenParam(["cari", "ukuran", "stok", "harga", "urut"]) ?>
    </form>

    <nav class="pill-kategori no-print" aria-label="Kategori">
      <?php foreach ($kategoriList as $k): ?>
        <a data-ajax href="<?= urlFilter(["kategori" => $k]) ?>" class="<?= $k == $kategori ? "aktif" : "" ?>"><?= e($k) ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="d-flex flex-wrap gap-2 align-items-center mb-3 no-print">
      <div class="position-relative flex-grow-1" style="min-width:200px">
        <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-secondary"></i>
        <input type="search" name="cari" form="formFilter" class="form-control ps-5" placeholder="Cari nama baju" value="<?= e($cari) ?>" aria-label="Cari nama baju">
      </div>
      <select name="urut" form="formFilter" class="form-select w-auto" data-urut aria-label="Urutkan">
        <?php foreach ($urutList as $nilai => $label): ?>
          <option value="<?= $nilai ?>" <?= ($nilai == $urut) ? "selected" : "" ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" form="formFilter" class="btn btn-primary px-4">Cari</button>
      <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
    </div>

    <?php if ($adaFilter): ?>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-3 no-print">
        <?php if ($kategori != "Semua"): ?><a data-ajax class="chip-aktif" href="<?= urlHapus("kategori") ?>">Kategori: <?= e($kategori) ?><i class="bi bi-x"></i></a><?php endif; ?>
        <?php if ($cari != ""): ?><a data-ajax class="chip-aktif" href="<?= urlHapus("cari") ?>">&ldquo;<?= e($cari) ?>&rdquo;<i class="bi bi-x"></i></a><?php endif; ?>
        <?php foreach ($ukuranPilih as $u): ?><a data-ajax class="chip-aktif" href="<?= urlHapus("ukuran", $u) ?>">Ukuran <?= e($u) ?><i class="bi bi-x"></i></a><?php endforeach; ?>
        <?php foreach ($stokPilih as $s): ?><a data-ajax class="chip-aktif" href="<?= urlHapus("stok", $s) ?>"><?= e($stokList[$s]) ?><i class="bi bi-x"></i></a><?php endforeach; ?>
        <?php if ($harga != ""): ?><a data-ajax class="chip-aktif" href="<?= urlHapus("harga") ?>"><?= e($hargaList[$harga]) ?><i class="bi bi-x"></i></a><?php endif; ?>
        <a data-ajax href="index.php#katalog" class="small fw-semibold ms-1">Hapus semua</a>
      </div>
    <?php endif; ?>

    <div class="d-flex flex-column flex-md-row gap-4 align-items-stretch align-items-md-start">

      <!-- ===== KIRI: FILTER ===== -->
      <aside class="sidebar-box no-print">
        <div class="filter-label">Ukuran</div>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($ukuranList as $u): ?>
            <input class="btn-check" type="checkbox" form="formFilter" name="ukuran[]" value="<?= $u ?>" id="fu<?= $u ?>" data-auto <?= in_array($u, $ukuranPilih) ? "checked" : "" ?>>
            <label class="chip" for="fu<?= $u ?>"><?= $u ?></label>
          <?php endforeach; ?>
        </div>

        <div class="filter-label">Ketersediaan</div>
        <?php foreach ($stokList as $nilai => $label): ?>
          <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" form="formFilter" name="stok[]" value="<?= $nilai ?>" id="fs<?= $nilai ?>" data-auto <?= in_array($nilai, $stokPilih) ? "checked" : "" ?>>
            <label class="form-check-label" for="fs<?= $nilai ?>"><?= $label ?></label>
          </div>
        <?php endforeach; ?>

        <div class="filter-label">Rentang harga</div>
        <?php foreach ($hargaList as $nilai => $label): ?>
          <div class="form-check mb-1">
            <input class="form-check-input" type="radio" form="formFilter" name="harga" value="<?= $nilai ?>" id="fh<?= $nilai ?: "semua" ?>" data-auto <?= ($nilai == $harga) ? "checked" : "" ?>>
            <label class="form-check-label" for="fh<?= $nilai ?: "semua" ?>"><?= $label ?></label>
          </div>
        <?php endforeach; ?>
      </aside>

      <!-- ===== KANAN: PRODUK ===== -->
      <div class="flex-grow-1 min-w-0">
        <p class="no-print text-secondary small mb-3"><strong class="text-body"><?= $jumlahBaju ?></strong> baju ditemukan</p>

        <?php if ($jumlahBaju == 0): ?>
          <div class="kosong">
            <i class="bi bi-search"></i>
            <h2 class="h5 fw-bold mt-3">Tidak ada baju yang cocok</h2>
            <p class="text-secondary">Coba kurangi filter atau ganti kata kunci.</p>
            <a data-ajax href="index.php#katalog" class="btn btn-primary">Hapus semua filter</a>
          </div>
        <?php else: ?>
        <div class="row row-cols-2 row-cols-lg-3 row-cols-xxl-4 g-4 grid-produk">
          <?php while ($baju = mysqli_fetch_assoc($hasil)): ?>
            <?php
              $status = statusStok($baju["stok"]);
              $opsiUkuran = array_map("trim", explode(",", $baju["ukuran"]));
            ?>
            <div class="col">
            <article class="produk-card <?= $baju["stok"] == 0 ? "habis" : "" ?>"
                     data-id="<?= (int)$baju["id_produk"] ?>" data-nama="<?= e($baju["nama"]) ?>" data-kat="<?= e($baju["kategori"]) ?>"
                     data-harga="<?= e(rupiah($baju["harga"])) ?>" data-foto="<?= e($baju["foto"]) ?>" data-ukuran="<?= e($baju["ukuran"]) ?>" data-stok="<?= (int)$baju["stok"] ?>">
              <div class="foto-wrap" data-detail>
                <img src="<?= e($baju["foto"]) ?>" alt="<?= e($baju["nama"]) ?>" loading="lazy"
                     onerror="this.onerror=null;this.src='https://placehold.co/600x750/faf4f6/c2255c?text=<?= urlencode($baju["kategori"]) ?>';">
                <?php if ($baju["stok"] == 0): ?>
                  <span class="badge-stok stok-habis">Habis</span>
                <?php elseif ($baju["stok"] <= 5): ?>
                  <span class="badge-stok stok-terbatas">Sisa <?= (int)$baju["stok"] ?></span>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-detail no-print" data-detail><i class="bi bi-eye me-1"></i>Lihat detail</button>
              </div>
              <div class="produk-body">
                <div class="produk-kat"><?= e($baju["kategori"]) ?></div>
                <h2 class="produk-nama"><?= e($baju["nama"]) ?></h2>
                <div class="harga"><?= rupiah($baju["harga"]) ?></div>

                <div class="produk-aksi no-print">
                <?php if ($baju["stok"] > 0): ?>
                  <form method="POST" action="keranjang_aksi.php" class="form-tambah">
                    <input type="hidden" name="aksi" value="tambah">
                    <input type="hidden" name="id_produk" value="<?= (int)$baju["id_produk"] ?>">
                    <input type="hidden" name="kembali" value="<?= e($kembali) ?>">
                    <div class="daftar-chip" role="radiogroup" aria-label="Pilih ukuran">
                      <?php foreach ($opsiUkuran as $i => $u): ?>
                        <input type="radio" class="btn-check" name="ukuran" id="u<?= (int)$baju["id_produk"] ?>-<?= $i ?>" value="<?= e($u) ?>" <?= $i == 0 ? "checked" : "" ?>>
                        <label class="chip" for="u<?= (int)$baju["id_produk"] ?>-<?= $i ?>"><?= e($u) ?></label>
                      <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100 btn-tambah"><i class="bi bi-bag-plus me-1"></i>Tambah ke keranjang</button>
                  </form>
                <?php else: ?>
                  <button class="btn btn-secondary btn-sm w-100" disabled>Stok habis</button>
                <?php endif; ?>
                </div>
              </div>
            </article>
            </div>
          <?php endwhile; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>

<!-- ================= MODAL DETAIL PRODUK ================= -->
<div class="modal fade no-print" id="modalDetail" tabindex="-1" aria-labelledby="namaDetail" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 rounded-4 overflow-hidden">
      <div class="row g-0">
        <div class="col-md-5"><img id="fotoDetail" src="" alt="" onerror="this.onerror=null;this.src='https://placehold.co/600x750/faf4f6/c2255c?text=Baju';"></div>
        <div class="col-md-7 p-4 d-flex flex-column">
          <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Tutup"></button>
          <div class="produk-kat" id="katDetail"></div>
          <h2 class="h3 fw-bold" id="namaDetail"></h2>
          <div class="harga fs-3 mb-1" id="hargaDetail"></div>
          <div class="small text-secondary mb-4" id="stokDetail"></div>
          <form method="POST" action="keranjang_aksi.php" class="form-tambah mt-auto">
            <input type="hidden" name="aksi" value="tambah">
            <input type="hidden" name="id_produk" id="idDetail">
            <input type="hidden" name="kembali" id="kembaliDetail">
            <div class="fw-bold small mb-2">Pilih ukuran</div>
            <div class="daftar-chip mb-4" id="ukuranDetail"></div>
            <button type="submit" class="btn btn-primary btn-lg w-100 btn-tambah"><i class="bi bi-bag-plus me-1"></i>Tambah ke keranjang</button>
          </form>
          <p class="small text-secondary mt-3 mb-0"><i class="bi bi-tag me-1"></i>Beli 3 pcs atau lebih, diskon dihitung otomatis di keranjang.</p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ================= CARA PESAN ================= -->
<section class="cara-pesan no-print" id="cara-pesan">
  <div class="container-xxl py-5">
    <div class="text-center mb-4">
      <span class="small fw-bold text-primary">MUDAH DAN PRAKTIS</span>
      <h2 class="fw-extrabold fw-bold">Cara pesan</h2>
      <p class="text-secondary">Belanja di StyleKu cukup dengan empat langkah sederhana.</p>
    </div>
    <div class="row g-4">
      <div class="col-6 col-lg-3"><div class="langkah-pesan"><span class="no">01</span><div><h3>Pilih baju</h3><p>Cari dan filter katalog sesuai pilihanmu.</p></div></div></div>
      <div class="col-6 col-lg-3"><div class="langkah-pesan"><span class="no">02</span><div><h3>Masuk keranjang</h3><p>Pilih ukuran, lalu tambahkan ke keranjang.</p></div></div></div>
      <div class="col-6 col-lg-3"><div class="langkah-pesan"><span class="no">03</span><div><h3>Pilih pembayaran</h3><p>Bayar melalui QRIS, COD, BRI, BCA, atau BTN.</p></div></div></div>
      <div class="col-6 col-lg-3"><div class="langkah-pesan"><span class="no">04</span><div><h3>Cetak bukti</h3><p>Simpan bukti pesanan; diskon dihitung otomatis.</p></div></div></div>
    </div>
  </div>
</section>

<?php include "partials/footer.php"; ?>
