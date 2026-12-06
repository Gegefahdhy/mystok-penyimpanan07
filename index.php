<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
wajib_login();

$summary = [
    'total_jenis' => 0,
    'total_unit' => 0,
    'stok_menipis' => 0,
];

$resSummary = $conn->query(
    'SELECT
        COUNT(*) AS total_jenis,
        COALESCE(SUM(stok), 0) AS total_unit,
        COALESCE(SUM(CASE WHEN stok <= stok_minimum THEN 1 ELSE 0 END), 0) AS stok_menipis
     FROM barang'
);
if ($resSummary && ($row = $resSummary->fetch_assoc())) {
    $summary['total_jenis'] = (int)$row['total_jenis'];
    $summary['total_unit'] = (int)$row['total_unit'];
    $summary['stok_menipis'] = (int)$row['stok_menipis'];
}

$recentMutasi = [];
$resMutasi = $conn->query(
    'SELECT
        ts.id,
        ts.jenis,
        ts.jumlah,
        ts.catatan,
        ts.tanggal_transaksi,
        b.kode_barang,
        b.nama_barang,
        b.satuan,
        u.nama AS nama_user
     FROM transaksi_stok ts
     INNER JOIN barang b ON b.id = ts.barang_id
     LEFT JOIN users u ON u.id = ts.user_id
     ORDER BY ts.tanggal_transaksi DESC, ts.id DESC
     LIMIT 5'
);
if ($resMutasi) {
    while ($m = $resMutasi->fetch_assoc()) {
        $recentMutasi[] = $m;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — MyStok Elektronik</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
      background: #0f172a;
      color: #e2e8f0;
      min-height: 100vh;
    }
    .topbar {
      background: #1e293b;
      border-bottom: 1px solid #334155;
      padding: 14px 24px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .brand {
      font-weight: 700;
      font-size: 16px;
      color: #38bdf8;
      text-decoration: none;
    }
    .nav {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
    }
    .nav a {
      color: #cbd5e1;
      text-decoration: none;
      font-size: 14px;
      padding: 7px 12px;
      border-radius: 8px;
      border: 1px solid transparent;
    }
    .nav a:hover, .nav a.active {
      background: #0f172a;
      border-color: #334155;
      color: #f8fafc;
    }
    .nav a.logout {
      color: #fca5a5;
      border-color: rgba(248, 113, 113, 0.3);
    }
    .nav a.logout:hover {
      background: rgba(239, 68, 68, 0.15);
    }
    .container {
      max-width: 1080px;
      margin: 28px auto;
      padding: 0 20px 40px;
    }
    .header-row {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      margin-bottom: 22px;
    }
    h1 { font-size: 22px; color: #f8fafc; }
    .muted { color: #94a3b8; font-size: 13px; margin-top: 4px; }
    .btn {
      display: inline-block;
      background: #0284c7;
      color: #fff;
      text-decoration: none;
      padding: 9px 14px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
    }
    .btn:hover { background: #0369a1; }
    .stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 16px;
      margin-bottom: 26px;
    }
    .card {
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 12px;
      padding: 18px;
    }
    .card-label { font-size: 12px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; }
    .card-val { font-size: 28px; font-weight: 700; color: #f8fafc; margin-top: 6px; }
    .card-val.warn { color: #fbbf24; }
    .panel {
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 12px;
      padding: 20px;
    }
    .panel h2 { font-size: 16px; margin-bottom: 14px; color: #f8fafc; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #334155; }
    th { color: #94a3b8; font-weight: 600; }
    .badge {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 600;
    }
    .badge-masuk { background: rgba(34, 197, 94, 0.16); color: #86efac; }
    .badge-keluar { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= e(BASE_URL) ?>/index.php">MyStok Elektronik</a>
    <nav class="nav">
      <a class="active" href="<?= e(BASE_URL) ?>/index.php">Dashboard</a>
      <a href="<?= e(BASE_URL) ?>/barang/index.php">Data Barang</a>
      <a href="<?= e(BASE_URL) ?>/stok/mutasi.php">Mutasi Stok</a>
      <a href="<?= e(BASE_URL) ?>/laporan/stok.php">Laporan Stok</a>
      <a class="logout" href="<?= e(BASE_URL) ?>/auth/logout.php">Keluar (<?= e((string)($_SESSION['username'] ?? '')) ?>)</a>
    </nav>
  </header>

  <main class="container">
    <div class="header-row">
      <div>
        <h1>Dashboard Inventaris</h1>
        <p class="muted">Halo, <?= e((string)($_SESSION['nama'] ?? 'Admin')) ?> (<?= e((string)($_SESSION['role'] ?? 'admin')) ?>)</p>
      </div>
      <a class="btn" href="<?= e(BASE_URL) ?>/barang/simpan.php">+ Tambah Barang</a>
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
    </section>

    <section class="panel">
      <h2>5 Mutasi Stok Terakhir</h2>
      <?php if (empty($recentMutasi)): ?>
        <p class="muted">Belum ada transaksi mutasi stok.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Barang</th>
              <th>Jenis</th>
              <th>Jumlah</th>
              <th>Catatan</th>
              <th>Petugas</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentMutasi as $m): ?>
              <tr>
                <td><?= e((string)$m['tanggal_transaksi']) ?></td>
                <td><strong><?= e((string)$m['kode_barang']) ?></strong> — <?= e((string)$m['nama_barang']) ?></td>
                <td>
                  <?php if ($m['jenis'] === 'masuk'): ?>
                    <span class="badge badge-masuk">Masuk</span>
                  <?php else: ?>
                    <span class="badge badge-keluar">Keluar</span>
                  <?php endif; ?>
                </td>
                <td><?= (int)$m['jumlah'] ?> <?= e((string)$m['satuan']) ?></td>
                <td><?= e((string)($m['catatan'] ?? '-')) ?></td>
                <td><?= e((string)($m['nama_user'] ?? '-')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>