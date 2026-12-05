<?php
require_once __DIR__ . '/config/koneksi.php';

// Ambil parameter filter & pencarian
$q = trim($_GET['q'] ?? '');
$tanggal = trim($_GET['tanggal'] ?? '');
$id_shift = trim($_GET['id_shift'] ?? '');
$status_jadwal = trim($_GET['status_jadwal'] ?? '');

// Ambil daftar jenis shift untuk dropdown filter
$jenisShiftList = $pdo->query("SELECT id_shift, nama_shift, jam_mulai, jam_selesai FROM jenis_shift ORDER BY id_shift ASC")->fetchAll();

// Hitung ringkasan data
$totalJadwal = (int) $pdo->query("SELECT COUNT(*) FROM jadwal_shift")->fetchColumn();
$totalTukarIzin = (int) $pdo->query("SELECT COUNT(*) FROM jadwal_shift WHERE status_jadwal IN ('Tukar Shift', 'Izin')")->fetchColumn();
$totalPegawaiAktif = (int) $pdo->query("SELECT COUNT(*) FROM pegawai WHERE status_aktif = 'Aktif'")->fetchColumn();

// Susun query utama dengan prepared statement
$sql = "SELECT 
            js.id_jadwal,
            js.tanggal,
            js.status_jadwal,
            js.catatan,
            p.nama_pegawai,
            p.posisi,
            js_shift.nama_shift,
            js_shift.jam_mulai,
            js_shift.jam_selesai,
            pg.nama_pegawai AS nama_pengganti
        FROM jadwal_shift js
        INNER JOIN pegawai p ON js.id_pegawai = p.id_pegawai
        INNER JOIN jenis_shift js_shift ON js.id_shift = js_shift.id_shift
        LEFT JOIN pegawai pg ON js.id_pegawai_pengganti = pg.id_pegawai
        WHERE 1=1";

$params = [];

if ($q !== '') {
    $sql .= " AND (p.nama_pegawai LIKE :q OR pg.nama_pegawai LIKE :q OR js.catatan LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if ($tanggal !== '') {
    $sql .= " AND js.tanggal = :tanggal";
    $params[':tanggal'] = $tanggal;
}
if ($id_shift !== '' && ctype_digit($id_shift)) {
    $sql .= " AND js.id_shift = :id_shift";
    $params[':id_shift'] = (int) $id_shift;
}
if ($status_jadwal !== '' && in_array($status_jadwal, ['Terjadwal', 'Tukar Shift', 'Izin', 'Selesai'], true)) {
    $sql .= " AND js.status_jadwal = :status_jadwal";
    $params[':status_jadwal'] = $status_jadwal;
}

$sql .= " ORDER BY js.tanggal DESC, js_shift.jam_mulai ASC, js.id_jadwal DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jadwalList = $stmt->fetchAll();

$pesan = $_GET['pesan'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ShiftSync - Jadwal Shift Pegawai</title>
  <style>
    * { box-sizing: border-box; font-family: Arial, sans-serif; }
    body { margin: 0; background: #f4f6f9; color: #1f2937; }
    .navbar { background: #1e3a8a; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
    .navbar a { color: #fff; text-decoration: none; margin-left: 12px; font-size: 14px; }
    .btn { display: inline-block; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-size: 14px; border: none; cursor: pointer; }
    .btn-primary { background: #2563eb; color: #fff; }
    .btn-success { background: #16a34a; color: #fff; }
    .btn-warning { background: #d97706; color: #fff; padding: 5px 10px; font-size: 12px; }
    .btn-danger { background: #dc2626; color: #fff; padding: 5px 10px; font-size: 12px; }
    .btn-secondary { background: #e5e7eb; color: #1f2937; }
    .container { max-width: 1120px; margin: 24px auto; padding: 0 16px; }
    .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 20px; }
    .card { background: #fff; padding: 18px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    .card small { color: #6b7280; display: block; margin-bottom: 6px; }
    .card strong { font-size: 26px; color: #111827; }
    .box { background: #fff; padding: 18px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.08); margin-bottom: 20px; }
    .filter-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; align-items: end; }
    .filter-form label { display: block; font-size: 12px; margin-bottom: 4px; color: #374151; }
    .filter-form input, .filter-form select { width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th, td { padding: 10px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; }
    th { background: #f9fafb; font-weight: 600; }
    .badge { padding: 4px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .b-terjadwal { background: #dbeafe; color: #1d4ed8; }
    .b-tukar { background: #fef3c7; color: #b45309; }
    .b-izin { background: #fee2e2; color: #b91c1c; }
    .b-selesai { background: #dcfce7; color: #15803d; }
    .alert { padding: 12px 16px; border-radius: 6px; background: #dcfce7; color: #166534; margin-bottom: 16px; }
  </style>
</head>
<body>
  <div class="navbar">
    <div><strong>ShiftSync</strong> — Manajemen Jadwal & Tukar Shift</div>
    <div>
      <a href="index.php">Jadwal Shift</a>
      <a href="master.php">Kelola Pegawai & Shift</a>
      <a href="tambah_jadwal.php" class="btn btn-success">+ Tambah Jadwal</a>
    </div>
  </div>

  <div class="container">
    <?php if ($pesan === 'tambah'): ?>
      <div class="alert">Data jadwal shift berhasil ditambahkan.</div>
    <?php elseif ($pesan === 'edit'): ?>
      <div class="alert">Data jadwal shift berhasil diperbarui.</div>
    <?php elseif ($pesan === 'hapus'): ?>
      <div class="alert">Data jadwal shift berhasil dihapus.</div>
    <?php endif; ?>

    <div class="cards">
      <div class="card">
        <small>Total Jadwal Tercatat</small>
        <strong><?= $totalJadwal ?></strong>
      </div>
      <div class="card">
        <small>Tukar Shift & Izin</small>
        <strong><?= $totalTukarIzin ?></strong>
      </div>
      <div class="card">
        <small>Pegawai Aktif</small>
        <strong><?= $totalPegawaiAktif ?></strong>
      </div>
    </div>

    <div class="box">
      <form method="GET" action="index.php" class="filter-form">
        <div>
          <label for="q">Cari Pegawai / Catatan</label>
          <input type="text" id="q" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Contoh: Nadia atau kasir">
        </div>
        <div>
          <label for="tanggal">Tanggal</label>
          <input type="date" id="tanggal" name="tanggal" value="<?= htmlspecialchars($tanggal) ?>">
        </div>
        <div>
          <label for="id_shift">Jenis Shift</label>
          <select id="id_shift" name="id_shift">
            <option value="">Semua Shift</option>
            <?php foreach ($jenisShiftList as $sh): ?>
              <option value="<?= (int) $sh['id_shift'] ?>" <?= ($id_shift === (string) $sh['id_shift']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($sh['nama_shift']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="status_jadwal">Status</label>
          <select id="status_jadwal" name="status_jadwal">
            <option value="">Semua Status</option>
            <?php foreach (['Terjadwal', 'Tukar Shift', 'Izin', 'Selesai'] as $st): ?>
              <option value="<?= $st ?>" <?= ($status_jadwal === $st) ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <button type="submit" class="btn btn-primary">Filter</button>
          <a href="index.php" class="btn btn-secondary">Reset</a>
        </div>
      </form>
    </div>

    <div class="box">
      <table>
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Pegawai</th>
            <th>Jenis Shift</th>
            <th>Pengganti</th>
            <th>Status</th>
            <th>Catatan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($jadwalList)): ?>
            <tr>
              <td colspan="7" style="text-align:center; color:#6b7280;">Belum ada data jadwal sesuai filter.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($jadwalList as $row): ?>
              <?php
                $badgeClass = match ($row['status_jadwal']) {
                    'Tukar Shift' => 'b-tukar',
                    'Izin'        => 'b-izin',
                    'Selesai'     => 'b-selesai',
                    default       => 'b-terjadwal',
                };
              ?>
              <tr>
                <td><?= htmlspecialchars($row['tanggal']) ?></td>
                <td>
                  <strong><?= htmlspecialchars($row['nama_pegawai']) ?></strong><br>
                  <small style="color:#6b7280;"><?= htmlspecialchars($row['posisi']) ?></small>
                </td>
                <td>
                  <?= htmlspecialchars($row['nama_shift']) ?><br>
                  <small style="color:#6b7280;"><?= substr($row['jam_mulai'], 0, 5) ?> - <?= substr($row['jam_selesai'], 0, 5) ?></small>
                </td>
                <td><?= htmlspecialchars($row['nama_pengganti'] ?? '-') ?></td>
                <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($row['status_jadwal']) ?></span></td>
                <td><?= htmlspecialchars($row['catatan'] ?? '-') ?></td>
                <td>
                  <a href="edit_jadwal.php?id=<?= (int) $row['id_jadwal'] ?>" class="btn btn-warning">Edit</a>
                  <a href="hapus_jadwal.php?id=<?= (int) $row['id_jadwal'] ?>" class="btn btn-danger" onclick="return confirm('Yakin ingin menghapus jadwal ini?')">Hapus</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>