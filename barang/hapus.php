<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('barang/index.php');
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    redirect_to('barang/index.php');
}

// Cek apakah barang sudah punya riwayat transaksi stok
$stmtCek = $conn->prepare('SELECT COUNT(*) AS total FROM transaksi_stok WHERE barang_id = ?');
$stmtCek->bind_param('i', $id);
$stmtCek->execute();
$rowCek = $stmtCek->get_result()->fetch_assoc();
$stmtCek->close();

if ($rowCek && (int)$rowCek['total'] > 0) {
    redirect_to('barang/index.php?msg=has_mutasi');
}

$stmtDel = $conn->prepare('DELETE FROM barang WHERE id = ?');
$stmtDel->bind_param('i', $id);
$stmtDel->execute();
$stmtDel->close();

redirect_to('barang/index.php?msg=deleted');