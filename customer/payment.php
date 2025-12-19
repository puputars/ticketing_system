<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('customer')) {
    redirect('../login.php');
}

$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    redirect('orders.php');
}

// Get order details
$query = "SELECT * FROM orders WHERE order_id = ? AND customer_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);

if (!$order) {
    set_message('Order tidak ditemukan', 'danger');
    redirect('orders.php');
}

// Get order items
$query = "SELECT oi.*, t.ticket_name, e.event_name, e.event_date
          FROM order_items oi
          JOIN tickets t ON oi.ticket_id = t.ticket_id
          JOIN events e ON t.event_id = e.event_id
          WHERE oi.order_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$items_result = mysqli_stmt_get_result($stmt);

// Handle payment proof upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_proof'])) {
    if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] == 0) {
        $upload_result = upload_file($_FILES['payment_proof'], UPLOAD_PATH_PAYMENTS);

        if ($upload_result['success']) {
            $filename = $upload_result['filename'];

            $update_query = "UPDATE orders SET payment_proof = ? WHERE order_id = ?";
            $stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt, "si", $filename, $order_id);

            if (mysqli_stmt_execute($stmt)) {
                set_message('Bukti pembayaran berhasil diupload. Menunggu verifikasi admin.', 'success');
                redirect('orders.php');
            } else {
                set_message('Gagal upload bukti pembayaran', 'danger');
            }
        } else {
            set_message($upload_result['message'], 'danger');
        }
    } else {
        set_message('Pilih file bukti pembayaran', 'warning');
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="bi bi-ticket-perforated"></i> <?php echo SITE_NAME; ?>
            </a>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white text-center">
                        <i class="bi bi-check-circle" style="font-size: 3rem;"></i>
                        <h4 class="mt-2">Pesanan Berhasil Dibuat!</h4>
                    </div>
                    <div class="card-body">
                        <?php show_message(); ?>

                        <div class="alert alert-info">
                            <strong>Order Number:</strong> <?php echo $order['order_number']; ?>
                        </div>

                        <h5 class="mb-3">Detail Pesanan</h5>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Tiket</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                                    <tr>
                                        <td><?php echo $item['event_name']; ?></td>
                                        <td><?php echo $item['ticket_name']; ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td><?php echo format_currency($item['subtotal']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Total:</th>
                                    <th><?php echo format_currency($order['total_amount']); ?></th>
                                </tr>
                            </tfoot>
                        </table>

                        <hr>

                        <h5 class="mb-3">Informasi Pembayaran</h5>
                        <p><strong>Metode Pembayaran:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>

                        <?php if ($order['payment_method'] == 'transfer_bank'): ?>
                            <div class="alert alert-warning">
                                <h6><i class="bi bi-bank"></i> Informasi Rekening</h6>
                                <p class="mb-1"><strong>Bank:</strong> BCA</p>
                                <p class="mb-1"><strong>No. Rekening:</strong> 1234567890</p>
                                <p class="mb-1"><strong>Atas Nama:</strong> Ticketing System</p>
                                <hr>
                                <p class="mb-1"><strong>Bank:</strong> Mandiri</p>
                                <p class="mb-1"><strong>No. Rekening:</strong> 0987654321</p>
                                <p class="mb-0"><strong>Atas Nama:</strong> Ticketing System</p>
                            </div>
                        <?php elseif ($order['payment_method'] == 'e_wallet'): ?>
                            <div class="alert alert-warning">
                                <h6><i class="bi bi-wallet2"></i> Informasi E-Wallet</h6>
                                <p class="mb-1"><strong>GoPay:</strong> 081234567890</p>
                                <p class="mb-1"><strong>OVO:</strong> 081234567890</p>
                                <p class="mb-0"><strong>DANA:</strong> 081234567890</p>
                            </div>
                        <?php endif; ?>

                        <?php if ($order['payment_status'] == 'pending'): ?>
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6>Upload Bukti Pembayaran</h6>
                                    <form method="POST" enctype="multipart/form-data">
                                        <div class="mb-3">
                                            <input type="file" class="form-control" name="payment_proof"
                                                   accept="image/*" required>
                                            <small class="text-muted">Format: JPG, PNG, GIF. Max 5MB</small>
                                        </div>
                                        <button type="submit" name="upload_proof" class="btn btn-success">
                                            <i class="bi bi-upload"></i> Upload Bukti
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>

                        <hr>

                        <div class="text-center">
                            <a href="orders.php" class="btn btn-primary">
                                <i class="bi bi-list"></i> Lihat Pesanan Saya
                            </a>
                            <a href="../index.php" class="btn btn-outline-secondary">
                                <i class="bi bi-house"></i> Kembali ke Beranda
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
