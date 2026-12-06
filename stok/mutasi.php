<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
wajib_login();

$error = '';
$success = '';

$form = [
    'barang_id' => '',
    'jenis' => 'masuk',
    'jumlah' => '1',
    'catatan' => '',
];

$filterJenis = trim((string)($_GET['jenis'] ?? 'all'));
if (!in_array($filterJenis, ['all', 'masuk', 'keluar'], true)) {
    $filterJenis = 'all';
}
$filterQ = trim((string)($_GET['q'] ?? ''));

// Ambil daftar barang untuk dropdown
$barangList = [];
$resBarang = $conn->query('SELECT id, kode_barang, nama_barang, satuan, stok FROM barang ORDER BY nama_barang ASC');
if ($resBarang) {
    while ($b = $resBarang->fetch_assoc()) {
        $barangList[] = $b;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['barang_id'] = trim((string)($_POST['barang_id'] ?? ''));
    $form['jenis'] = trim((string)($_POST['jenis'] ?? 'masuk'));
    $form['jumlah'] = trim((string)($_POST['jumlah'] ?? '0'));
    $form['catatan'] = trim((string)($_POST['catatan'] ?? ''));

    $barangId = filter_var($form['barang_id'], FILTER_VALIDATE_INT);
    $jumlah = filter_var($form['jumlah'], FILTER_VALIDATE_INT);
    $jenisValid = in_array($form['jenis'], ['masuk', 'keluar'], true);
    $userId = (int)($_SESSION['user_id'] ?? 0);

    if ($barangId === false || $barangId <= 0) {
        $error = 'Pilih barang terlebih dahulu.';
    } elseif (!$jenisValid) {
        $error = 'Jenis mutasi harus Masuk atau Keluar.';
    } elseif ($jumlah === false || $jumlah <= 0) {
        $error = 'Jumlah mutasi harus berupa angka bulat lebih dari 0.';
    } else {
        $conn->begin_transaction();
        try {
            $stmtCek = $conn->prepare('SELECT id, nama_barang, satuan, stok FROM barang WHERE id = ? FOR UPDATE');
            $stmtCek->bind_param('i', $barangId);
            $stmtCek->execute();
            $barang = $stmtCek->get_result()->fetch_assoc();
            $stmtCek->close();

            if (!$barang) {
                throw new RuntimeException('Data barang tidak ditemukan.');
            }

            $stokSekarang = (int)$barang['stok'];
            if ($form['jenis'] === 'keluar' && $jumlah > $stokSekarang) {
                throw new RuntimeException(
                    'Stok tidak mencukupi. Stok ' . $barang['nama_barang'] . ' saat ini: ' . $stokSekarang . ' ' . $barang['satuan'] . '.'
                );
            }

            $stokBaru = ($form['jenis'] === 'masuk')
                ? ($stokSekarang + $jumlah)
                : ($stokSekarang - $jumlah);

            $stmtUpd = $conn->prepare('UPDATE barang SET stok = ? WHERE id = ?');
            $stmtUpd->bind_param('ii', $stokBaru, $barangId);
            $stmtUpd->execute();
            $stmtUpd->close();

            $catatanVal = ($form['catatan'] !== '') ? $form['catatan'] : null;
            $stmtIns = $conn->prepare(
                'INSERT INTO transaksi_stok (barang_id, user_id, jenis, jumlah, catatan, tanggal_transaksi)
                 VALUES (?, ?, ?, ?, ?, NOW())'
            );
            $stmtIns->bind_param('iisis', $barangId, $userId, $form['jenis'], $jumlah, $catatanVal);
            $stmtIns->execute();
            $stmtIns->close();

            $conn->commit();

            $success = 'Mutasi stok ' . ($form['jenis'] === 'masuk' ? 'masuk' : 'keluar') . ' (' . $jumlah . ' ' . $barang['satuan'] . ') berhasil disimpan. Stok baru: ' . $stokBaru . '.';
            $form['jumlah'] = '1';
            $form['catatan'] = '';

            // Refresh daftar barang agar angka stok terbaru tampil di dropdown
            $barangList = [];
            $resBarang = $conn->query('SELECT id, kode_barang, nama_barang, satuan, stok FROM barang ORDER BY nama_barang ASC');
            if ($resBarang) {
                while ($b = $resBarang->fetch_assoc()) {
                    $barangList[] = $b;
                }
            }
        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Susun kondisi filter riwayat mutasi
$whereSql = [];
$types = '';
$params = [];

if ($filterJenis !== 'all') {
    $whereSql[] = 'ts.jenis = ?';
    $types .= 's';
    $params[] = $filterJenis;
}

if ($filterQ !== '') {
    $whereSql[] = '(b.kode_barang LIKE ? OR b.nama_barang LIKE ? OR COALESCE(ts.catatan, \'\') LIKE ?)';
    $types .= 'sss';
    $like = '%' . $filterQ . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$whereClause = empty($whereSql) ? '' : (' WHERE ' . implode(' AND ', $whereSql));

$rekap = [
    'total_transaksi' => 0,
    'total_masuk' => 0,
    'total_keluar' => 0,
];

$sqlRekap = 'SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(CASE WHEN ts.jenis = \'masuk\' THEN ts.jumlah ELSE 0 END), 0) AS total_masuk,
        COALESCE(SUM(CASE WHEN ts.jenis = \'keluar\' THEN ts.jumlah ELSE 0 END), 0) AS total_keluar
     FROM transaksi_stok ts
     INNER JOIN barang b ON b.id = ts.barang_id' . $whereClause;

$stmtRekap = $conn->prepare($sqlRekap);
if ($types !== '') {
    $stmtRekap->bind_param($types, ...$params);
}
$stmtRekap->execute();
$rowRekap = $stmtRekap->get_result()->fetch_assoc();
$stmtRekap->close();
if ($rowRekap) {
    $rekap['total_transaksi'] = (int)$rowRekap['total_transaksi'];
    $rekap['total_masuk'] = (int)$rowRekap['total_masuk'];
    $rekap['total_keluar'] = (int)$rowRekap['total_keluar'];
}

$riwayat = [];
$sqlRiwayat = 'SELECT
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
     LEFT JOIN users u ON u.id = ts.user_id'
    . $whereClause
    . ' ORDER BY ts.tanggal_transaksi DESC, ts.id DESC LIMIT 50';

$stmtRiwayat = $conn->prepare($sqlRiwayat);
if ($types !== '') {
    $stmtRiwayat->bind_param($types, ...$params);
}
$stmtRiwayat->execute();
$resRiwayat = $stmtRiwayat->get_result();
while ($r = $resRiwayat->fetch_assoc()) {
    $riwayat[] = $r;
}
$stmtRiwayat->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mutasi Stok — MyStok Elektronik</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background: #0f172a; color: #e2e8f0; min-height: 100vh; }
    .topbar { background: #1e293b; border-bottom: 1px solid #334155; padding: 14px 24px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .brand { font-weight: 700; font-size: 16px; color: #38bdf8; text-decoration: none; }
    .nav { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .nav a { color: #cbd5e1; text-decoration: none; font-size: 14px; padding: 7px 12px; border-radius: 8px; border: 1px solid transparent; }
    .nav a:hover, .nav a.active { background: #0f172a; border-color: #334155; color: #f8fafc; }
    .nav a.logout { color: #fca5a5; border-color: rgba(248, 113, 113, 0.3); }
    .container { max-width: 1160px; margin: 28px auto; padding: 0 20px 40px; }
    h1 { font-size: 22px; color: #f8fafc; margin-bottom: 18px; }
    .layout { display: grid; grid-template-columns: minmax(300px, 360px) 1fr; gap: 20px; align-items: start; }
    @media (max-width: 900px) { .layout { grid-template-columns: 1fr; } }
    .panel { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 20px; }
    .panel h2 { font-size: 16px; color: #f8fafc; margin-bottom: 14px; }
    .alert-err { background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(248, 113, 113, 0.45); color: #fca5a5; padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 14px; }
    .alert-ok { background: rgba(34, 197, 94, 0.14); border: 1px solid rgba(74, 222, 128, 0.45); color: #86efac; padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 14px; }
    .field { margin-bottom: 14px; }
    label { display: block; font-size: 13px; color: #cbd5e1; margin-bottom: 6px; }
    select, input { width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #475569; background: #0f172a; color: #f8fafc; font-size: 14px; }
    select:focus, input:focus { outline: none; border-color: #38bdf8; }
    .btn { display: inline-block; background: #0284c7; color: #fff; text-decoration: none; padding: 9px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; border: none; cursor: pointer; }
    .btn:hover { background: #0369a1; }
    .btn-block { width: 100%; font-size: 14px; padding: 10px 16px; }
    .btn-secondary { background: #334155; color: #f8fafc; }
    .btn-secondary:hover { background: #475569; }
    .rekap-bar { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 14px; }
    .rekap-box { background: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 10px 12px; }
    .rekap-lbl { font-size: 11px; color: #94a3b8; text-transform: uppercase; }
    .rekap-val { font-size: 18px; font-weight: 700; margin-top: 2px; color: #f8fafc; }
    .rekap-val.in { color: #86efac; }
    .rekap-val.out { color: #fca5a5; }
    .filter-form { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .filter-form select { width: auto; min-width: 140px; padding: 8px 10px; font-size: 13px; }
    .filter-form input { flex: 1; min-width: 180px; padding: 8px 12px; font-size: 13px; }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #334155; white-space: nowrap; }
    th { color: #94a3b8; font-weight: 600; }
    .badge { display: inline-block; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
    .badge-masuk { background: rgba(34, 197, 94, 0.16); color: #86efac; }
    .badge-keluar { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }
    .muted { color: #94a3b8; font-size: 13px; }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= e(BASE_URL) ?>/index.php">MyStok Elektronik</a>
    <nav class="nav">
      <a href="<?= e(BASE_URL) ?>/index.php">Dashboard</a>
      <a href="<?= e(BASE_URL) ?>/barang/index.php">Data Barang</a>
      <a class="active" href="<?= e(BASE_URL) ?>/stok/mutasi.php">Mutasi Stok</a>
      <a href="<?= e(BASE_URL) ?>/laporan/stok.php">Laporan Stok</a>
      <a class="logout" href="<?= e(BASE_URL) ?>/auth/logout.php">Keluar</a>
    </nav>
  </header>

  <main class="container">
    <h1>Mutasi Stok Barang</h1>

    <div class="layout">
      <section class="panel">
        <h2>Catat Transaksi</h2>

        <?php if ($error !== ''): ?>
          <div class="alert-err"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
          <div class="alert-ok"><?= e($success) ?></div>
        <?php endif; ?>

        <form method="post" action="">
          <div class="field">
            <label for="barang_id">Pilih Barang</label>
            <select id="barang_id" name="barang_id" required>
              <option value="">-- Pilih Barang --</option>
              <?php foreach ($barangList as $b): ?>
                <option value="<?= (int)$b['id'] ?>" <?= ((string)$b['id'] === $form['barang_id']) ? 'selected' : '' ?>>
                  <?= e((string)$b['kode_barang']) ?> — <?= e((string)$b['nama_barang']) ?> (Stok: <?= (int)$b['stok'] ?> <?= e((string)$b['satuan']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="jenis">Jenis Mutasi</label>
            <select id="jenis" name="jenis" required>
              <option value="masuk" <?= $form['jenis'] === 'masuk' ? 'selected' : '' ?>>Stok Masuk (+)</option>
              <option value="keluar" <?= $form['jenis'] === 'keluar' ? 'selected' : '' ?>>Stok Keluar (-)</option>
            </select>
          </div>

          <div class="field">
            <label for="jumlah">Jumlah</label>
            <input type="number" min="1" id="jumlah" name="jumlah" value="<?= e($form['jumlah']) ?>" required>
          </div>

          <div class="field">
            <label for="catatan">Catatan (Opsional)</label>
            <input type="text" id="catatan" name="catatan" value="<?= e($form['catatan']) ?>" placeholder="Contoh: Restock supplier / Penjualan">
          </div>

          <button class="btn btn-block" type="submit">Simpan Mutasi</button>
        </form>
      </section>

      <section class="panel">
        <h2>Riwayat Mutasi Stok</h2>

        <div class="rekap-bar">
          <div class="rekap-box">
            <div class="rekap-lbl">Jumlah Transaksi</div>
            <div class="rekap-val"><?= $rekap['total_transaksi'] ?></div>
          </div>
          <div class="rekap-box">
            <div class="rekap-lbl">Total Unit Masuk</div>
            <div class="rekap-val in">+<?= $rekap['total_masuk'] ?></div>
          </div>
          <div class="rekap-box">
            <div class="rekap-lbl">Total Unit Keluar</div>
            <div class="rekap-val out">-<?= $rekap['total_keluar'] ?></div>
          </div>
        </div>

        <form class="filter-form" method="get" action="">
          <select name="jenis" aria-label="Filter jenis mutasi">
            <option value="all" <?= $filterJenis === 'all' ? 'selected' : '' ?>>Semua Jenis</option>
            <option value="masuk" <?= $filterJenis === 'masuk' ? 'selected' : '' ?>>Masuk</option>
            <option value="keluar" <?= $filterJenis === 'keluar' ? 'selected' : '' ?>>Keluar</option>
          </select>
          <input type="text" name="q" value="<?= e($filterQ) ?>" placeholder="Cari kode, nama barang, atau catatan...">
          <button class="btn" type="submit">Filter</button>
          <?php if ($filterJenis !== 'all' || $filterQ !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/stok/mutasi.php">Reset</a>
          <?php endif; ?>
        </form>

        <?php if (empty($riwayat)): ?>
          <p class="muted">Tidak ada transaksi mutasi stok yang cocok.</p>
        <?php else: ?>
          <div class="table-wrap">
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
                <?php foreach ($riwayat as $r): ?>
                  <tr>
                    <td><?= e((string)$r['tanggal_transaksi']) ?></td>
                    <td><strong><?= e((string)$r['kode_barang']) ?></strong> — <?= e((string)$r['nama_barang']) ?></td>
                    <td>
                      <?php if ($r['jenis'] === 'masuk'): ?>
                        <span class="badge badge-masuk">Masuk</span>
                      <?php else: ?>
                        <span class="badge badge-keluar">Keluar</span>
                      <?php endif; ?>
                    </td>
                    <td><?= (int)$r['jumlah'] ?> <?= e((string)$r['satuan']) ?></td>
                    <td><?= e((string)($r['catatan'] ?? '-')) ?></td>
                    <td><?= e((string)($r['nama_user'] ?? '-')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>
</body>
</html>