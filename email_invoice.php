<?php
// ============================================================
// email_invoice.php - Susun & kirim invoice lewat email
//
// ALUR TERHUBUNG KE EMAIL:
//   1. mail() di PHP menyerahkan email ke program sendmail.exe
//      (diatur di php.ini bagian sendmail_path)
//   2. sendmail.exe login ke Gmail (diatur di sendmail.ini:
//      server smtp.gmail.com, port 587, TLS, app password)
//   3. Server Gmail mengirim invoice ke email pelanggan
//
// SMTP = protokol untuk mengirim email.
// Jika email gagal terkirim, pesanan tetap tersimpan di database.
// ============================================================

// Ambil data pesanan + daftar barangnya
function ambilDataInvoice($koneksi, $kode)
{
    // Prepared statement (tanda ?) mencegah SQL Injection
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE kode_pesanan = ?");
    mysqli_stmt_bind_param($stmt, "s", $kode);
    mysqli_stmt_execute($stmt);
    $pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$pesanan) {
        return [null, []];
    }

    // Ambil semua barang milik pesanan ini
    $stmt2 = mysqli_prepare($koneksi, "SELECT * FROM detail_pesanan WHERE id_pesanan = ?");
    mysqli_stmt_bind_param($stmt2, "i", $pesanan["id_pesanan"]);
    mysqli_stmt_execute($stmt2);
    $hasil  = mysqli_stmt_get_result($stmt2);
    $detail = [];
    while ($row = mysqli_fetch_assoc($hasil)) {
        $detail[] = $row;
    }
    return [$pesanan, $detail];
}

// Cari foto QR milik sendiri: taruh di assets/img/ dengan nama qris.png / qris.jpg / qris.jpeg
// Mengembalikan alamat file di komputer, atau null bila belum ada.
function pathQris()
{
    foreach (["png", "jpg", "jpeg"] as $ext) {
        $p = __DIR__ . "/assets/img/qris." . $ext;
        if (is_file($p)) {
            return $p;
        }
    }
    return null;
}

// Bangun isi email (HTML sederhana)
function bangunInvoiceHtml($d, $detail)
{
    // Ubah kode pembayaran (misal "qris") menjadi nama lengkapnya
    $metode = daftarPembayaran();
    $label  = isset($metode[$d["metode_pembayaran"]]) ? $metode[$d["metode_pembayaran"]]["label"] : $d["metode_pembayaran"];

    // Perulangan: satu baris tabel untuk setiap barang
    // e() mencegah XSS, rupiah() memformat angka
    $baris = "";
    foreach ($detail as $r) {
        $baris .= "<tr>"
            . "<td style='padding:6px;border-bottom:1px solid #eee'>" . e($r["nama_produk"])
            . "<br><small>Ukuran " . e($r["ukuran"]) . " &bull; " . rupiah($r["harga"]) . "</small></td>"
            . "<td style='padding:6px;border-bottom:1px solid #eee;text-align:center'>" . (int)$r["jumlah"] . "</td>"
            . "<td style='padding:6px;border-bottom:1px solid #eee;text-align:right'>" . rupiah($r["subtotal"]) . "</td>"
            . "</tr>";
    }

    // Susun tampilan email dengan HTML + CSS inline
    $html  = "<div style='font-family:Arial,sans-serif;max-width:520px;margin:auto;border:1px solid #ddd;padding:20px'>";
    $html .= "<h2 style='color:#6c2bd9;margin:0'>StyleKu - Invoice</h2>";
    $html .= "<p style='margin:4px 0'>No. Pesanan: <strong>" . e($d["kode_pesanan"]) . "</strong><br>";
    $html .= "Tanggal: " . date("d-m-Y H:i", strtotime($d["tanggal"])) . "<br>";
    $html .= "Status: <strong>" . e($d["status"]) . "</strong></p>";
    $html .= "<p>Simpan nomor pesanan di atas, dibutuhkan bersama email untuk membuka pesanan lagi.</p>";
    $html .= "<p>Halo <strong>" . e($d["nama_pelanggan"]) . "</strong>, terima kasih sudah berbelanja.<br>";
    $html .= "Alamat kirim: " . e($d["alamat"]) . "</p>";
    $html .= "<table style='width:100%;border-collapse:collapse'>"
           . "<tr><th align='left'>Baju</th><th>Qty</th><th align='right'>Subtotal</th></tr>" . $baris . "</table>";
    $html .= "<p style='text-align:right;margin:10px 0 0'>Subtotal: " . rupiah($d["subtotal"]) . "<br>";
    $html .= "Diskon: - " . rupiah($d["diskon"]) . "<br>";
    $html .= "<strong style='font-size:18px'>Total Bayar: " . rupiah($d["total_bayar"]) . "</strong></p>";
    $html .= "<hr><p><strong>Pembayaran: " . e($label) . "</strong><br>" . e(infoPembayaran($d["metode_pembayaran"])) . "</p>";

    // Percabangan: kode QR hanya untuk QRIS yang belum dibayar
    if ($d["metode_pembayaran"] == "qris" && $d["status"] == "Menunggu Pembayaran") {
        if (pathQris() !== null) {
            // Foto QR sendiri: ditempel di dalam email (cid:qris-invoice)
            $srcQr  = "cid:qris-invoice";
            $ketQr  = "Scan QRIS di atas, lalu bayar sesuai total.";
        } else {
            // Belum ada foto sendiri: pakai QR contoh dari internet
            $srcQr  = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&amp;data="
                    . urlencode("QRIS-" . $d["kode_pesanan"] . "-" . $d["total_bayar"]);
            $ketQr  = "QR contoh untuk tugas praktikum";
        }
        $html .= "<div style='text-align:center;margin:12px 0'>"
               . "<img src='" . $srcQr . "' alt='Kode QRIS' width='220' style='display:block;margin:auto;border:1px solid #ddd'>"
               . "<small style='color:#777'>" . $ketQr . "</small></div>";
    }
    $html .= "</div>";
    return $html;
}

// Susun judul, isi, dan header email.
// Bila ada foto QR sendiri, email dibuat bertipe multipart/related
// supaya gambar ikut tertempel di dalam email (tidak bergantung internet/hosting).
function susunEmailInvoice($d, $detail)
{
    $subjek = "Invoice StyleKu " . $d["kode_pesanan"];
    $html   = bangunInvoiceHtml($d, $detail);
    $dari   = "From: StyleKu <noreply@styleku.test>\r\n";

    $fileQr = pathQris();
    if ($fileQr === null || strpos($html, "cid:qris-invoice") === false) {
        $header = "MIME-Version: 1.0\r\n"
                . "Content-type: text/html; charset=UTF-8\r\n"
                . $dari;
        return [$subjek, $html, $header];
    }

    $ext   = strtolower(pathinfo($fileQr, PATHINFO_EXTENSION));
    $mime  = ($ext == "png") ? "image/png" : "image/jpeg";
    $batas = "styleku_" . md5(uniqid("", true));

    $header = "MIME-Version: 1.0\r\n"
            . "Content-Type: multipart/related; boundary=\"" . $batas . "\"\r\n"
            . $dari;

    $isi  = "--" . $batas . "\r\n"
          . "Content-Type: text/html; charset=UTF-8\r\n"
          . "Content-Transfer-Encoding: base64\r\n\r\n"
          . chunk_split(base64_encode($html)) . "\r\n"
          . "--" . $batas . "\r\n"
          . "Content-Type: " . $mime . "; name=\"qris." . $ext . "\"\r\n"
          . "Content-Transfer-Encoding: base64\r\n"
          . "Content-ID: <qris-invoice>\r\n"
          . "Content-Disposition: inline; filename=\"qris." . $ext . "\"\r\n\r\n"
          . chunk_split(base64_encode(file_get_contents($fileQr))) . "\r\n"
          . "--" . $batas . "--";

    return [$subjek, $isi, $header];
}

// Kirim invoice. Mengembalikan true bila server menerima email.
function kirimInvoiceEmail($koneksi, $kode)
{
    // Ambil data, lalu batal jika pesanan tidak ada / email tidak valid
    list($d, $detail) = ambilDataInvoice($koneksi, $kode);
    if (!$d || !filter_var($d["email"], FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    // Judul, isi, dan header email
    list($subjek, $isi, $header) = susunEmailInvoice($d, $detail);

    // Kirim lewat sendmail. true = sudah diserahkan ke sendmail,
    // belum tentu sudah sampai di inbox. Tanda @ menyembunyikan warning.
    return @mail($d["email"], $subjek, $isi, $header);
}