<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
wajib_login();

$filterStatus = trim((string)($_GET['status'] ?? 'all'));
if (!in_array($filterStatus, ['all', 'low', 'ok'], true)) {
    $filterStatus = 'all';
}

$summary = [
    'total_jenis' => 0,
    'total_unit' => 0,
    'stok_menipis' => 0,
    'nilai_stok' => 0.0,
];

$resSummary = $conn->query(
    'SELECT
        COUNT(*) AS total_jenis,
        COALESCE(SUM(stok), 0) AS total_unit,
        COALESCE(SUM(CASE WHEN stok <= stok_minimum THEN 1 ELSE 0 END), 0) AS stok_menipis,
        COALESCE(SUM(harga * stok), 0) AS nilai_stok
     FROM barang'
);
if ($resSummary && ($sRow = $resSummary->fetch_assoc())) {
    $summary['total_jenis'] = (int)$sRow['total_jenis'];
    $summary['total_unit'] = (int)$sRow['total_unit'];
    $summary['stok_menipis'] = (int)$sRow['stok_menipis'];
    $summary['nilai_stok'] = (float)$sRow['nilai_stok'];
}

$sql = 'SELECT id, kode_barang, nama_barang, kategori, satuan, harga, stok, stok_minimum, (harga * stok) AS subtotal
        FROM barang';
if ($filterStatus === 'low') {
    $sql .= ' WHERE stok <= stok_minimum';
} elseif ($filterStatus === 'ok') {
    $sql .= ' WHERE stok > stok_minimum';
}
$sql .= ' ORDER BY kode_barang ASC';

$rows = [];
$res = $conn->query($sql);
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Stok — MyStok Elektronik</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background: #0f172a; color: #e2e8f0; min-height: 100vh; }
    .topbar { background: #1e293b; border-bottom: 1px solid #334155; padding: 14px 24px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .brand { font-weight: 700; font-size: 16px; color: #38bdf8; text-decoration: none; }
    .nav { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .nav a { color: #cbd5e1; text-decoration: none; font-size: 14px; padding: 7px 12px; border-radius: 8px; border: 1px solid transparent; }
    .nav a:hover, .nav a.active { background: #0f172a; border-color: #334155; color: #f8fafc; }
    .nav a.logout { color: #fca5a5; border-color: rgba(248, 113, 113, 0.3); }
    .container { max-width: 1120px; margin: 28px auto; padding: 0 20px 40px; }
    .header-row { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; }
    h1 { font-size: 22px; color: #f8fafc; }
    .muted { color: #94a3b8; font-size: 13px; margin-top: 4px; }
    .btn { display: inline-block; background: #0284c7; color: #fff; text-decoration: none; padding: 9px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; border: none; cursor: pointer; }
    .btn:hover { background: #0369a1; }
    .btn-secondary { background: #334155; color: #f8fafc; }
    .btn-secondary:hover { background: #475569; }
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 20px; }
    .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 16px; }
    .card-label { font-size: 12px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; }
    .card-val { font-size: 24px; font-weight: 700; color: #f8fafc; margin-top: 6px; }
    .card-val.warn { color: #fbbf24; }
    .card-val.accent { color: #38bdf8; }
    .filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .panel { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 16px; overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #334155; white-space: nowrap; }
    th { color: #94a3b8; font-weight: 600; }
    .status-ok { color: #86efac; font-weight: 600; }
    .status-low { color: #fbbf24; font-weight: 700; }

    @media print {
      body { background: #fff; color: #111827; }
      .topbar, .no-print { display: none !important; }
      .container { margin: 0; padding: 0; max-width: 100%; }
      .card, .panel { background: #fff; border: 1px solid #d1d5db; border-radius: 6px; }
      .card-val, .card-val.warn, .card-val.accent, h1, th, td, .status-ok, .status-low { color: #111827; }
      th, td { border-bottom: 1px solid #d1d5db; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= e(BASE_URL) ?>/index.php">MyStok Elektronik</a>
    <nav class="nav">
      <a href="<?= e(BASE_URL) ?>/index.php">Dashboard</a>
      <a href="<?= e(BASE_URL) ?>/barang/index.php">Data Barang</a>
      <a href="<?= e(BASE_URL) ?>/stok/mutasi.php">Mutasi Stok</a>
      <a class="active" href="<?= e(BASE_URL) ?>/laporan/stok.php">Laporan Stok</a>
      <a class="logout" href="<?= e(BASE_URL) ?>/auth/logout.php">Keluar</a>
    </nav>
  </header>

  <main class="container">
    <div class="header-row">
      <div>
        <h1>Laporan Stok Barang Elektronik</h1>
        <p class="muted">Dicetak / dilihat pada: <?= date('d-m-Y H:i') ?> WIB — Petugas: <?= e((string)($_SESSION['nama'] ?? 'Administrator')) ?></p>
      </div>
      <button class="btn no-print" type="button" onclick="window.print()">Cetak Laporan</button>
    </div>

    <section class="stats">
      <div class="card">
        <div class="card-label">Total Jenis Barang</div>
        <div class="card-val"><?= $summary['total_jenis'] ?></div>
      </div>
      <div class="card">
        <div class="card-label">Total Unit Stok</div>
        <div class="card-val"><?= $summary['total_unit'] ?></div>
      </div>
      <div class="card">
        <div class="card-label">Stok Menipis / Habis</div>
        <div class="card-val warn"><?= $summary['stok_menipis'] ?></div>
      </div>
      <div class="card">
        <div class="card-label">Estimasi Nilai Stok</div>
        <div class="card-val accent">Rp <?= number_format($summary['nilai_stok'], 0, ',', '.') ?></div>
      </div>
    </section>

    <div class="filters no-print">
      <a class="btn <?= $filterStatus === 'all' ? '' : 'btn-secondary' ?>" href="<?= e(BASE_URL) ?>/laporan/stok.php?status=all">Semua Barang</a>
      <a class="btn <?= $filterStatus === 'low' ? '' : 'btn-secondary' ?>" href="<?= e(BASE_URL) ?>/laporan/stok.php?status=low">Stok Menipis / Habis</a>
      <a class="btn <?= $filterStatus === 'ok' ? '' : 'btn-secondary' ?>" href="<?= e(BASE_URL) ?>/laporan/stok.php?status=ok">Stok Aman</a>
    </div>

    <div class="panel">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th>Harga Satuan</th>
            <th>Stok</th>
            <th>Min. Stok</th>
            <th>Subtotal Nilai</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="8" style="text-align:center;padding:20px;color:#94a3b8;">Tidak ada data barang untuk filter ini.</td></tr>
          <?php else: ?>
            <?php foreach ($rows as $r): ?>
              <?php $isLow = (int)$r['stok'] <= (int)$r['stok_minimum']; ?>
              <tr>
                <td><strong><?= e((string)$r['kode_barang']) ?></strong></td>
                <td><?= e((string)$r['nama_barang']) ?></td>
                <td><?= e((string)$r['kategori']) ?></td>
                <td>Rp <?= number_format((float)$r['harga'], 0, ',', '.') ?></td>
                <td><?= (int)$r['stok'] ?> <?= e((string)$r['satuan']) ?></td>
                <td><?= (int)$r['stok_minimum'] ?></td>
                <td>Rp <?= number_format((float)$r['subtotal'], 0, ',', '.') ?></td>
                <td>
                  <?php if ($isLow): ?>
                    <span class="status-low">Menipis / Habis</span>
                  <?php else: ?>
                    <span class="status-ok">Aman</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>