<?php
session_start();
require 'config.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$active_page = 'absensi';
$pembina_id = $_SESSION['user_id']; 
$today = date('Y-m-d');
$swal_script = "";

/* ============================================================
    1. PROSES SIMPAN ABSENSI (DIPERBAIKI)
============================================================ */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_absensi'])) {
    
    $nama_input = isset($_POST['nama_siswa']) ? trim($_POST['nama_siswa']) : '';
    $status_input = isset($_POST['status']) ? $_POST['status'] : 'hadir';
    $ket_input = isset($_POST['keterangan']) ? $_POST['keterangan'] : '';
    $kelas_id = isset($_POST['kelas_id']) ? (int)$_POST['kelas_id'] : 0;
    $asrama_id = isset($_POST['asrama_id']) ? (int)$_POST['asrama_id'] : 0;

    $nama_siswa = mysqli_real_escape_string($conn, $nama_input);
    $status     = mysqli_real_escape_string($conn, $status_input);
    $keterangan = mysqli_real_escape_string($conn, $ket_input);

    if (!empty($nama_siswa)) {
        // Cari siswa berdasarkan nama
        $cari_siswa = $conn->query("SELECT id FROM siswa WHERE nama = '$nama_siswa' LIMIT 1");
        
        if ($cari_siswa && $cari_siswa->num_rows > 0) {
            $siswa = $cari_siswa->fetch_assoc();
            $siswa_id = $siswa['id'];
            // Update lokasi terakhir siswa
            $conn->query("UPDATE siswa SET kelas_id = '$kelas_id', asrama_id = '$asrama_id' WHERE id = '$siswa_id'");
        } else {
            // Jika siswa baru, tambahkan ke master siswa
            $conn->query("INSERT INTO siswa (nama, kelas_id, asrama_id, status) VALUES ('$nama_siswa', '$kelas_id', '$asrama_id', 'aktif')");
            $siswa_id = $conn->insert_id; 
        }

        // Cek apakah hari ini sudah diabsen
        $cek_absen = $conn->query("SELECT id FROM absensi WHERE user_id = '$siswa_id' AND tanggal = '$today'");
        
        if ($cek_absen && $cek_absen->num_rows > 0) {
            $swal_script = "Swal.fire('Peringatan', 'Siswa ini sudah diabsen hari ini.', 'warning');";
        } else {
            $query_absen = "INSERT INTO absensi (user_id, tanggal, status, keterangan, pembina_id) 
                            VALUES ('$siswa_id', '$today', '$status', '$keterangan', '$pembina_id')";
            
            if ($conn->query($query_absen)) {
                $swal_script = "Swal.fire({ title: 'Berhasil!', text: '$nama_siswa berhasil diabsen', icon: 'success', timer: 1500, showConfirmButton: false });";
            }
        }
    }
}

/* ============================================================
    2. AMBIL DATA UNTUK FORM & TABEL (DIPERBAIKI)
============================================================ */
// Ambil semua kelas (Pastikan query ini tidak diganggu fetch di atasnya)
$list_kelas = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");
$list_asrama = $conn->query("SELECT * FROM asrama ORDER BY nama_asrama ASC");

// Riwayat presensi hari ini dengan JOIN yang benar
$riwayat_query = "SELECT s.nama, k.nama_kelas, asr.nama_asrama, a.status, a.keterangan 
                  FROM absensi a
                  JOIN siswa s ON a.user_id = s.id
                  LEFT JOIN kelas k ON s.kelas_id = k.id
                  LEFT JOIN asrama asr ON s.asrama_id = asr.id
                  WHERE a.tanggal = '$today'
                  ORDER BY a.id DESC";
$riwayat_presensi = $conn->query($riwayat_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presensi Harian | E-Asrama</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap');
        :root { --primary: #6c63ff; --primary-light: #f0efff; --bg: #f5f7fa; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: #2d3436; }
        .sidebar { width: 280px; height: 100vh; background: white; position: fixed; padding: 30px 20px; box-shadow: 4px 0 15px rgba(0,0,0,0.03); z-index: 100; }
        .main-content { margin-left: 280px; padding: 40px; }
        .nav-link { color: #636e72; padding: 14px 18px; border-radius: 12px; display: flex; align-items: center; gap: 15px; text-decoration: none; font-weight: 600; transition: 0.3s; margin-bottom: 5px; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 8px 15px rgba(108, 99, 255, 0.3); }
        .card { border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.03); background: white; }
        .badge-status { padding: 6px 12px; border-radius: 8px; font-weight: 700; font-size: 0.7rem; text-transform: uppercase; }
        .badge-hadir { background: #d1fae5; color: #059669; }
        .badge-izin { background: #fef3c7; color: #d97706; }
        .badge-sakit { background: #fee2e2; color: #dc2626; }
        .badge-alfa { background: #f3f4f6; color: #4b5563; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="d-flex align-items-center gap-3 mb-5 px-2">
        <div class="bg-primary text-white p-2 rounded-3"><i class="fas fa-layer-group fs-4"></i></div>
        <span class="fw-bold h5 m-0">E-ASRAMA</span>
    </div>
    <nav>
        <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
        <a href="data_penghuni.php" class="nav-link"><i class="fas fa-users"></i> Data Penghuni</a>
        <a href="absensi.php" class="nav-link active"><i class="fas fa-calendar-check"></i> Presensi</a>
        <div class="mt-5 pt-5">
            <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Keluar</a>
        </div>
    </nav>
</aside>

<main class="main-content">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold m-0">Input Presensi Santri</h3>
            <p class="text-muted m-0">Catat kehadiran santri secara real-time</p>
        </div>
        <div class="col-auto">
            <div class="card px-3 py-2 fw-bold text-primary">
                <i class="fas fa-calendar-day me-2"></i> <?= date('d M Y') ?>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card p-4">
                <h5 class="fw-bold mb-4">Form Kehadiran</h5>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama_siswa" list="daftar_siswa" class="form-control" placeholder="Cari/Ketik nama..." required autocomplete="off">
                        <datalist id="daftar_siswa">
                            <?php 
                            $all_siswa = $conn->query("SELECT nama FROM siswa");
                            while($s = $all_siswa->fetch_assoc()) echo "<option value='".htmlspecialchars($s['nama'])."'>";
                            ?>
                        </datalist>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Pilih Kelas</label>
                        <select name="kelas_id" class="form-select" required>
                            <option value="">-- Pilih Kelas (Total: <?= $list_kelas->num_rows ?>) --</option>
                            <?php 
                            // RESET POINTER untuk memastikan semua 14 kelas muncul
                            $list_kelas->data_seek(0); 
                            while($k = $list_kelas->fetch_assoc()): 
                            ?>
                                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Gedung Asrama</label>
                        <select name="asrama_id" class="form-select" required>
                            <option value="">-- Pilih Gedung --</option>
                            <?php 
                            if($list_asrama) {
                                $list_asrama->data_seek(0); 
                                while($as = $list_asrama->fetch_assoc()): 
                                ?>
                                    <option value="<?= $as['id'] ?>"><?= htmlspecialchars($as['nama_asrama']) ?></option>
                                <?php 
                                endwhile; 
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold d-block">Status</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="status" id="h" value="hadir" checked>
                            <label class="btn btn-outline-success" for="h">Hadir</label>
                            
                            <input type="radio" class="btn-check" name="status" id="i" value="izin">
                            <label class="btn btn-outline-warning" for="i">Izin</label>
                            
                            <input type="radio" class="btn-check" name="status" id="s" value="sakit">
                            <label class="btn btn-outline-danger" for="s">Sakit</label>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2"></textarea>
                    </div>

                    <button type="submit" name="simpan_absensi" class="btn btn-primary w-100 py-3">
                        <i class="fas fa-save me-2"></i> Simpan Data
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card overflow-hidden">
                <div class="card-header bg-white p-4 border-0 d-flex justify-content-between">
                    <h5 class="fw-bold m-0">Riwayat Hari Ini</h5>
                    <span class="badge bg-primary-light text-primary fw-bold px-3 py-2"><?= $riwayat_presensi->num_rows ?> Santri</span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Nama Santri</th>
                                <th>Kelas & Gedung</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Opsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($riwayat_presensi->num_rows > 0): ?>
                                <?php while($row = $riwayat_presensi->fetch_assoc()): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($row['nama']) ?></div>
                                        <div class="text-muted x-small" style="font-size: 0.7rem;">Petugas: <?= $_SESSION['nama_lengkap'] ?? 'Admin' ?></div>
                                    </td>
                                    <td>
                                        <div class="small fw-bold text-primary"><?= htmlspecialchars($row['nama_kelas']) ?></div>
                                        <div class="text-muted small"><?= htmlspecialchars($row['nama_asrama']) ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-status badge-<?= $row['status'] ?>"><?= $row['status'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-light border" onclick="viewDetail('<?= addslashes($row['nama']) ?>', '<?= addslashes($row['keterangan']) ?>')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">Belum ada data hari ini.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).ready(function() { <?= $swal_script ?> });

    function viewDetail(nama, ket) {
        Swal.fire({
            title: nama,
            text: ket || 'Tidak ada catatan khusus.',
            icon: 'info',
            confirmButtonColor: '#6c63ff'
        });
    }
</script>
</body>
</html>