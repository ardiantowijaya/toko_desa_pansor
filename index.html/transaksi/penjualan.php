<?php
require_once '../config.php';
redirectIfNotLoggedIn();

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_to_cart'])) {
        $barang_id = $_POST['barang_id'];
        $jumlah = (int)$_POST['jumlah'];

        // Get item details
        $stmt = $pdo->prepare("SELECT * FROM barang WHERE id = ?");
        $stmt->execute([$barang_id]);
        $item = $stmt->fetch();

        if ($item && $jumlah > 0 && $item['stok'] >= $jumlah) {
            $cart_key = $barang_id;
            if (isset($_SESSION['cart'][$cart_key])) {
                $_SESSION['cart'][$cart_key]['jumlah'] += $jumlah;
            } else {
                $_SESSION['cart'][$cart_key] = [
                    'id' => $item['id'],
                    'nama' => $item['nama_barang'],
                    'harga' => $item['harga_jual'],
                    'jumlah' => $jumlah,
                    'subtotal' => $item['harga_jual'] * $jumlah
                ];
            }
        }
    } elseif (isset($_POST['update_cart'])) {
        $barang_id = $_POST['barang_id'];
        $jumlah = (int)$_POST['jumlah'];
        $harga = (float)$_POST['harga'];

        if ($jumlah <= 0) {
            unset($_SESSION['cart'][$barang_id]);
        } else {
            $stmt = $pdo->prepare("SELECT stok FROM barang WHERE id = ?");
            $stmt->execute([$barang_id]);
            $stok = $stmt->fetch()['stok'];

            if ($jumlah <= $stok && $harga > 0) {
                $_SESSION['cart'][$barang_id]['jumlah'] = $jumlah;
                $_SESSION['cart'][$barang_id]['harga'] = $harga;
                $_SESSION['cart'][$barang_id]['subtotal'] = $harga * $jumlah;
            }
        }
    } elseif (isset($_POST['remove_from_cart'])) {
        $barang_id = $_POST['barang_id'];
        unset($_SESSION['cart'][$barang_id]);
    } elseif (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
    } elseif (isset($_POST['checkout'])) {
        // Process checkout
        if (!empty($_SESSION['cart'])) {
            $customer_id = $_POST['customer_id'] ?: null;
            $diskon = (float)$_POST['diskon'];
            $pajak = (float)$_POST['pajak'];
            $metode_pembayaran = $_POST['metode_pembayaran'];

            // Calculate totals
            $total = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total += $item['subtotal'];
            }
            $total_bayar = $total - $diskon + $pajak;

            // Insert sale
            $stmt = $pdo->prepare("INSERT INTO penjualan (customer_id, total, diskon, pajak, total_bayar, metode_pembayaran, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$customer_id, $total, $diskon, $pajak, $total_bayar, $metode_pembayaran, $_SESSION['user_id']]);
            $penjualan_id = $pdo->lastInsertId();

            // Insert sale details and update stock
            foreach ($_SESSION['cart'] as $item) {
                $stmt = $pdo->prepare("INSERT INTO detail_penjualan (penjualan_id, barang_id, jumlah, harga, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$penjualan_id, $item['id'], $item['jumlah'], $item['harga'], $item['subtotal']]);

                // Update stock
                $stmt = $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?");
                $stmt->execute([$item['jumlah'], $item['id']]);
            }

            // Clear cart
            $_SESSION['cart'] = [];

            // Redirect to receipt
            header('Location: struk.php?id=' . $penjualan_id);
            exit;
        }
    }
}

// Get items for selection
$barang = $pdo->query("SELECT * FROM barang WHERE stok > 0 ORDER BY nama_barang")->fetchAll();

// Get customers for selection
$customers = $pdo->query("SELECT * FROM customer ORDER BY nama")->fetchAll();

// Calculate cart totals
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['subtotal'];
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Penjualan - TOKO DESA PANSOR LAUK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .cart-item {
            border-bottom: 1px solid #dee2e6;
            padding: 10px 0;
        }

        .total-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
    </style>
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
                            <a class="nav-link text-white active" href="penjualan.php">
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
                <h2><i class="fas fa-shopping-cart"></i> Transaksi Penjualan</h2>

                <div class="row">
                    <!-- Add Item Section -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Tambah Barang ke Keranjang</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Pilih Barang</label>
                                        <select class="form-control" name="barang_id" id="barang_select" required>
                                            <option value="">Pilih Barang</option>
                                            <?php foreach ($barang as $item): ?>
                                                <option value="<?php echo $item['id']; ?>" data-harga="<?php echo $item['harga_jual']; ?>" data-stok="<?php echo $item['stok']; ?>">
                                                    <?php echo $item['nama_barang']; ?> (Stok: <?php echo $item['stok']; ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Harga</label>
                                        <input type="number" class="form-control" id="harga_display" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Jumlah</label>
                                        <input type="number" class="form-control" name="jumlah" id="jumlah_input" min="1" required>
                                    </div>
                                    <button type="submit" name="add_to_cart" class="btn btn-success">
                                        <i class="fas fa-plus"></i> Tambah ke Keranjang
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Cart Section -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5>Keranjang Belanja</h5>
                                <form method="POST" class="d-inline">
                                    <button type="submit" name="clear_cart" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash"></i> Kosongkan
                                    </button>
                                </form>
                            </div>
                            <div class="card-body">
                                <?php if (empty($_SESSION['cart'])): ?>
                                    <p class="text-muted">Keranjang kosong</p>
                                <?php else: ?>
                                    <div class="cart-items" style="max-height: 300px; overflow-y: auto;">
                                        <?php foreach ($_SESSION['cart'] as $cart_key => $item): ?>
                                            <div class="cart-item">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6><?php echo $item['nama']; ?></h6>
                                                        <small>Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?> x <?php echo $item['jumlah']; ?></small>
                                                    </div>
                                                    <div class="text-end">
                                                        <div>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></div>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="barang_id" value="<?php echo $cart_key; ?>">
                                                            <input type="number" name="harga" value="<?php echo $item['harga']; ?>" class="form-control form-control-sm d-inline-block" style="width: 80px;" step="0.01" min="0.01" placeholder="Harga">
                                                            <input type="number" name="jumlah" value="<?php echo $item['jumlah']; ?>" class="form-control form-control-sm d-inline-block" style="width: 60px;" min="1" placeholder="Qty">
                                                            <button type="submit" name="update_cart" class="btn btn-sm btn-outline-primary">Update</button>
                                                        </form>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="barang_id" value="<?php echo $cart_key; ?>">
                                                            <button type="submit" name="remove_from_cart" class="btn btn-sm btn-outline-danger">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Checkout Section -->
                <?php if (!empty($_SESSION['cart'])): ?>
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5>Checkout</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Customer (Opsional)</label>
                                            <select class="form-control" name="customer_id">
                                                <option value="">Pilih Customer</option>
                                                <?php foreach ($customers as $cust): ?>
                                                    <option value="<?php echo $cust['id']; ?>"><?php echo $cust['nama']; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Metode Pembayaran</label>
                                            <select class="form-control" name="metode_pembayaran" required>
                                                <option value="cash">Cash</option>
                                                <option value="transfer">Transfer</option>
                                                <option value="e-wallet">E-Wallet</option>
                                                <option value="qris">QRIS</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="total-section">
                                            <div class="d-flex justify-content-between">
                                                <span>Subtotal:</span>
                                                <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label">Diskon</label>
                                                <input type="number" class="form-control" name="diskon" value="0" step="0.01">
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label">Pajak</label>
                                                <input type="number" class="form-control" name="pajak" value="0" step="0.01">
                                            </div>
                                            <hr>
                                            <div class="d-flex justify-content-between fw-bold">
                                                <span>Total Bayar:</span>
                                                <span id="total_bayar">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end mt-3">
                                    <button type="submit" name="checkout" class="btn btn-success btn-lg">
                                        <i class="fas fa-check"></i> Selesaikan Transaksi
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update price when item is selected
        document.getElementById('barang_select').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const harga = selectedOption.getAttribute('data-harga');
            const stok = selectedOption.getAttribute('data-stok');
            document.getElementById('harga_display').value = harga ? 'Rp ' + parseInt(harga).toLocaleString('id-ID') : '';
            document.getElementById('jumlah_input').max = stok;
        });

        // Update total when discount/tax changes
        document.querySelectorAll('input[name="diskon"], input[name="pajak"]').forEach(input => {
            input.addEventListener('input', function() {
                const subtotal = <?php echo $total; ?>;
                const diskon = parseFloat(document.querySelector('input[name="diskon"]').value) || 0;
                const pajak = parseFloat(document.querySelector('input[name="pajak"]').value) || 0;
                const total = subtotal - diskon + pajak;
                document.getElementById('total_bayar').textContent = 'Rp ' + total.toLocaleString('id-ID');
            });
        });
    </script>
</body>

</html>