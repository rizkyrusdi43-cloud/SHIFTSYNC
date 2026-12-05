<?php
require_once __DIR__ . '/config/koneksi.php';

$id = $_GET['id'] ?? $_POST['id_jadwal'] ?? '';
if (!ctype_digit((string) $id)) {
    header('Location: index.php');
    exit;
}
$id_jadwal = (int) $id;

$stmtAmbil = $pdo->prepare("SELECT * FROM jadwal_shift WHERE id_jadwal = :id");
$stmtAmbil->execute([':id' => $id_jadwal]);
$data = $stmtAmbil->fetch();

if (!$data) {
    header('Location: index.php');
    exit;
}

$pegawaiList = $pdo->query("SELECT id_pegawai, kode_pegawai, nama_pegawai, posisi FROM pegawai ORDER BY nama_pegawai ASC")->fetchAll();
$jenisShiftList = $pdo->query("SELECT id_shift, nama_shift, jam_mulai, jam_selesai FROM jenis_shift ORDER BY id_shift ASC")->fetchAll();

$errors = [];
$id_pegawai = $_POST['id_pegawai'] ?? $data['id_pegawai'];
$id_shift = $_POST['id_shift'] ?? $data['id_shift'];
$tanggal = $_POST['tanggal'] ?? $data['tanggal'];
$status_jadwal = $_POST['status_jadwal'] ?? $data['status_jadwal'];
$id_pegawai_pengganti = $_POST['id_pegawai_pengganti'] ?? ($data['id_pegawai_pengganti'] ?? '');
$catatan = trim($_POST['catatan'] ?? ($data['catatan'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ctype_digit((string) $id_pegawai)) {
        $errors[] = 'Pilih pegawai yang valid.';
    }
    if (!ctype_digit((string) $id_shift)) {
        $errors[] = 'Pilih jenis shift yang valid.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $errors[] = 'Format tanggal tidak valid.';
    }
    if (!in_array($status_jadwal, ['Terjadwal', 'Tukar Shift', 'Izin', 'Selesai'], true)) {
        $errors[] = 'Status jadwal tidak valid.';
    }

    $penggantiVal = null;
    if ($id_pegawai_pengganti !== '') {
        if (!ctype_digit((string) $id_pegawai_pengganti)) {
            $errors[] = 'Pegawai pengganti tidak valid.';
        } elseif ((int) $id_pegawai_pengganti === (int) $id_pegawai) {
            $errors[] = 'Pegawai pengganti harus berbeda dengan pegawai utama.';
        } else {
            $penggantiVal = (int) $id_pegawai_pengganti;
        }
    }

    if (empty($errors)) {
        $cekBentrok = $pdo->prepare("SELECT COUNT(*) FROM jadwal_shift WHERE id_pegawai = :id_pegawai AND tanggal = :tanggal AND id_shift = :id_shift AND id_jadwal <> :id_jadwal");
        $cekBentrok->execute([
            ':id_pegawai' => (int) $id_pegawai,
            ':tanggal'    => $tanggal,
            ':id_shift'   => (int) $id_shift,
            ':id_jadwal'  => $id_jadwal,
        ]);

        if ((int) $cekBentrok->fetchColumn() > 0) {
            $errors[] = 'Pegawai tersebut sudah memiliki jadwal lain pada tanggal dan shift yang sama.';
        }
    }

    if (empty($errors)) {
        $stmtUpdate = $pdo->prepare("UPDATE jadwal_shift SET id_pegawai = :id_pegawai, id_shift = :id_shift, id_pegawai_pengganti = :id_pegawai_pengganti, tanggal = :tanggal, status_jadwal = :status_jadwal, catatan = :catatan WHERE id_jadwal = :id_jadwal");
        $stmtUpdate->execute([
            ':id_pegawai'           => (int) $id_pegawai,
            ':id_shift'              => (int) $id_shift,
            ':id_pegawai_pengganti' => $penggantiVal,
            ':tanggal'               => $tanggal,
            ':status_jadwal'         => $status_jadwal,
            ':catatan'               => $catatan !== '' ? $catatan : null,
            ':id_jadwal'             => $id_jadwal,
        ]);

        header('Location: index.php?pesan=edit');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Jadwal - ShiftSync</title>
  <style>
    * { box-sizing: border-box; font-family: Arial, sans-serif; }
    body { margin: 0; background: #f4f6f9; color: #1f2937; }
    .navbar { background: #1e3a8a; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
    .navbar a { color: #fff; text-decoration: none; margin-left: 12px; font-size: 14px; }
    .container { max-width: 640px; margin: 24px auto; padding: 0 16px; }
    .box { background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    .form-group { margin-bottom: 14px; }
    label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
    input, select, textarea { width: 100%; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
    .btn { display: inline-block; padding: 9px 16px; border-radius: 6px; text-decoration: none; font-size: 14px; border: none; cursor: pointer; }
    .btn-primary { background: #2563eb; color: #fff; }
    .btn-secondary { background: #e5e7eb; color: #1f2937; }
    .error-box { background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
  </style>
</head>
<body>
  <div class="navbar">
    <div><strong>ShiftSync</strong> — Edit Jadwal Shift</div>
    <div>
      <a href="index.php">Kembali ke Jadwal</a>
      <a href="master.php">Kelola Pegawai &amp; Shift</a>
    </div>
  </div>

  <div class="container">
    <div class="box">
      <h2 style="margin-top:0;">Form Edit Jadwal Shift (#<?= $id_jadwal ?>)</h2>

      <?php if (!empty($errors)): ?>
        <div class="error-box">
          <ul style="margin:0; padding-left:18px;">
            <?php foreach ($errors as $err): ?>
              <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST" action="edit_jadwal.php?id=<?= $id_jadwal ?>">
        <input type="hidden" name="id_jadwal" value="<?= $id_jadwal ?>">

        <div class="form-group">
          <label for="id_pegawai">Pegawai</label>
          <select id="id_pegawai" name="id_pegawai" required>
            <?php foreach ($pegawaiList as $pg): ?>
              <option value="<?= (int) $pg['id_pegawai'] ?>" <?= ((string) $id_pegawai === (string) $pg['id_pegawai']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($pg['kode_pegawai'] . ' - ' . $pg['nama_pegawai'] . ' (' . $pg['posisi'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="id_shift">Jenis Shift</label>
          <select id="id_shift" name="id_shift" required>
            <?php foreach ($jenisShiftList as $sh): ?>
              <option value="<?= (int) $sh['id_shift'] ?>" <?= ((string) $id_shift === (string) $sh['id_shift']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($sh['nama_shift'] . ' (' . substr($sh['jam_mulai'], 0, 5) . ' - ' . substr($sh['jam_selesai'], 0, 5) . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="tanggal">Tanggal</label>
          <input type="date" id="tanggal" name="tanggal" value="<?= htmlspecialchars($tanggal) ?>" required>
        </div>

        <div class="form-group">
          <label for="status_jadwal">Status Jadwal</label>
          <select id="status_jadwal" name="status_jadwal" required>
            <?php foreach (['Terjadwal', 'Tukar Shift', 'Izin', 'Selesai'] as $st): ?>
              <option value="<?= $st ?>" <?= ($status_jadwal === $st) ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="id_pegawai_pengganti">Pegawai Pengganti (Opsional)</label>
          <select id="id_pegawai_pengganti" name="id_pegawai_pengganti">
            <option value="">-- Tidak ada / Belum ditentukan --</option>
            <?php foreach ($pegawaiList as $pg): ?>
              <option value="<?= (int) $pg['id_pegawai'] ?>" <?= ((string) $id_pegawai_pengganti === (string) $pg['id_pegawai']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($pg['nama_pegawai'] . ' (' . $pg['posisi'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="catatan">Catatan</label>
          <textarea id="catatan" name="catatan" rows="3"><?= htmlspecialchars($catatan) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="index.php" class="btn btn-secondary">Batal</a>
      </form>
    </div>
  </div>
</body>
</html>