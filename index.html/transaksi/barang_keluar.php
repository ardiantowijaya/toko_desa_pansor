<?php
require_once '../config.php';
redirectIfNotLoggedIn();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $barang_id = $_POST['barang_id'];
    $jumlah = $_POST['jumlah'];
    $keterangan = $_POST['keterangan'];

    try {
        $pdo->beginTransaction();

        // Check current stock
        $stmt = $pdo->prepare("SELECT stok FROM barang WHERE id = ?");
        $stmt->execute([$barang_id]);
        $current_stock = $stmt->fetch()['stok'];

        if ($current_stock < $jumlah) {
            throw new Exception("Stok tidak mencukupi. Stok saat ini: $current_stock");
        }

        // Insert into barang_keluar
        $stmt = $pdo->prepare("INSERT INTO barang_keluar (barang_id, jumlah, keterangan, user_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$barang_id, $jumlah, $keterangan, $_SESSION['user_id']]);

        // Update stock in barang table
        $stmt = $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?");
        $stmt->execute([$jumlah, $barang_id]);

        $pdo->commit();
        header('Location: barang_keluar.php?success=1');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Get all items for dropdown
$barang = $pdo->query("SELECT * FROM barang ORDER BY nama_barang")->fetchAll();

// Get stock out history
$history = $pdo->query("
    SELECT bk.*, b.nama_barang, u.nama as user_nama
    FROM barang_keluar bk
    JOIN barang b ON bk.barang_id = b.id
    JOIN users u ON bk.user_id = u.id
    ORDER BY bk.tanggal DESC
    LIMIT 50
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Keluar - TOKO DESA PANSOR LAUK</title>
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
                            <a class="nav-link text-white" href="barang_masuk.php">
                                <i class="fas fa-arrow-down"></i> Barang Masuk
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white active" href="barang_keluar.php">
                                <i class="fas fa-arrow-up"></i> Barang Keluar
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="penjualan.php">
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
                            <a class="nav-link text-white" href="../utils/pengaturan.php">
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
                <h2><i class="fas fa-arrow-up"></i> Barang Keluar</h2>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success">Barang keluar berhasil ditambahkan!</div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Tambah Barang Keluar</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Barang</label>
                                        <select class="form-control" name="barang_id" required>
                                            <option value="">Pilih Barang</option>
                                            <?php foreach ($barang as $item): ?>
                                                <option value="<?php echo $item['id']; ?>"><?php echo $item['nama_barang']; ?> (Stok: <?php echo $item['stok']; ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Jumlah</label>
                                        <input type="number" class="form-control" name="jumlah" min="1" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Keterangan</label>
                                        <textarea class="form-control" name="keterangan" rows="3" placeholder="Alasan barang keluar (rusak, hilang, dll.)" required></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-minus"></i> Keluarkan Barang
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5>Riwayat Barang Keluar</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Tanggal</th>
                                                <th>Barang</th>
                                                <th>Jumlah</th>
                                                <th>Keterangan</th>
                                                <th>User</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($history as $item): ?>
                                                <tr>
                                                    <td><?php echo date('d/m/Y H:i', strtotime($item['tanggal'])); ?></td>
                                                    <td><?php echo $item['nama_barang']; ?></td>
                                                    <td><?php echo $item['jumlah']; ?></td>
                                                    <td><?php echo $item['keterangan']; ?></td>
                                                    <td><?php echo $item['user_nama']; ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>