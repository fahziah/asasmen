<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$today = date('Y-m-d');

// Data Stats
$total_penghuni = $conn->query("SELECT COUNT(*) as total FROM siswa")->fetch_assoc()['total'];
$total_sakit = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE tanggal = '$today' AND status_absen = 'sakit'")->fetch_assoc()['total'];
$total_izin = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE tanggal = '$today' AND status_absen = 'izin'")->fetch_assoc()['total'];

// Query Recent dengan Join yang lebih rapi
$query_recent = "SELECT s.nama, k.nama_kelas, asr.nama_asrama, a.status_absen, a.keterangan, a.id as absen_id
                 FROM absensi a 
                 JOIN siswa s ON a.siswa_id = s.id 
                 JOIN kelas k ON s.kelas_id = k.id 
                 JOIN asrama asr ON s.asrama_id = asr.id
                 WHERE a.tanggal = '$today' 
                 ORDER BY a.id DESC LIMIT 5";
$recent_data = $conn->query($query_recent);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | E-Asrama 2.0</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root { 
            --primary: #10b981; 
            --primary-soft: #ecfdf5;
            --dark-slate: #1e293b;
            --bg-light: #f8fafc;
        } 
        
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: var(--bg-light); 
            color: var(--dark-slate); 
            overflow-x: hidden;
        }

        /* Sidebar Glassmorphism */
        .sidebar { 
            width: 280px; height: 100vh; background: white; position: fixed; 
            padding: 40px 24px; border-right: 1px solid #e2e8f0; 
        }

        .sidebar .nav-link { 
            color: #64748b; padding: 14px 18px; border-radius: 16px; 
            margin-bottom: 8px; font-weight: 600; display: flex; align-items: center; 
            gap: 15px; transition: 0.3s all ease;
        }

        .sidebar .nav-link:hover { background: var(--primary-soft); color: var(--primary); }
        .sidebar .nav-link.active { 
            background: var(--primary); color: white; 
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.2); 
        }

        /* Content Area */
        .main-content { margin-left: 280px; padding: 50px; }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--dark-slate) 0%, #334155 100%);
            border-radius: 30px; padding: 40px; color: white; margin-bottom: 40px;
            position: relative; overflow: hidden;
        }
        .welcome-banner::after {
            content: ''; position: absolute; right: -50px; top: -50px;
            width: 200px; height: 200px; background: rgba(16, 185, 129, 0.1);
            border-radius: 50%;
        }

        /* Stat Cards */
        .stat-card { 
            border: none; border-radius: 24px; padding: 30px; 
            background: white; transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02), 0 2px 4px -1px rgba(0,0,0,0.01);
            height: 100%;
        }
        .stat-card:hover { transform: translateY(-10px); box-shadow: 0 20px 25px -5px rgba(0,0,0,0.05); }
        
        .icon-shape {
            width: 60px; height: 60px; border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; margin-bottom: 20px;
        }

        /* Table Design */
        .table-container { 
            background: white; border-radius: 30px; padding: 35px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
        }
        .table thead th { 
            border: none; color: #94a3b8; font-size: 0.75rem; 
            text-transform: uppercase; letter-spacing: 1px; padding: 20px;
        }
        .table tbody td { padding: 20px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }

        /* Badges */
        .status-pill {
            padding: 6px 16px; border-radius: 12px; font-weight: 700; font-size: 0.7rem;
            text-transform: uppercase; display: inline-block;
        }
        .pill-sakit { background: #fee2e2; color: #ef4444; }
        .pill-izin { background: #fef9c3; color: #ca8a04; }
        
        .asrama-tag {
            background: #f1f5f9; color: #475569; padding: 4px 12px;
            border-radius: 8px; font-size: 0.75rem; font-weight: 600;
        }
    </style>
</head>
<body>

<aside class="sidebar shadow-sm">
    <div class="mb-5 px-3">
        <div class="d-flex align-items-center gap-3">
            <div class="p-2 rounded-4 bg-primary shadow-sm text-white">
                <i class="fas fa-mosque fa-lg"></i>
            </div>
            <div>
                <h5 class="fw-800 m-0" style="letter-spacing: -0.5px; color: var(--dark-slate);">E-ASRAMA</h5>
                <span class="badge bg-primary-soft text-primary p-0" style="font-size: 10px;">VERSION 2.0</span>
            </div>
        </div>
    </div>
    
    <nav class="nav flex-column">
        <a href="dashboard.php" class="nav-link active"><i class="fas fa-grid-2"></i> Dashboard</a>
        <a href="data_penghuni.php" class="nav-link"><i class="fas fa-user-group"></i> Data Santri</a>
        <a href="absensi.php" class="nav-link"><i class="fas fa-calendar-check"></i> Presensi</a>
        <a href="logout.php" class="nav-link text-danger mt-auto" style="margin-top: 150px !important;"><i class="fas fa-power-off"></i> Keluar</a>
    </nav>
</aside>

<main class="main-content">
    <div class="welcome-banner shadow-sm">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="fw-800 mb-2">Selamat Datang,  👋</h2>
                <p class="opacity-75 mb-0">Hari ini adalah <strong><?= date('l, d F Y') ?></strong>. Pantau kondisi santri dengan satu klik.</p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="absensi.php" class="btn btn-light btn-lg rounded-4 fw-bold text-primary px-4">
                    <i class="fas fa-plus me-2"></i>Input Absensi
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="icon-shape" style="background: #e0f2fe; color: #0ea5e9;"><i class="fas fa-users"></i></div>
                <h6 class="text-muted fw-bold small mb-1">PENGHUNI AKTIF</h6>
                <h2 class="fw-800 m-0"><?= $total_penghuni ?> <small class="fs-6 fw-normal text-muted">Jiwa</small></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card border-bottom border-danger border-4">
                <div class="icon-shape" style="background: #fee2e2; color: #ef4444;"><i class="fas fa-stethoscopes"></i></div>
                <h6 class="text-muted fw-bold small mb-1">SANTRI SAKIT</h6>
                <h2 class="fw-800 m-0"><?= $total_sakit ?> <small class="fs-6 fw-normal text-muted">Orang</small></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card border-bottom border-warning border-4">
                <div class="icon-shape" style="background: #fef9c3; color: #ca8a04;"><i class="fas fa-paper-plane"></i></div>
                <h6 class="text-muted fw-bold small mb-1">SANTRI IZIN</h6>
                <h2 class="fw-800 m-0"><?= $total_izin ?> <small class="fs-6 fw-normal text-muted">Orang</small></h2>
            </div>
        </div>
    </div>

    <div class="table-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h5 class="fw-800 m-0">Laporan Kehadiran Terbaru</h5>
                <p class="text-muted small m-0">Data yang masuk dalam 24 jam terakhir</p>
            </div>
            <button class="btn btn-outline-secondary btn-sm rounded-3 fw-bold">Lihat Semua</button>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Santri</th>
                        <th>Lokasi Asrama</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th class="text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($recent_data->num_rows > 0): ?>
                        <?php while($row = $recent_data->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-primary-soft text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px; font-size: 12px;">
                                        <?= strtoupper(substr($row['nama'], 0, 2)) ?>
                                    </div>
                                    <span class="fw-bold"><?= htmlspecialchars($row['nama']) ?></span>
                                </div>
                            </td>
                            <td><span class="asrama-tag"><i class="fas fa-building me-1"></i> <?= htmlspecialchars($row['nama_asrama']) ?></span></td>
                            <td><span class="fw-semibold text-muted small"><?= htmlspecialchars($row['nama_kelas']) ?></span></td>
                            <td>
                                <span class="status-pill <?= $row['status_absen'] == 'sakit' ? 'pill-sakit' : 'pill-izin' ?>">
                                    <i class="fas fa-circle me-1" style="font-size: 6px;"></i> <?= $row['status_absen'] ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-dark rounded-3 px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalDash<?= $row['absen_id'] ?>">
                                    Detail
                                </button>
                            </td>
                        </tr>

                        <div class="modal fade" id="modalDash<?= $row['absen_id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 overflow-hidden shadow-lg" style="border-radius: 30px;">
                                    <div class="modal-header border-0 p-4 pb-0">
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-5 pt-2">
                                        <div class="text-center mb-4">
                                            <div class="bg-primary-soft d-inline-block p-4 rounded-circle mb-3">
                                                <i class="fas fa-user-graduate fa-3x text-primary"></i>
                                            </div>
                                            <h4 class="fw-800 mb-1"><?= htmlspecialchars($row['nama']) ?></h4>
                                            <p class="text-muted small"><?= htmlspecialchars($row['nama_asrama']) ?> • Kelas <?= htmlspecialchars($row['nama_kelas']) ?></p>
                                        </div>

                                        <div class="p-4 bg-light rounded-4 mb-4">
                                            <div class="row text-center">
                                                <div class="col-6 border-end">
                                                    <small class="text-muted d-block mb-1">STATUS</small>
                                                    <span class="fw-bold text-uppercase <?= $row['status_absen'] == 'sakit' ? 'text-danger' : 'text-warning' ?>"><?= $row['status_absen'] ?></span>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted d-block mb-1">TANGGAL</small>
                                                    <span class="fw-bold"><?= date('d M Y') ?></span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-4 text-center">
                                            <small class="text-muted d-block mb-2 fw-bold">ALASAN / KETERANGAN</small>
                                            <p class="text-dark italic" style="font-style: italic;">"<?= htmlspecialchars($row['keterangan']) ?: 'Tidak ada catatan tambahan.' ?>"</p>
                                        </div>

                                        <button type="button" class="btn btn-primary w-100 py-3 rounded-4 fw-bold shadow" data-bs-dismiss="modal">Selesai Membaca</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted small">Belum ada laporan absen hari ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>