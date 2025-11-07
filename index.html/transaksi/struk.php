<?php
require_once '../config.php';
redirectIfNotLoggedIn();

if (!isset($_GET['id'])) {
    header('Location: penjualan.php');
    exit;
}

$penjualan_id = $_GET['id'];

// Get sale details
$stmt = $pdo->prepare("
    SELECT p.*, c.nama as customer_nama, u.nama as user_nama
    FROM penjualan p
    LEFT JOIN customer c ON p.customer_id = c.id
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$penjualan_id]);
$penjualan = $stmt->fetch();

if (!$penjualan) {
    header('Location: penjualan.php');
    exit;
}

// Get sale items
$stmt = $pdo->prepare("
    SELECT dp.*, b.nama_barang
    FROM detail_penjualan dp
    JOIN barang b ON dp.barang_id = b.id
    WHERE dp.penjualan_id = ?
");
$stmt->execute([$penjualan_id]);
$items = $stmt->fetchAll();

// Get store settings
$pengaturan = $pdo->query("SELECT * FROM pengaturan LIMIT 1")->fetch();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk - <?php echo $penjualan['id']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none;
            }

            .struk-container {
                max-width: 300px;
                margin: 0 auto;
            }
        }

        .struk-container {
            max-width: 400px;
            margin: 0 auto;
            border: 1px solid #dee2e6;
            padding: 20px;
            background: white;
        }

        .struk-header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }

        .struk-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .struk-total {
            border-top: 1px dashed #000;
            padding-top: 10px;
            margin-top: 10px;
        }
    </style>
</head>

<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h2><i class="fas fa-receipt"></i> Struk Penjualan</h2>
            <div>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print"></i> Cetak
                </button>
                <a href="penjualan.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <div class="struk-container">
            <div class="struk-header">
                <h4><?php echo $pengaturan['nama_toko'] ?? 'Toko Saya'; ?></h4>
                <p class="mb-0">Struk Penjualan</p>
                <small>No: <?php echo str_pad($penjualan['id'], 6, '0', STR_PAD_LEFT); ?></small>
            </div>

            <div class="struk-body">
                <div class="mb-2">
                    <small>Tanggal: <?php echo date('d/m/Y H:i', strtotime($penjualan['tanggal'])); ?></small><br>
                    <small>Kasir: <?php echo $penjualan['user_nama']; ?></small><br>
                    <?php if ($penjualan['customer_nama']): ?>
                        <small>Customer: <?php echo $penjualan['customer_nama']; ?></small>
                    <?php endif; ?>
                </div>

                <div class="border-top border-bottom py-2">
                    <?php foreach ($items as $item): ?>
                        <div class="struk-item">
                            <div>
                                <div><?php echo $item['nama_barang']; ?></div>
                                <small><?php echo $item['jumlah']; ?> x Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></small>
                            </div>
                            <div>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="struk-total">
                    <div class="struk-item">
                        <span>Subtotal:</span>
                        <span>Rp <?php echo number_format($penjualan['total'], 0, ',', '.'); ?></span>
                    </div>
                    <?php if ($penjualan['diskon'] > 0): ?>
                        <div class="struk-item">
                            <span>Diskon:</span>
                            <span>-Rp <?php echo number_format($penjualan['diskon'], 0, ',', '.'); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($penjualan['pajak'] > 0): ?>
                        <div class="struk-item">
                            <span>Pajak:</span>
                            <span>Rp <?php echo number_format($penjualan['pajak'], 0, ',', '.'); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="struk-item fw-bold">
                        <span>Total:</span>
                        <span>Rp <?php echo number_format($penjualan['total_bayar'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="mt-2">
                        <small>Metode: <?php echo ucfirst($penjualan['metode_pembayaran']); ?></small>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <small>Terima Kasih Atas Kunjungan Anda</small>
                    <?php if ($pengaturan['whatsapp']): ?>
                        <br><small>Hubungi Kami: <?php echo $pengaturan['whatsapp']; ?></small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>