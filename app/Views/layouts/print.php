<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? 'Cetak Laporan Keuangan') ?></title>
  <?= $this->include('partials/favicon') ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      font-size: 13px;
      color: #000;
      background: #fff;
      padding: 16px;
    }

    @media print {
      body {
        padding: 0;
      }
      .no-print {
        display: none !important;
      }
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    .table-bordered th,
    .table-bordered td {
      border: 1px solid #adb5bd !important;
    }

    .table-borderless td,
    .table-borderless th,
    .table-borderless tr {
      border: none !important;
    }
  </style>
</head>
<body>

<div class="container-fluid">
  <?= $this->renderSection('content') ?>
</div>

<?php if (!isset($autoPrint) || $autoPrint): ?>
<script>
  window.addEventListener('load', function () {
    window.print();
  });
</script>
<?php endif; ?>

</body>
</html>
