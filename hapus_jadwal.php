<?php
require_once __DIR__ . '/config/koneksi.php';

$id = $_GET['id'] ?? '';
if (ctype_digit((string) $id)) {
    $stmt = $pdo->prepare("DELETE FROM jadwal_shift WHERE id_jadwal = :id");
    $stmt->execute([':id' => (int) $id]);
}

header('Location: index.php?pesan=hapus');
exit;