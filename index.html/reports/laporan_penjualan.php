<?php
require_once '../config.php';
redirectIfNotLoggedIn();

// Handle filters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$metode_pembayaran = $_GET['metode_pembayaran'] ?? '';

// Build query
$query = "
    SELECT p.*, c.nama as customer_nama, u.nama as user_nama,
           COUNT(dp.id) as jumlah_item
    FROM penjualan p
    LEFT JOIN customer c ON p.customer_id = c.id
    LEFT JOIN users u ON p.user_id = u.id
    LEFT JOIN detail_penjualan dp ON p.id = dp.penjualan_id
    WHERE DATE(p.tanggal) BETWEEN ? AND ?
";
$params = [$start_date, $end_date];

if ($metode_pembayaran) {
    $query .= " AND p.metode_pembayaran = ?";
    $params[] = $metode_pembayaran;
}

$query .= " GROUP BY p.id ORDER BY p.tanggal DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$laporan = $stmt->fetchAll();

// Calculate totals
$total_penjualan = count($laporan);
$total_pemasukan = array_sum(array_column($laporan, 'total_bayar'));
$total_diskon = array_sum(array_column($laporan, 'diskon'));
$total_pajak = array_sum(array_column($laporan, 'pajak'));

// Get payment method stats
$payment_stats = [];
foreach ($laporan as $item) {
    $method = $item['metode_pembayaran'];
    if (!isset($payment_stats[$method])) {
        $payment_stats[$method] = 0;
    }
    $payment_stats[$method] += $item['total_bayar'];
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - TOKO DESA PANSOR LAUK</title>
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
                            <a class="nav-link text-white active" href="laporan_penjualan.php">
                                <i class="fas fa-chart-bar"></i> Laporan Penjualan
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="laporan_stok.php">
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
                    <h2><i class="fas fa-chart-bar"></i> Laporan Penjualan</h2>
                    <button onclick="window.print()" class="btn btn-primary no-print">
                        <i class="fas fa-print"></i> Cetak Laporan
                    </button>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Akhir</label>
                                <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Metode Pembayaran</label>
                                <select class="form-control" name="metode_pembayaran">
                                    <option value="">Semua</option>
                                    <option value="cash" <?php echo $metode_pembayaran == 'cash' ? 'selected' : ''; ?>>Cash</option>
                                    <option value="transfer" <?php echo $metode_pembayaran == 'transfer' ? 'selected' : ''; ?>>Transfer</option>
                                    <option value="e-wallet" <?php echo $metode_pembayaran == 'e-wallet' ? 'selected' : ''; ?>>E-Wallet</option>
                                    <option value="qris" <?php echo $metode_pembayaran == 'qris' ? 'selected' : ''; ?>>QRIS</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Summary Stats -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <h5 class="card-title">Total Transaksi</h5>
                                <h3><?php echo $total_penjualan; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <h5 class="card-title">Total Pemasukan</h5>
                                <h3>Rp <?php echo number_format($total_pemasukan, 0, ',', '.'); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <h5 class="card-title">Total Diskon</h5>
                                <h3>Rp <?php echo number_format($total_diskon, 0, ',', '.'); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <h5 class="card-title">Total Pajak</h5>
                                <h3>Rp <?php echo number_format($total_pajak, 0, ',', '.'); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Method Chart -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Pembayaran per Metode</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="paymentChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Detail Metode Pembayaran</h5>
                            </div>
                            <div class="card-body">
                                <ul class="list-group">
                                    <?php foreach ($payment_stats as $method => $amount): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <?php echo ucfirst($method); ?>
                                            <span class="badge bg-primary rounded-pill">Rp <?php echo number_format($amount, 0, ',', '.'); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sales Table -->
                <div class="card">
                    <div class="card-header">
                        <h5>Detail Transaksi</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Tanggal</th>
                                        <th>Customer</th>
                                        <th>Kasir</th>
                                        <th>Item</th>
                                        <th>Subtotal</th>
                                        <th>Diskon</th>
                                        <th>Pajak</th>
                                        <th>Total</th>
                                        <th>Metode</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($laporan as $item): ?>
                                        <tr>
                                            <td><?php echo $item['id']; ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($item['tanggal'])); ?></td>
                                            <td><?php echo $item['customer_nama'] ?? '-'; ?></td>
                                            <td><?php echo $item['user_nama']; ?></td>
                                            <td><?php echo $item['jumlah_item']; ?></td>
                                            <td>Rp <?php echo number_format($item['total'], 0, ',', '.'); ?></td>
                                            <td>Rp <?php echo number_format($item['diskon'], 0, ',', '.'); ?></td>
                                            <td>Rp <?php echo number_format($item['pajak'], 0, ',', '.'); ?></td>
                                            <td>Rp <?php echo number_format($item['total_bayar'], 0, ',', '.'); ?></td>
                                            <td><?php echo ucfirst($item['metode_pembayaran']); ?></td>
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
        const ctx = document.getElementById('paymentChart').getContext('2d');
        const paymentChart = new Chart(ctx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_map('ucfirst', array_keys($payment_stats))); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_values($payment_stats)); ?>,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.8)',
                        'rgba(54, 162, 235, 0.8)',
                        'rgba(255, 205, 86, 0.8)',
                        'rgba(75, 192, 192, 0.8)'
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