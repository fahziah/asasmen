<?php
session_start();
include "config.php";

// 1. Proteksi: Harus login
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

$isAdmin = ($_SESSION['role'] === 'admin');
$active_page = 'admin'; // Untuk indikator menu aktif

/* ============================================================
    LOGIKA CRUD (Hanya untuk ADMIN)
============================================================ */
if ($isAdmin) {
    // Prosedur Simpan & Update
    if (isset($_POST['simpan_user'])) {
        $id_user = $_POST['id_user'];
        $nama    = mysqli_real_escape_string($conn, $_POST['nama']);
        $email   = mysqli_real_escape_string($conn, $_POST['gmail']);
        $role    = $_POST['role'];
        $pass    = $_POST['password'];

        if ($id_user == "") { 
            // Tambah Baru
            $hash = md5($pass); 
            $conn->query("INSERT INTO users (nama, gmail, password, role) VALUES ('$nama', '$email', '$hash', '$role')");
            $_SESSION['msg'] = 'tambah_sukses';
        } else {
            // Update Data
            if (!empty($pass)) {
                $hash = md5($pass);
                $conn->query("UPDATE users SET nama='$nama', gmail='$email', password='$hash', role='$role' WHERE id_user='$id_user'");
            } else {
                $conn->query("UPDATE users SET nama='$nama', gmail='$email', role='$role' WHERE id_user='$id_user'");
            }
            $_SESSION['msg'] = 'edit_sukses';
        }
        header("Location: admin.php");
        exit;
    }

    // Prosedur Hapus
    if (isset($_GET['hapus'])) {
        $id = $_GET['hapus'];
        // Cegah menghapus diri sendiri
        if ($id != $_SESSION['id_user']) {
            $conn->query("DELETE FROM users WHERE id_user='$id'");
            $_SESSION['msg'] = 'hapus_sukses';
        }
        header("Location: admin.php");
        exit;
    }
}

$users_query = $conn->query("SELECT * FROM users ORDER BY role ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User | Gudang Digital</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --sidebar-bg: #0f172a;
            --bg-body: #f1f5f9;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-body); margin: 0; }
        .sidebar { width: 260px; height: 100vh; background: var(--sidebar-bg); position: fixed; padding: 24px; color: white; z-index: 1000; }
        .sidebar-brand { display: flex; align-items: center; gap: 12px; color: white; text-decoration: none; margin-bottom: 40px; }
        .sidebar-brand i { background: var(--primary); padding: 8px; border-radius: 10px; }
        .nav-link { color: #94a3b8; padding: 12px 16px; border-radius: 12px; display: flex; align-items: center; gap: 12px; text-decoration: none; margin-bottom: 8px; }
        .nav-link:hover, .nav-link.active { background: rgba(255, 255, 255, 0.1); color: white; }
        .nav-link.active { background: var(--primary); }
        .main-content { margin-left: 260px; padding: 40px; min-height: 100vh; }
        .form-container { background: white; border-radius: 16px; padding: 30px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        .table thead th { background: #f8fafc; border-bottom: 2px solid #e2e8f0; padding: 15px; }
        .btn-primary { background: var(--primary); border: none; font-weight: 600; }
    </style>
  
</head>
<body>

 <aside class="sidebar">
    <a href="dashboard.php" class="sidebar-brand">
        <h1 class="fas fa-cube"></h1>
        <h3>Gudang Digital</h3>
    </a>
    
    <nav>
        <a href="dashboard.php" class="nav-link <?= ($active_page == 'dashboard') ? 'active' : ''; ?>">
            <i class="fas fa-home"></i> <span>Dashboard</span>
        </a>
        
        <a href="barang.php" class="nav-link <?= ($active_page == 'barang') ? 'active' : ''; ?>">
            <i class="fas fa-box"></i> <span>Data Barang</span>
        </a>
        
        <a href="transaksi_masuk.php" class="nav-link <?= ($active_page == 'transaksi_masuk') ? 'active' : ''; ?>">
            <i class="fas fa-arrow-down"></i> <span>Barang Masuk</span>
        </a>
        
        <a href="transaksi_keluar.php" class="nav-link <?= ($active_page == 'transaksi_keluar') ? 'active' : ''; ?>">
            <i class="fas fa-arrow-up"></i> <span>Barang Keluar</span>
        </a>

        <hr class="sidebar-divider">

        <?php if ($_SESSION['role'] == 'admin') : ?>
            <a href="admin.php" class="nav-link <?= ($active_page == 'admin') ? 'active' : ''; ?>">
                <i class="fas fa-users-cog"></i> <span>Admin & Petugas</span>
            </a>
        <?php else : ?>
            <a href="akun.php" class="nav-link <?= ($active_page == 'akun') ? 'active' : ''; ?>">
                <i class="fas fa-user-circle"></i> <span>Akun Saya</span>
            </a>
        <?php endif; ?>

        <a href="javascript:void(0)" onclick="konfirmasiKeluar()" class="nav-link text-danger mt-5">
    <i class="fas fa-sign-out-alt"></i> <span>Keluar</span>
</a>
    </nav>
</aside>

<main class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold m-0">Manajemen Petugas</h2>
            <p class="text-muted">Kelola hak akses dan akun pengguna sistem.</p>
        </div>
        <?php if ($isAdmin): ?>
            <button class="btn btn-primary px-4 py-2 rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalUser" onclick="resetForm()">
                <i class="fas fa-plus me-2"></i> Tambah User
            </button>
        <?php endif; ?>
    </div>

    <div class="card-custom">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Nama Lengkap</th>
                        <th>Email / Gmail</th>
                        <th>Role Akses</th>
                        <?php if ($isAdmin): ?> <th class="text-end">Aksi</th> <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $users_query->fetch_assoc()): ?>
                    <tr>
                        <td class="fw-semibold"><?= $row['nama'] ?></td>
                        <td class="text-muted"><?= $row['gmail'] ?></td>
                        <td>
                            <span class="badge <?= $row['role'] == 'admin' ? 'bg-primary' : 'bg-secondary' ?> px-3 py-2 rounded-pill">
                                <?= strtoupper($row['role']) ?>
                            </span>
                        </td>
                        <?php if ($isAdmin): ?>
                        <td class="text-end">
                            <button class="btn btn-warning btn-sm text-white rounded-3 me-1" onclick='editUser(<?= json_encode($row) ?>)'>
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if($row['id_user'] != $_SESSION['id_user']): ?>
                                <a href="admin.php?hapus=<?= $row['id_user'] ?>" class="btn btn-danger btn-sm rounded-3 btn-hapus">
                                    <i class="fas fa-trash"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php if ($isAdmin): ?>
<div class="modal fade" id="modalUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow-lg">
            <div class="modal-header p-4 border-0">
                <h5 class="fw-bold m-0" id="modalTitle">Tambah Petugas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 pt-0">
                <input type="hidden" name="id_user" id="id_user">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Nama Lengkap</label>
                    <input type="text" name="nama" id="nama" class="form-control rounded-3" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Gmail</label>
                    <input type="email" name="gmail" id="gmail" class="form-control rounded-3" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Role Akses</label>
                    <select name="role" id="role" class="form-select rounded-3">
                        <option value="petugas">Petugas</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Password</label>
                    <input type="password" name="password" id="password" class="form-control rounded-3">
                    <small class="text-muted" id="passHelp">Kosongkan jika tidak ingin mengubah password saat edit.</small>
                </div>
            </div>
            <div class="modal-footer p-4 border-0">
                <button type="submit" name="simpan_user" class="btn btn-primary w-100 py-2 rounded-3 fw-bold">Simpan Data</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // 1. Reset Form saat Tambah
    function resetForm() {
        $('#modalTitle').text('Tambah Petugas');
        $('#id_user').val('');
        $('#nama').val('');
        $('#gmail').val('');
        $('#role').val('petugas');
        $('#password').attr('required', true);
        $('#passHelp').hide();
    }

    // 2. Isi Form saat Edit
    function editUser(data) {
        $('#modalTitle').text('Edit Petugas');
        $('#id_user').val(data.id_user);
        $('#nama').val(data.nama);
        $('#gmail').val(data.gmail);
        $('#role').val(data.role);
        $('#password').attr('required', false);
        $('#passHelp').show();
        new bootstrap.Modal(document.getElementById('modalUser')).show();
    }

    // 3. Konfirmasi Hapus
    $('.btn-hapus').on('click', function(e) {
        e.preventDefault();
        const link = $(this).attr('href');
        Swal.fire({
            title: 'Hapus User?',
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = link;
            }
        });
    });

    // 4. Pop-up Sukses (Berdasarkan Session PHP)
    $(document).ready(function() {
        <?php if(isset($_SESSION['msg'])): ?>
            let msg = "<?= $_SESSION['msg'] ?>";
            let title = "Berhasil!";
            let text = "";
            let icon = "success";

            if(msg === 'tambah_sukses') text = "User baru berhasil ditambahkan.";
            if(msg === 'edit_sukses') text = "Data user berhasil diperbarui.";
            if(msg === 'hapus_sukses') {
                title = "Terhapus!";
                text = "User telah dihapus dari sistem.";
            }

            Swal.fire({
                icon: icon,
                title: title,
                text: text,
                confirmButtonColor: '#6366f1'
            });
            <?php unset($_SESSION['msg']); ?>
        <?php endif; ?>
    });

    // 5. Konfirmasi Keluar
    function konfirmasiKeluar() {
    Swal.fire({
        title: 'Ingin Keluar?',
        text: " Apakah Anda Yakin Ingin Keluar.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#0f172a', // Warna Navy Sidebar
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Keluar!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            // Mengarahkan ke file logout.php yang sudah dibuat sebelumnya
            window.location.href = 'logout.php';
        }
    })
}
</script>
</body>
</html>