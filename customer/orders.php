<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('customer')) {
    redirect('../login.php');
}

// Get all orders for this customer
$query = "SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$orders_result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - <?php echo SITE_NAME; ?></title>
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
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">
                            <i class="bi bi-cart"></i> Keranjang
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="orders.php">Pesanan Saya</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="mb-4"><i class="bi bi-receipt"></i> Pesanan Saya</h2>

        <?php show_message(); ?>

        <?php if (mysqli_num_rows($orders_result) > 0): ?>
            <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                <div class="card shadow-sm mb-3">
                    <div class="card-header">
                        <div class="row align-items-center">
                            <div class="col-md-3">
                                <strong>Order: <?php echo $order['order_number']; ?></strong>
                            </div>
                            <div class="col-md-3">
                                <small class="text-muted">
                                    <i class="bi bi-calendar"></i> <?php echo format_datetime($order['created_at']); ?>
                                </small>
                            </div>
                            <div class="col-md-3">
                                <?php
                                $badge_class = 'secondary';
                                if ($order['payment_status'] == 'paid') $badge_class = 'success';
                                elseif ($order['payment_status'] == 'pending') $badge_class = 'warning';
                                elseif ($order['payment_status'] == 'failed') $badge_class = 'danger';
                                ?>
                                <span class="badge bg-<?php echo $badge_class; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </div>
                            <div class="col-md-3 text-end">
                                <strong class="text-primary"><?php echo format_currency($order['total_amount']); ?></strong>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php
                        // Get order items
                        $items_query = "SELECT oi.*, t.ticket_name, e.event_name, e.event_date, e.event_time
                                       FROM order_items oi
                                       JOIN tickets t ON oi.ticket_id = t.ticket_id
                                       JOIN events e ON t.event_id = e.event_id
                                       WHERE oi.order_id = ?";
                        $stmt = mysqli_prepare($conn, $items_query);
                        mysqli_stmt_bind_param($stmt, "i", $order['order_id']);
                        mysqli_stmt_execute($stmt);
                        $items_result = mysqli_stmt_get_result($stmt);
                        ?>

                        <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                            <div class="row border-bottom py-2">
                                <div class="col-md-6">
                                    <h6 class="mb-1"><?php echo $item['event_name']; ?></h6>
                                    <small class="text-muted">
                                        <?php echo $item['ticket_name']; ?> x <?php echo $item['quantity']; ?>
                                    </small>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted">
                                        <i class="bi bi-calendar"></i> <?php echo format_date($item['event_date']); ?>
                                        <?php echo date('H:i', strtotime($item['event_time'])); ?>
                                    </small>
                                </div>
                                <div class="col-md-3 text-end">
                                    <?php echo format_currency($item['subtotal']); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>

                        <div class="mt-3">
                            <?php if ($order['payment_status'] == 'pending'): ?>
                                <?php if (!$order['payment_proof']): ?>
                                    <a href="payment.php?order_id=<?php echo $order['order_id']; ?>"
                                       class="btn btn-sm btn-warning">
                                        <i class="bi bi-credit-card"></i> Upload Bukti Pembayaran
                                    </a>
                                <?php else: ?>
                                    <span class="text-warning">
                                        <i class="bi bi-clock"></i> Menunggu verifikasi admin
                                    </span>
                                <?php endif; ?>
                            <?php elseif ($order['payment_status'] == 'paid'): ?>
                                <a href="tickets.php?order_id=<?php echo $order['order_id']; ?>"
                                   class="btn btn-sm btn-success">
                                    <i class="bi bi-ticket-perforated"></i> Lihat E-Ticket
                                </a>
                            <?php elseif ($order['payment_status'] == 'failed'): ?>
                                <span class="text-danger">
                                    <i class="bi bi-x-circle"></i> Pembayaran gagal
                                </span>
                            <?php endif; ?>

                            <button type="button" class="btn btn-sm btn-info"
                                    data-bs-toggle="modal"
                                    data-bs-target="#detailModal<?php echo $order['order_id']; ?>">
                                <i class="bi bi-eye"></i> Detail
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Detail Modal -->
                <div class="modal fade" id="detailModal<?php echo $order['order_id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Detail Order: <?php echo $order['order_number']; ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Order Number:</strong> <?php echo $order['order_number']; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Tanggal:</strong> <?php echo format_datetime($order['created_at']); ?>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Metode Pembayaran:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Status:</strong>
                                        <span class="badge bg-<?php echo $badge_class; ?>">
                                            <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if ($order['notes']): ?>
                                    <div class="mb-3">
                                        <strong>Catatan:</strong>
                                        <p><?php echo nl2br($order['notes']); ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if ($order['payment_proof']): ?>
                                    <div class="mb-3">
                                        <strong>Bukti Pembayaran:</strong><br>
                                        <img src="../uploads/payments/<?php echo $order['payment_proof']; ?>"
                                             alt="Payment proof" class="img-fluid mt-2" style="max-height: 300px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-receipt text-muted" style="font-size: 5rem;"></i>
                <h4 class="mt-3">Belum Ada Pesanan</h4>
                <p class="text-muted">Anda belum memiliki pesanan. Yuk, pesan tiket event favoritmu!</p>
                <a href="../index.php" class="btn btn-primary mt-3">
                    <i class="bi bi-search"></i> Browse Event
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
