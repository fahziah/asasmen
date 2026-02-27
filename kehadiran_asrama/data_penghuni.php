<?php
session_start();
require 'config.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$active_page = 'data_penghuni';
$swal_script = ""; 

/* =======================
    PROSES TAMBAH SISWA
======================= */
if (isset($_POST['tambah_siswa'])) {
    $nama      = mysqli_real_escape_string($conn, $_POST['nama']);
    $kelas_id  = (int)$_POST['kelas_id'];
    $asrama_id = (int)$_POST['asrama_id'];
    $status    = 'aktif';

    $insert = $conn->query("INSERT INTO siswa (nama, kelas_id, asrama_id, status) 
                            VALUES ('$nama', '$kelas_id', '$asrama_id', '$status')");
    
    if ($insert) {
        $swal_script = "Swal.fire({ title: 'Berhasil!', text: 'Siswa baru ditambahkan', icon: 'success', timer: 1500, showConfirmButton: false });";
    }
}

/* =======================
    PROSES EDIT SISWA
======================= */
if (isset($_POST['ubah_siswa'])) {
    $id        = (int)$_POST['id'];
    $nama      = mysqli_real_escape_string($conn, $_POST['nama']);
    $kelas_id  = (int)$_POST['kelas_id'];
    $asrama_id = (int)$_POST['asrama_id'];

    $update = $conn->query("UPDATE siswa SET nama='$nama', kelas_id='$kelas_id', asrama_id='$asrama_id' WHERE id=$id");
    
    if ($update) {
        $swal_script = "Swal.fire({ title: 'Berhasil!', text: 'Data diperbarui', icon: 'success', timer: 1500, showConfirmButton: false }).then(() => { window.location='data_penghuni.php'; });";
    }
}

$list_kelas  = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");
$list_asrama = $conn->query("SELECT * FROM asrama ORDER BY nama_asrama ASC");

$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $edit_data = $conn->query("SELECT * FROM siswa WHERE id=$id")->fetch_assoc();
}

$data = $conn->query("SELECT s.*, k.nama_kelas, a.nama_asrama 
                      FROM siswa s 
                      LEFT JOIN kelas k ON s.kelas_id = k.id 
                      LEFT JOIN asrama a ON s.asrama_id = a.id 
                      ORDER BY s.nama ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penghuni | E-Asrama</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap');
        
        :root { --primary: #6c63ff; --primary-light: #f0efff; --bg: #f8f9fa; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: #2d3436; }
        
        /* Sidebar Styles (Sama dengan Absensi) */
        .sidebar { width: 280px; height: 100vh; background: white; position: fixed; padding: 30px 20px; box-shadow: 4px 0 15px rgba(0,0,0,0.03); z-index: 100; }
        .nav-link { color: #636e72; padding: 14px 18px; border-radius: 12px; display: flex; align-items: center; gap: 15px; text-decoration: none; font-weight: 600; transition: 0.3s; margin-bottom: 5px; }
        .nav-link:hover { background: var(--primary-light); color: var(--primary); }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 8px 15px rgba(108, 99, 255, 0.3); }
        
        /* Layout */
        .main-content { margin-left: 280px; padding: 40px; }
        .card { border-radius: 24px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.04); background: white; }
        
        /* Table Styles */
        .table thead th { background: #f8f9fa; border: none; padding: 18px; color: #636e72; text-transform: uppercase; font-size: 0.7rem; letter-spacing: 1px; }
        .table tbody td { padding: 18px; vertical-align: middle; border-bottom: 1px solid #f1f2f6; }
        
        /* Form & Buttons */
        .form-control, .form-select { border-radius: 12px; padding: 12px 15px; border: 1px solid #dfe6e9; }
        .btn-primary { background: var(--primary); border: none; border-radius: 12px; padding: 10px 20px; font-weight: 700; transition: 0.3s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(108,99,255,0.3); }
        .badge-kamar { background: var(--primary-light); color: var(--primary); font-weight: 700; border-radius: 8px; padding: 6px 12px; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="d-flex align-items-center gap-3 mb-5 px-2">
        <div class="bg-primary text-white p-2 rounded-3">
            <i class="fas fa-layer-group fs-4"></i>
        </div>
        <span class="fw-bold h5 m-0">E-ASRAMA</span>
    </div>
    <nav>
        <a href="dashboard.php" class="nav-link"><i class="fas fa-grid-2"></i> Dashboard</a>
        <a href="data_penghuni.php" class="nav-link active"><i class="fas fa-users"></i> Data Penghuni</a>
        <a href="absensi.php" class="nav-link"><i class="fas fa-calendar-check"></i> Presensi</a>
        <div class="mt-5 pt-5">
            <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Keluar</a>
        </div>
    </nav>
</aside>

<main class="main-content">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h3 class="fw-bold m-0">Data Penghuni</h3>
            <p class="text-muted m-0">Total santri terdaftar: <span class="text-primary fw-bold"><?= $data->num_rows ?></span></p>
        </div>
        <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="fas fa-user-plus me-2"></i> Tambah Santri
        </button>
    </div>

    <?php if($edit_data): ?>
    <div class="card p-4 mb-4" style="border-left: 5px solid var(--primary);">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold m-0 text-primary">Edit Informasi Santri</h5>
            <a href="data_penghuni.php" class="text-muted text-decoration-none small"><i class="fas fa-times"></i> Tutup</a>
        </div>
        <form method="POST">
            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="small fw-bold text-muted">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control mt-1" value="<?= htmlspecialchars($edit_data['nama']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold text-muted">Kamar/Kelas</label>
                    <select name="kelas_id" class="form-select mt-1">
                        <?php $list_kelas->data_seek(0); while($k = $list_kelas->fetch_assoc()): ?>
                            <option value="<?= $k['id'] ?>" <?= $k['id']==$edit_data['kelas_id']?'selected':'' ?>><?= $k['nama_kelas'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold text-muted">Gedung Asrama</label>
                    <select name="asrama_id" class="form-select mt-1">
                        <?php $list_asrama->data_seek(0); while($a = $list_asrama->fetch_assoc()): ?>
                            <option value="<?= $a['id'] ?>" <?= $a['id']==$edit_data['asrama_id']?'selected':'' ?>><?= $a['nama_asrama'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button name="ubah_siswa" class="btn btn-primary w-100">Update</button>
                </div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">No</th>
                        <th>Nama Santri</th>
                        <th>Kamar / Kelas</th>
                        <th>Gedung Asrama</th>
                        <th class="text-center">Opsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no=1; while($row = $data->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 text-muted small"><?= $no++ ?></td>
                        <td>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($row['nama']) ?></div>
                            <div class="text-muted" style="font-size: 0.75rem;">Status: <span class="text-success">Aktif</span></div>
                        </td>
                        <td><span class="badge-kamar"><?= htmlspecialchars($row['nama_kelas']) ?></span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="bg-light p-1 px-2 rounded-2"><i class="fas fa-building text-muted small"></i></div>
                                <span class="small fw-semibold"><?= htmlspecialchars($row['nama_asrama']) ?></span>
                            </div>
                        </td>
                        <td class="text-center">
                            <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold">
                                <i class="fas fa-pen-nib me-1"></i> Edit
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius: 28px;">
            <div class="modal-header border-0 p-4 pb-0">
                <h5 class="fw-bold">Tambah Penghuni Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Penempatan Kamar</label>
                        <select name="kelas_id" class="form-select" required>
                            <option value="">-- Pilih Kamar --</option>
                            <?php $list_kelas->data_seek(0); while($k = $list_kelas->fetch_assoc()): ?>
                                <option value="<?= $k['id'] ?>"><?= $k['nama_kelas'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Gedung Asrama</label>
                        <select name="asrama_id" class="form-select" required>
                            <option value="">-- Pilih Gedung --</option>
                            <?php $list_asrama->data_seek(0); while($a = $list_asrama->fetch_assoc()): ?>
                                <option value="<?= $a['id'] ?>"><?= $a['nama_asrama'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button type="submit" name="tambah_siswa" class="btn btn-primary w-100 py-3">
                        Simpan Data Santri
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script> $(document).ready(function() { <?= $swal_script ?> }); </script>
</body>
</html>