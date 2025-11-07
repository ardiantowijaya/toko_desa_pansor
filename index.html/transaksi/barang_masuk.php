<?php
require_once '../config.php';
redirectIfNotLoggedIn();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $barang_id = $_POST['barang_id'];
    $jumlah = $_POST['jumlah'];
    $harga_beli = $_POST['harga_beli'];
    $supplier_id = $_POST['supplier_id'];
    $keterangan = $_POST['keterangan'];

    try {
        $pdo->beginTransaction();

        // Insert into barang_masuk
        $stmt = $pdo->prepare("INSERT INTO barang_masuk (barang_id, jumlah, harga_beli, supplier_id, keterangan, user_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$barang_id, $jumlah, $harga_beli, $supplier_id, $keterangan, $_SESSION['user_id']]);

        // Update stock in barang table
        $stmt = $pdo->prepare("UPDATE barang SET stok = stok + ?, harga_beli = ? WHERE id = ?");
        $stmt->execute([$jumlah, $harga_beli, $barang_id]);

        $pdo->commit();
        header('Location: barang_masuk.php?success=1');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Get all items for dropdown
$barang = $pdo->query("SELECT * FROM barang ORDER BY nama_barang")->fetchAll();

// Get all suppliers for dropdown
$suppliers = $pdo->query("SELECT * FROM supplier ORDER BY nama_supplier")->fetchAll();

// Get stock in history
$history = $pdo->query("
    SELECT bm.*, b.nama_barang, s.nama_supplier, u.nama as user_nama
    FROM barang_masuk bm
    JOIN barang b ON bm.barang_id = b.id
    LEFT JOIN supplier s ON bm.supplier_id = s.id
    JOIN users u ON bm.user_id = u.id
    ORDER BY bm.tanggal DESC
    LIMIT 50
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Masuk - TOKO DESA PANSOR LAUK</title>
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
                            <a class="nav-link text-white active" href="barang_masuk.php">
                                <i class="fas fa-arrow-down"></i> Barang Masuk
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="barang_keluar.php">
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
                <h2><i class="fas fa-arrow-down"></i> Barang Masuk</h2>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success">Barang masuk berhasil ditambahkan!</div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Tambah Barang Masuk</h5>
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
                                        <label class="form-label">Harga Beli</label>
                                        <input type="number" class="form-control" name="harga_beli" step="0.01" min="0" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Supplier</label>
                                        <select class="form-control" name="supplier_id">
                                            <option value="">Pilih Supplier (Opsional)</option>
                                            <?php foreach ($suppliers as $supplier): ?>
                                                <option value="<?php echo $supplier['id']; ?>"><?php echo $supplier['nama_supplier']; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Keterangan</label>
                                        <textarea class="form-control" name="keterangan" rows="3" placeholder="Keterangan tambahan (opsional)"></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Tambah Barang Masuk
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5>Riwayat Barang Masuk</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Tanggal</th>
                                                <th>Barang</th>
                                                <th>Jumlah</th>
                                                <th>Harga Beli</th>
                                                <th>Supplier</th>
                                                <th>User</th>
                                                <th>Keterangan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($history as $item): ?>
                                                <tr>
                                                    <td><?php echo date('d/m/Y H:i', strtotime($item['tanggal'])); ?></td>
                                                    <td><?php echo $item['nama_barang']; ?></td>
                                                    <td><?php echo $item['jumlah']; ?></td>
                                                    <td>Rp <?php echo number_format($item['harga_beli'], 0, ',', '.'); ?></td>
                                                    <td><?php echo $item['nama_supplier'] ?? '-'; ?></td>
                                                    <td><?php echo $item['user_nama']; ?></td>
                                                    <td><?php echo $item['keterangan'] ?? '-'; ?></td>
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