<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
wajib_login();

$error = '';
$form = [
    'kode_barang' => '',
    'nama_barang' => '',
    'kategori' => '',
    'satuan' => 'Unit',
    'harga' => '0',
    'stok' => '0',
    'stok_minimum' => '5',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['kode_barang'] = strtoupper(trim((string)($_POST['kode_barang'] ?? '')));
    $form['nama_barang'] = trim((string)($_POST['nama_barang'] ?? ''));
    $form['kategori'] = trim((string)($_POST['kategori'] ?? ''));
    $form['satuan'] = trim((string)($_POST['satuan'] ?? 'Unit'));
    $form['harga'] = trim((string)($_POST['harga'] ?? '0'));
    $form['stok'] = trim((string)($_POST['stok'] ?? '0'));
    $form['stok_minimum'] = trim((string)($_POST['stok_minimum'] ?? '5'));

    $hargaVal = is_numeric($form['harga']) ? (float)$form['harga'] : -1.0;
    $stokVal = filter_var($form['stok'], FILTER_VALIDATE_INT);
    $minStokVal = filter_var($form['stok_minimum'], FILTER_VALIDATE_INT);

    if ($form['kode_barang'] === '' || $form['nama_barang'] === '' || $form['kategori'] === '' || $form['satuan'] === '') {
        $error = 'Kode barang, nama barang, kategori, dan satuan wajib diisi.';
    } elseif ($hargaVal < 0) {
        $error = 'Harga tidak boleh bernilai negatif.';
    } elseif ($stokVal === false || $stokVal < 0) {
        $error = 'Stok awal harus berupa bilangan bulat 0 atau lebih.';
    } elseif ($minStokVal === false || $minStokVal < 0) {
        $error = 'Stok minimum harus berupa bilangan bulat 0 atau lebih.';
    } else {
        try {
            $stmt = $conn->prepare(
                'INSERT INTO barang (kode_barang, nama_barang, kategori, satuan, harga, stok, stok_minimum)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'ssssdii',
                $form['kode_barang'],
                $form['nama_barang'],
                $form['kategori'],
                $form['satuan'],
                $hargaVal,
                $stokVal,
                $minStokVal
            );
            $stmt->execute();
            $stmt->close();

            redirect_to('barang/index.php');
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1062) {
                $error = 'Kode barang sudah terdaftar. Gunakan kode yang berbeda.';
            } else {
                $error = 'Gagal menyimpan barang: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tambah Barang — MyStok Elektronik</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background: #0f172a; color: #e2e8f0; min-height: 100vh; }
    .topbar { background: #1e293b; border-bottom: 1px solid #334155; padding: 14px 24px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .brand { font-weight: 700; font-size: 16px; color: #38bdf8; text-decoration: none; }
    .nav { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .nav a { color: #cbd5e1; text-decoration: none; font-size: 14px; padding: 7px 12px; border-radius: 8px; border: 1px solid transparent; }
    .nav a:hover, .nav a.active { background: #0f172a; border-color: #334155; color: #f8fafc; }
    .nav a.logout { color: #fca5a5; border-color: rgba(248, 113, 113, 0.3); }
    .container { max-width: 640px; margin: 28px auto; padding: 0 20px 40px; }
    h1 { font-size: 22px; color: #f8fafc; margin-bottom: 18px; }
    .panel { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 22px; }
    .alert { background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(248, 113, 113, 0.45); color: #fca5a5; padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
    .field { margin-bottom: 14px; }
    label { display: block; font-size: 13px; color: #cbd5e1; margin-bottom: 6px; }
    input { width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #475569; background: #0f172a; color: #f8fafc; font-size: 14px; }
    input:focus { outline: none; border-color: #38bdf8; }
    .actions { display: flex; gap: 10px; margin-top: 8px; }
    .btn { background: #0284c7; color: #fff; text-decoration: none; padding: 10px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; border: none; cursor: pointer; }
    .btn:hover { background: #0369a1; }
    .btn-secondary { background: #334155; color: #f8fafc; display: inline-flex; align-items: center; }
    .btn-secondary:hover { background: #475569; }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= e(BASE_URL) ?>/index.php">MyStok Elektronik</a>
    <nav class="nav">
      <a href="<?= e(BASE_URL) ?>/index.php">Dashboard</a>
      <a class="active" href="<?= e(BASE_URL) ?>/barang/index.php">Data Barang</a>
      <a href="<?= e(BASE_URL) ?>/stok/mutasi.php">Mutasi Stok</a>
      <a href="<?= e(BASE_URL) ?>/laporan/stok.php">Laporan Stok</a>
      <a class="logout" href="<?= e(BASE_URL) ?>/auth/logout.php">Keluar</a>
    </nav>
  </header>

  <main class="container">
    <h1>Tambah Barang Elektronik</h1>
    <div class="panel">
      <?php if ($error !== ''): ?>
        <div class="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="">
        <div class="grid">
          <div class="field">
            <label for="kode_barang">Kode Barang</label>
            <input type="text" id="kode_barang" name="kode_barang" value="<?= e($form['kode_barang']) ?>" placeholder="Contoh: ELK-004" required>
          </div>
          <div class="field">
            <label for="kategori">Kategori</label>
            <input type="text" id="kategori" name="kategori" value="<?= e($form['kategori']) ?>" placeholder="Contoh: Komponen PC" required>
          </div>
        </div>

        <div class="field">
          <label for="nama_barang">Nama Barang</label>
          <input type="text" id="nama_barang" name="nama_barang" value="<?= e($form['nama_barang']) ?>" placeholder="Contoh: SSD NVMe 1TB" required>
        </div>

        <div class="grid">
          <div class="field">
            <label for="satuan">Satuan</label>
            <input type="text" id="satuan" name="satuan" value="<?= e($form['satuan']) ?>" placeholder="Unit / Pcs" required>
          </div>
          <div class="field">
            <label for="harga">Harga Satuan (Rp)</label>
            <input type="number" step="0.01" min="0" id="harga" name="harga" value="<?= e($form['harga']) ?>" required>
          </div>
        </div>

        <div class="grid">
          <div class="field">
            <label for="stok">Stok Awal</label>
            <input type="number" min="0" id="stok" name="stok" value="<?= e($form['stok']) ?>" required>
          </div>
          <div class="field">
            <label for="stok_minimum">Stok Minimum</label>
            <input type="number" min="0" id="stok_minimum" name="stok_minimum" value="<?= e($form['stok_minimum']) ?>" required>
          </div>
        </div>

        <div class="actions">
          <button class="btn" type="submit">Simpan Barang</button>
          <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/barang/index.php">Batal</a>
        </div>
      </form>
    </div>
  </main>
</body>
</html>