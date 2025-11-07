<?php
require_once '../config.php';
redirectIfNotLoggedIn();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_toko = $_POST['nama_toko'];
    $tema = $_POST['tema'];
    $whatsapp = $_POST['whatsapp'];

    // Handle logo upload
    $logo_path = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['logo']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_filename = 'logo_' . time() . '.' . $ext;
            $upload_path = '../assets/' . $new_filename;

            if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
                $logo_path = $new_filename;
            }
        }
    }

    // Update or insert settings
    $stmt = $pdo->prepare("SELECT id FROM pengaturan LIMIT 1");
    $settings_exist = $stmt->fetch();

    if ($settings_exist) {
        $query = "UPDATE pengaturan SET nama_toko = ?, tema = ?, whatsapp = ?";
        $params = [$nama_toko, $tema, $whatsapp];

        if ($logo_path) {
            $query .= ", logo = ?";
            $params[] = $logo_path;
        }

        $query .= " WHERE id = ?";
        $params[] = $settings_exist['id'];

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
    } else {
        $stmt = $pdo->prepare("INSERT INTO pengaturan (nama_toko, logo, tema, whatsapp) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nama_toko, $logo_path, $tema, $whatsapp]);
    }

    header('Location: pengaturan.php?success=1');
    exit;
}

// Get current settings
$pengaturan = $pdo->query("SELECT * FROM pengaturan LIMIT 1")->fetch();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - TOKO DESA PANSOR LAUK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 bg-dark text-white p-0" style="min-height: 100vh;">
                <div class="p-3">
                    <h5 class="text-center mb-4">
                        <i class="fas fa-store"></i><br>
                        TOKO DESA PANSOR LAUK
                    </h5>
                    <ul class="nav flex-column">
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="../dashboard/dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="../master/barang.php">
                                <i class="fas fa-box"></i> Barang
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="../master/supplier.php">
                                <i class="fas fa-truck"></i> Supplier
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="../master/customer.php">
                                <i class="fas fa-users"></i> Customer
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="../transaksi/penjualan.php">
                                <i class="fas fa-shopping-cart"></i> Penjualan
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="../reports/laporan_penjualan.php">
                                <i class="fas fa-chart-bar"></i> Laporan Penjualan
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="../reports/laporan_stok.php">
                                <i class="fas fa-warehouse"></i> Laporan Stok
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white active" href="pengaturan.php">
                                <i class="fas fa-cog"></i> Pengaturan
                            </a>
                        </li>
                        <li class="nav-item mt-4">
                            <a class="nav-link text-white" href="../login/logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2><i class="fas fa-cog"></i> Pengaturan Toko</h2>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success">Pengaturan berhasil disimpan!</div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5>Informasi Toko</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Toko</label>
                                        <input type="text" class="form-control" name="nama_toko" value="<?php echo $pengaturan['nama_toko'] ?? 'Toko Saya'; ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Logo Toko</label>
                                        <input type="file" class="form-control" name="logo" accept="image/*">
                                        <div class="form-text">Format: JPG, PNG, GIF. Maksimal 2MB</div>
                                        <?php if ($pengaturan['logo']): ?>
                                            <div class="mt-2">
                                                <img src="../assets/<?php echo $pengaturan['logo']; ?>" alt="Logo" style="max-width: 100px; max-height: 100px;">
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Tema</label>
                                        <select class="form-control" name="tema">
                                            <option value="light" <?php echo ($pengaturan['tema'] ?? 'light') == 'light' ? 'selected' : ''; ?>>Terang</option>
                                            <option value="dark" <?php echo ($pengaturan['tema'] ?? 'light') == 'dark' ? 'selected' : ''; ?>>Gelap</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Nomor WhatsApp Penjualan</label>
                                        <input type="text" class="form-control" name="whatsapp" value="<?php echo $pengaturan['whatsapp'] ?? ''; ?>" placeholder="08123456789">
                                        <div class="form-text">Nomor WhatsApp untuk menghubungi bagian penjualan</div>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Simpan Pengaturan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Database & Sistem</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <h6>Status Database</h6>
                                    <p class="text-success"><i class="fas fa-check-circle"></i> Terhubung</p>
                                </div>

                                <div class="mb-3">
                                    <h6>Versi PHP</h6>
                                    <p><?php echo phpversion(); ?></p>
                                </div>

                                <div class="mb-3">
                                    <h6>Server</h6>
                                    <p><?php echo $_SERVER['SERVER_SOFTWARE']; ?></p>
                                </div>

                                <hr>

                                <div class="mb-3">
                                    <h6>Backup Database</h6>
                                    <button class="btn btn-outline-secondary btn-sm" onclick="backupDatabase()">
                                        <i class="fas fa-download"></i> Backup
                                    </button>
                                </div>

                                <div class="mb-3">
                                    <h6>Reset Data</h6>
                                    <button class="btn btn-outline-danger btn-sm" onclick="confirmReset()">
                                        <i class="fas fa-exclamation-triangle"></i> Reset Semua Data
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="card mt-3">
                            <div class="card-header">
                                <h5>User Management</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <h6>Current User</h6>
                                    <p><strong><?php echo $_SESSION['nama']; ?></strong><br>
                                        Role: <?php echo ucfirst($_SESSION['role']); ?></p>
                                </div>

                                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                                    <i class="fas fa-key"></i> Ubah Password
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ubah Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="change_password.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Password Lama</label>
                            <input type="password" class="form-control" name="old_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru</label>
                            <input type="password" class="form-control" name="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Ubah Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function backupDatabase() {
            if (confirm('Apakah Anda ingin membuat backup database?')) {
                window.location.href = 'backup.php';
            }
        }

        function confirmReset() {
            if (confirm('PERINGATAN: Ini akan menghapus semua data! Apakah Anda yakin?')) {
                if (confirm('Data yang dihapus tidak dapat dikembalikan. Lanjutkan?')) {
                    window.location.href = 'reset.php';
                }
            }
        }
    </script>
</body>

</html>