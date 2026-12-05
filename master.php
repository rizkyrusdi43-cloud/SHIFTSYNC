<?php
require_once __DIR__ . '/config/koneksi.php';

$errors = [];
$pesan = $_GET['pesan'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // 1. Tambah Pegawai
    if ($aksi === 'tambah_pegawai') {
        $kode_pegawai = strtoupper(trim($_POST['kode_pegawai'] ?? ''));
        $nama_pegawai = trim($_POST['nama_pegawai'] ?? '');
        $posisi = trim($_POST['posisi'] ?? '');
        $status_aktif = $_POST['status_aktif'] ?? 'Aktif';

        if ($kode_pegawai === '' || strlen($kode_pegawai) > 20) {
            $errors[] = 'Kode pegawai wajib diisi (maksimal 20 karakter).';
        }
        if ($nama_pegawai === '' || strlen($nama_pegawai) > 100) {
            $errors[] = 'Nama pegawai wajib diisi (maksimal 100 karakter).';
        }
        if ($posisi === '' || strlen($posisi) > 50) {
            $errors[] = 'Posisi pegawai wajib diisi (maksimal 50 karakter).';
        }
        if (!in_array($status_aktif, ['Aktif', 'Nonaktif'], true)) {
            $errors[] = 'Status aktif tidak valid.';
        }

        if (empty($errors)) {
            $cekKode = $pdo->prepare("SELECT COUNT(*) FROM pegawai WHERE kode_pegawai = :kode");
            $cekKode->execute([':kode' => $kode_pegawai]);
            if ((int) $cekKode->fetchColumn() > 0) {
                $errors[] = 'Kode pegawai sudah digunakan.';
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("INSERT INTO pegawai (kode_pegawai, nama_pegawai, posisi, status_aktif) VALUES (:kode, :nama, :posisi, :status)");
            $stmt->execute([
                ':kode'   => $kode_pegawai,
                ':nama'   => $nama_pegawai,
                ':posisi' => $posisi,
                ':status' => $status_aktif,
            ]);
            header('Location: master.php?pesan=pegawai_tambah');
            exit;
        }
    }

    // 2. Ubah Status Pegawai
    if ($aksi === 'toggle_pegawai') {
        $id_pegawai = $_POST['id_pegawai'] ?? '';
        $status_baru = $_POST['status_baru'] ?? '';
        if (ctype_digit((string) $id_pegawai) && in_array($status_baru, ['Aktif', 'Nonaktif'], true)) {
            $stmt = $pdo->prepare("UPDATE pegawai SET status_aktif = :status WHERE id_pegawai = :id");
            $stmt->execute([
                ':status' => $status_baru,
                ':id'     => (int) $id_pegawai,
            ]);
            header('Location: master.php?pesan=pegawai_ubah');
            exit;
        }
    }

    // 3. Hapus Pegawai (jika tidak dipakai di jadwal_shift)
    if ($aksi === 'hapus_pegawai') {
        $id_pegawai = $_POST['id_pegawai'] ?? '';
        if (ctype_digit((string) $id_pegawai)) {
            $cekPakai = $pdo->prepare("SELECT COUNT(*) FROM jadwal_shift WHERE id_pegawai = :id OR id_pegawai_pengganti = :id");
            $cekPakai->execute([':id' => (int) $id_pegawai]);
            if ((int) $cekPakai->fetchColumn() > 0) {
                $errors[] = 'Pegawai tidak bisa dihapus karena sudah tercatat pada jadwal shift.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM pegawai WHERE id_pegawai = :id");
                $stmt->execute([':id' => (int) $id_pegawai]);
                header('Location: master.php?pesan=pegawai_hapus');
                exit;
            }
        }
    }

    // 4. Tambah Jenis Shift
    if ($aksi === 'tambah_shift') {
        $nama_shift = trim($_POST['nama_shift'] ?? '');
        $jam_mulai = trim($_POST['jam_mulai'] ?? '');
        $jam_selesai = trim($_POST['jam_selesai'] ?? '');

        if ($nama_shift === '' || strlen($nama_shift) > 50) {
            $errors[] = 'Nama shift wajib diisi (maksimal 50 karakter).';
        }
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jam_mulai) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jam_selesai)) {
            $errors[] = 'Format jam mulai dan jam selesai tidak valid.';
        }

        if (empty($errors)) {
            $jamMulaiNorm = strlen($jam_mulai) === 5 ? $jam_mulai . ':00' : $jam_mulai;
            $jamSelesaiNorm = strlen($jam_selesai) === 5 ? $jam_selesai . ':00' : $jam_selesai;

            $stmt = $pdo->prepare("INSERT INTO jenis_shift (nama_shift, jam_mulai, jam_selesai) VALUES (:nama, :mulai, :selesai)");
            $stmt->execute([
                ':nama'    => $nama_shift,
                ':mulai'   => $jamMulaiNorm,
                ':selesai' => $jamSelesaiNorm,
            ]);
            header('Location: master.php?pesan=shift_tambah');
            exit;
        }
    }

    // 5. Hapus Jenis Shift (jika tidak dipakai di jadwal_shift)
    if ($aksi === 'hapus_shift') {
        $id_shift = $_POST['id_shift'] ?? '';
        if (ctype_digit((string) $id_shift)) {
            $cekPakai = $pdo->prepare("SELECT COUNT(*) FROM jadwal_shift WHERE id_shift = :id");
            $cekPakai->execute([':id' => (int) $id_shift]);
            if ((int) $cekPakai->fetchColumn() > 0) {
                $errors[] = 'Jenis shift tidak bisa dihapus karena sudah digunakan pada jadwal shift.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM jenis_shift WHERE id_shift = :id");
                $stmt->execute([':id' => (int) $id_shift]);
                header('Location: master.php?pesan=shift_hapus');
                exit;
            }
        }
    }
}

$daftarPegawai = $pdo->query("SELECT * FROM pegawai ORDER BY id_pegawai DESC")->fetchAll();
$daftarShift = $pdo->query("SELECT * FROM jenis_shift ORDER BY id_shift ASC")->fetchAll();

$notifikasi = [
    'pegawai_tambah' => 'Data pegawai baru berhasil ditambahkan.',
    'pegawai_ubah'   => 'Status pegawai berhasil diperbarui.',
    'pegawai_hapus'  => 'Data pegawai berhasil dihapus.',
    'shift_tambah'   => 'Jenis shift baru berhasil ditambahkan.',
    'shift_hapus'    => 'Jenis shift berhasil dihapus.',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Pegawai &amp; Shift - ShiftSync</title>
  <style>
    * { box-sizing: border-box; font-family: Arial, sans-serif; }
    body { margin: 0; background: #f4f6f9; color: #1f2937; }
    .navbar { background: #1e3a8a; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
    .navbar a { color: #fff; text-decoration: none; margin-left: 12px; font-size: 14px; }
    .btn { display: inline-block; padding: 7px 12px; border-radius: 6px; text-decoration: none; font-size: 13px; border: none; cursor: pointer; }
    .btn-primary { background: #2563eb; color: #fff; }
    .btn-success { background: #16a34a; color: #fff; }
    .btn-warning { background: #d97706; color: #fff; }
    .btn-danger { background: #dc2626; color: #fff; }
    .container { max-width: 1120px; margin: 24px auto; padding: 0 16px; }
    .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(460px, 1fr)); gap: 20px; align-items: start; }
    .box { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.08); margin-bottom: 20px; }
    .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin-bottom: 12px; }
    label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px; }
    input, select { width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 14px; }
    th, td { padding: 9px 10px; border-bottom: 1px solid #e5e7eb; text-align: left; }
    th { background: #f9fafb; font-weight: 600; }
    .alert-ok { padding: 12px 16px; border-radius: 6px; background: #dcfce7; color: #166534; margin-bottom: 16px; font-size: 14px; }
    .alert-err { padding: 12px 16px; border-radius: 6px; background: #fee2e2; color: #991b1b; margin-bottom: 16px; font-size: 14px; }
    .badge-aktif { background: #dcfce7; color: #15803d; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
    .badge-non { background: #f3f4f6; color: #4b5563; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
    form.inline { display: inline; }
  </style>
</head>
<body>
  <div class="navbar">
    <div><strong>ShiftSync</strong> — Kelola Data Pegawai &amp; Jenis Shift</div>
    <div>
      <a href="index.php">Jadwal Shift</a>
      <a href="master.php">Kelola Pegawai &amp; Shift</a>
      <a href="tambah_jadwal.php" class="btn btn-success">+ Tambah Jadwal</a>
    </div>
  </div>

  <div class="container">
    <?php if (isset($notifikasi[$pesan])): ?>
      <div class="alert-ok"><?= htmlspecialchars($notifikasi[$pesan]) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div class="alert-err">
        <ul style="margin:0; padding-left:18px;">
          <?php foreach ($errors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="grid-2">
      <!-- Bagian Pegawai -->
      <div class="box">
        <h2 style="margin-top:0;">Data Pegawai</h2>
        <form method="POST" action="master.php">
          <input type="hidden" name="aksi" value="tambah_pegawai">
          <div class="form-row">
            <div>
              <label for="kode_pegawai">Kode Pegawai</label>
              <input type="text" id="kode_pegawai" name="kode_pegawai" placeholder="PGW005" required>
            </div>
            <div>
              <label for="nama_pegawai">Nama Pegawai</label>
              <input type="text" id="nama_pegawai" name="nama_pegawai" placeholder="Rizky Pratama" required>
            </div>
          </div>
          <div class="form-row">
            <div>
              <label for="posisi">Posisi</label>
              <input type="text" id="posisi" name="posisi" placeholder="Kasir / Barista" required>
            </div>
            <div>
              <label for="status_aktif">Status</label>
              <select id="status_aktif" name="status_aktif">
                <option value="Aktif">Aktif</option>
                <option value="Nonaktif">Nonaktif</option>
              </select>
            </div>
          </div>
          <button type="submit" class="btn btn-primary">Tambah Pegawai</button>
        </form>

        <table>
          <thead>
            <tr>
              <th>Kode</th>
              <th>Nama &amp; Posisi</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftarPegawai as $pg): ?>
              <?php $statusLawan = $pg['status_aktif'] === 'Aktif' ? 'Nonaktif' : 'Aktif'; ?>
              <tr>
                <td><?= htmlspecialchars($pg['kode_pegawai']) ?></td>
                <td>
                  <strong><?= htmlspecialchars($pg['nama_pegawai']) ?></strong><br>
                  <small style="color:#6b7280;"><?= htmlspecialchars($pg['posisi']) ?></small>
                </td>
                <td>
                  <span class="<?= $pg['status_aktif'] === 'Aktif' ? 'badge-aktif' : 'badge-non' ?>">
                    <?= htmlspecialchars($pg['status_aktif']) ?>
                  </span>
                </td>
                <td>
                  <form method="POST" action="master.php" class="inline">
                    <input type="hidden" name="aksi" value="toggle_pegawai">
                    <input type="hidden" name="id_pegawai" value="<?= (int) $pg['id_pegawai'] ?>">
                    <input type="hidden" name="status_baru" value="<?= $statusLawan ?>">
                    <button type="submit" class="btn btn-warning">Set <?= $statusLawan ?></button>
                  </form>
                  <form method="POST" action="master.php" class="inline" onsubmit="return confirm('Hapus pegawai ini?')">
                    <input type="hidden" name="aksi" value="hapus_pegawai">
                    <input type="hidden" name="id_pegawai" value="<?= (int) $pg['id_pegawai'] ?>">
                    <button type="submit" class="btn btn-danger">Hapus</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Bagian Jenis Shift -->
      <div class="box">
        <h2 style="margin-top:0;">Data Jenis Shift</h2>
        <form method="POST" action="master.php">
          <input type="hidden" name="aksi" value="tambah_shift">
          <div class="form-row">
            <div>
              <label for="nama_shift">Nama Shift</label>
              <input type="text" id="nama_shift" name="nama_shift" placeholder="Shift Malam" required>
            </div>
            <div>
              <label for="jam_mulai">Jam Mulai</label>
              <input type="time" id="jam_mulai" name="jam_mulai" required>
            </div>
            <div>
              <label for="jam_selesai">Jam Selesai</label>
              <input type="time" id="jam_selesai" name="jam_selesai" required>
            </div>
          </div>
          <button type="submit" class="btn btn-primary">Tambah Jenis Shift</button>
        </form>

        <table>
          <thead>
            <tr>
              <th>Nama Shift</th>
              <th>Jam Operasional</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftarShift as $sh): ?>
              <tr>
                <td><strong><?= htmlspecialchars($sh['nama_shift']) ?></strong></td>
                <td><?= substr($sh['jam_mulai'], 0, 5) ?> - <?= substr($sh['jam_selesai'], 0, 5) ?></td>
                <td>
                  <form method="POST" action="master.php" class="inline" onsubmit="return confirm('Hapus jenis shift ini?')">
                    <input type="hidden" name="aksi" value="hapus_shift">
                    <input type="hidden" name="id_shift" value="<?= (int) $sh['id_shift'] ?>">
                    <button type="submit" class="btn btn-danger">Hapus</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>