<?php
require_once '../config.php';
redirectIfNotLoggedIn();

// Get stock report
$query = "
    SELECT b.*, k.nama_kategori, s.nama_supplier,
           CASE
               WHEN b.stok = 0 THEN 'Habis'
               WHEN b.stok <= 5 THEN 'Menipis'
               ELSE 'Tersedia'
           END as status_stok
    FROM barang b
    LEFT JOIN kategori k ON b.kategori_id = k.id
    LEFT JOIN supplier s ON b.supplier_id = s.id
    ORDER BY b.stok ASC, b.nama_barang ASC
";
$barang = $pdo->query($query)->fetchAll();

// Calculate stats
$total_barang = count($barang);
$barang_habis = count(array_filter($barang, fn($b) => $b['stok'] == 0));
$barang_menipis = count(array_filter($barang, fn($b) => $b['stok'] > 0 && $b['stok'] <= 5));
$total_nilai_stok = array_sum(array_map(fn($b) => $b['harga_beli'] * $b['stok'], $barang));

// Get top selling items
$top_selling = $pdo->query("
    SELECT b.nama_barang, SUM(dp.jumlah) as total_terjual
    FROM detail_penjualan dp
    JOIN barang b ON dp.barang_id = b.id
    JOIN penjualan p ON dp.penjualan_id = p.id
    WHERE DATE(p.tanggal) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY b.id
    ORDER BY total_terjual DESC
    LIMIT 10
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Stok - TOKO DESA PANSOR LAUK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                            <a class="nav-link text-white" href="laporan_penjualan.php">
                                <i class="fas fa-chart-bar"></i> Laporan Penjualan
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white active" href="laporan_stok.php">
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-boxes"></i> Laporan Stok Barang</h2>
                    <button onclick="window.print()" class="btn btn-primary no-print">
                        <i class="fas fa-print"></i> Cetak Laporan
                    </button>
                </div>

                <!-- Summary Stats -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <h5 class="card-title">Total Barang</h5>
                                <h3><?php echo $total_barang; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-danger">
                            <div class="card-body">
                                <h5 class="card-title">Barang Habis</h5>
                                <h3><?php echo $barang_habis; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <h5 class="card-title">Stok Menipis (≤5)</h5>
                                <h3><?php echo $barang_menipis; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <h5 class="card-title">Nilai Stok</h5>
                                <h3>Rp <?php echo number_format($total_nilai_stok, 0, ',', '.'); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stock Status Chart -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Status Stok</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="stockChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Barang Terlaris (30 Hari)</h5>
                            </div>
                            <div class="card-body">
                                <ul class="list-group">
                                    <?php foreach ($top_selling as $item): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <?php echo $item['nama_barang']; ?>
                                            <span class="badge bg-primary rounded-pill"><?php echo $item['total_terjual']; ?> terjual</span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stock Table -->
                <div class="card">
                    <div class="card-header">
                        <h5>Detail Stok Barang</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama Barang</th>
                                        <th>Kategori</th>
                                        <th>Supplier</th>
                                        <th>Harga Beli</th>
                                        <th>Harga Jual</th>
                                        <th>Stok</th>
                                        <th>Status</th>
                                        <th>Nilai Stok</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($barang as $item): ?>
                                        <tr class="<?php echo $item['status_stok'] == 'Habis' ? 'table-danger' : ($item['status_stok'] == 'Menipis' ? 'table-warning' : ''); ?>">
                                            <td><?php echo $item['id']; ?></td>
                                            <td><?php echo $item['nama_barang']; ?></td>
                                            <td><?php echo $item['nama_kategori'] ?? '-'; ?></td>
                                            <td><?php echo $item['nama_supplier'] ?? '-'; ?></td>
                                            <td>Rp <?php echo number_format($item['harga_beli'], 0, ',', '.'); ?></td>
                                            <td>Rp <?php echo number_format($item['harga_jual'], 0, ',', '.'); ?></td>
                                            <td><?php echo $item['stok']; ?></td>
                                            <td>
                                                <span class="badge <?php echo $item['status_stok'] == 'Habis' ? 'bg-danger' : ($item['status_stok'] == 'Menipis' ? 'bg-warning' : 'bg-success'); ?>">
                                                    <?php echo $item['status_stok']; ?>
                                                </span>
                                            </td>
                                            <td>Rp <?php echo number_format($item['harga_beli'] * $item['stok'], 0, ',', '.'); ?></td>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const ctx = document.getElementById('stockChart').getContext('2d');
        const stockChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Tersedia', 'Menipis', 'Habis'],
                datasets: [{
                    data: [
                        <?php echo $total_barang - $barang_menipis - $barang_habis; ?>,
                        <?php echo $barang_menipis; ?>,
                        <?php echo $barang_habis; ?>
                    ],
                    backgroundColor: [
                        'rgba(40, 167, 69, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(220, 53, 69, 0.8)'
                    ]
                }]
            },
            options: {
                responsive: true
            }
        });
    </script>
</body>

</html>