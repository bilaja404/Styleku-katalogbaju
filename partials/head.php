<?php
// partials/head.php - <head> + pembuka <body> (Bootstrap 5.3.8, desktop)
// Variabel opsional: $judul, $cetakCss (true = muat print.css)

// Warna status dari helper (mis. "warning text-dark") -> kelas badge Bootstrap
function kelasBadge($warna)
{
    return "bg-" . $warna;
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul ?? "StyleKu") ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/styleku.css?v=<?= @filemtime(__DIR__ . "/../assets/css/styleku.css") ?>" rel="stylesheet">
  <?php if (!empty($cetakCss)): ?><link href="assets/css/print.css" rel="stylesheet" media="print"><?php endif; ?>
</head>
<body class="d-flex flex-column min-vh-100">
