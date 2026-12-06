<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
wajib_login();

$q = trim((string)($_GET['q'] ?? ''));
$msg = trim((string)($_GET['msg'] ?? ''));
$items = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $conn->prepare(
        'SELECT id, kode_barang, nama_barang, kategori, satuan, harga, stok, stok_minimum
         FROM barang
         WHERE kode_barang LIKE ? OR nama_barang LIKE ? OR kategori LIKE ?
         ORDER BY id DESC'
    );
    $stmt->bind_param('sss', $like, $like, $like);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }
    $stmt->close();
} else {
    $res = $conn->query(
        'SELECT id, kode_barang, nama_barang, kategori, satuan, harga, stok, stok_minimum
         FROM barang
         ORDER BY id DESC'
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $items[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Barang — MyStok Elektronik</title>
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
    .btn { display: inline-block; background: #0284c7; color: #fff; text-decoration: none; padding: 9px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; border: none; cursor: pointer; }
    .btn:hover { background: #0369a1; }
    .btn-secondary { background: #334155; color: #f8fafc; }
    .btn-secondary:hover { background: #475569; }
    .btn-sm { padding: 5px 10px; font-size: 12px; border-radius: 6px; }
    .btn-edit { background: #1d4ed8; color: #fff; text-decoration: none; }
    .btn-edit:hover { background: #1e40af; }
    .btn-del { background: rgba(239, 68, 68, 0.16); color: #fca5a5; border: 1px solid rgba(248, 113, 113, 0.4); }
    .btn-del:hover { background: rgba(239, 68, 68, 0.28); }
    .alert-ok { background: rgba(34, 197, 94, 0.14); border: 1px solid rgba(74, 222, 128, 0.45); color: #86efac; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 14px; }
    .alert-err { background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(248, 113, 113, 0.45); color: #fca5a5; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 14px; }
    .toolbar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
    .toolbar input { flex: 1; min-width: 220px; padding: 9px 12px; border-radius: 8px; border: 1px solid #475569; background: #1e293b; color: #f8fafc; font-size: 14px; }
    .panel { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 16px; overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 11px 12px; border-bottom: 1px solid #334155; white-space: nowrap; }
    th { color: #94a3b8; font-weight: 600; }
    .status-ok { color: #86efac; font-weight: 600; }
    .status-low { color: #fbbf24; font-weight: 700; }
    .aksi-group { display: flex; align-items: center; gap: 6px; }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= e(BASE_URL) ?>/index.php">MyStok Elektronik</a>
    <nav class="nav">
      <a href="<?= e(BASE_URL) ?>/index.php">Dashboard</a>
      <a class="active" href="<?= e(BASE_URL) ?>/barang/index.php">Data Barang</a>
      <a href="<?= e(BASE_URL) ?>/stok/mutasi.php">Mutasi Stok</a>
      <a class="logout" href="<?= e(BASE_URL) ?>/auth/logout.php">Keluar</a>
      <a href="<?= e(BASE_URL) ?>/laporan/stok.php">Laporan Stok</a>
    </nav>
  </header>

  <main class="container">
    <div class="header-row">
      <h1>Data Barang Elektronik</h1>
      <a class="btn" href="<?= e(BASE_URL) ?>/barang/simpan.php">+ Tambah Barang</a>
    </div>

    <?php if ($msg === 'updated'): ?>
      <div class="alert-ok">Data barang berhasil diperbarui.</div>
    <?php elseif ($msg === 'deleted'): ?>
      <div class="alert-ok">Data barang berhasil dihapus.</div>
    <?php elseif ($msg === 'has_mutasi'): ?>
      <div class="alert-err">Barang tidak bisa dihapus karena sudah memiliki riwayat mutasi stok.</div>
    <?php endif; ?>

    <form class="toolbar" method="get" action="">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari kode, nama barang, atau kategori...">
      <button class="btn" type="submit">Cari</button>
      <?php if ($q !== ''): ?>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/barang/index.php">Reset</a>
      <?php endif; ?>
    </form>

    <div class="panel">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th>Harga</th>
            <th>Stok</th>
            <th>Min. Stok</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($items)): ?>
            <tr><td colspan="8" style="color:#94a3b8;text-align:center;padding:20px;">Tidak ada data barang.</td></tr>
          <?php else: ?>
            <?php foreach ($items as $item): ?>
              <?php $isLow = (int)$item['stok'] <= (int)$item['stok_minimum']; ?>
              <tr>
                <td><strong><?= e((string)$item['kode_barang']) ?></strong></td>
                <td><?= e((string)$item['nama_barang']) ?></td>
                <td><?= e((string)$item['kategori']) ?></td>
                <td>Rp <?= number_format((float)$item['harga'], 0, ',', '.') ?></td>
                <td><?= (int)$item['stok'] ?> <?= e((string)$item['satuan']) ?></td>
                <td><?= (int)$item['stok_minimum'] ?></td>
                <td>
                  <?php if ($isLow): ?>
                    <span class="status-low">Menipis</span>
                  <?php else: ?>
                    <span class="status-ok">Aman</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="aksi-group">
                    <a class="btn btn-sm btn-edit" href="<?= e(BASE_URL) ?>/barang/edit.php?id=<?= (int)$item['id'] ?>">Edit</a>
                    <form method="post" action="<?= e(BASE_URL) ?>/barang/hapus.php" onsubmit="return confirm('Yakin hapus barang <?= e(addslashes((string)$item['nama_barang'])) ?>?');">
                      <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                      <button class="btn btn-sm btn-del" type="submit">Hapus</button>
                    </form>
                  </div>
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