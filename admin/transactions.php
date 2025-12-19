<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('admin')) {
    redirect('../login.php');
}

// Handle payment verification
if (isset($_POST['verify_payment'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $old_status = $_POST['old_status'] ?? '';

    $query = "UPDATE orders SET payment_status = ? WHERE order_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "si", $status, $order_id);

    if (mysqli_stmt_execute($stmt)) {
        // If payment is confirmed, generate e-tickets
        if ($status == 'paid') {
            // Get order items
            $query = "SELECT * FROM order_items WHERE order_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "i", $order_id);
            mysqli_stmt_execute($stmt);
            $order_items = mysqli_stmt_get_result($stmt);

            while ($item = mysqli_fetch_assoc($order_items)) {
                for ($i = 0; $i < $item['quantity']; $i++) {
                    $ticket_code = generate_ticket_code();
                    $insert_query = "INSERT INTO e_tickets (order_id, ticket_id, ticket_code, status)
                                    VALUES (?, ?, ?, 'valid')";
                    $stmt2 = mysqli_prepare($conn, $insert_query);
                    mysqli_stmt_bind_param($stmt2, "iis", $order_id, $item['ticket_id'], $ticket_code);
                    mysqli_stmt_execute($stmt2);
                }
            }
        }

        // If payment is failed, return stock
        if ($status == 'failed' && $old_status == 'pending') {
            // Get order items
            $query = "SELECT * FROM order_items WHERE order_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "i", $order_id);
            mysqli_stmt_execute($stmt);
            $order_items = mysqli_stmt_get_result($stmt);

            while ($item = mysqli_fetch_assoc($order_items)) {
                // Return stock
                $update_stock = "UPDATE tickets SET available_quantity = available_quantity + ? WHERE ticket_id = ?";
                $stmt2 = mysqli_prepare($conn, $update_stock);
                mysqli_stmt_bind_param($stmt2, "ii", $item['quantity'], $item['ticket_id']);
                mysqli_stmt_execute($stmt2);
            }

            set_message('Status pembayaran diupdate dan stok tiket dikembalikan', 'success');
        } else {
            set_message('Status pembayaran berhasil diupdate', 'success');
        }
    } else {
        set_message('Gagal update status pembayaran', 'danger');
    }

    redirect('transactions.php');
}

// Get all transactions
$query = "SELECT o.*, u.full_name as customer_name, u.email as customer_email
          FROM orders o
          JOIN users u ON o.customer_id = u.user_id
          ORDER BY o.created_at DESC";
$result = mysqli_query($conn, $query);

// Store all orders in array to avoid modal flickering
$orders = [];
while ($row = mysqli_fetch_assoc($result)) {
    $orders[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Transaksi - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Kelola Transaksi</h1>
                </div>

                <?php show_message(); ?>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order Number</th>
                                        <th>Customer</th>
                                        <th>Total</th>
                                        <th>Payment Method</th>
                                        <th>Status</th>
                                        <th>Bukti Pembayaran</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td><strong><?php echo $order['order_number']; ?></strong></td>
                                            <td>
                                                <?php echo $order['customer_name']; ?><br>
                                                <small class="text-muted"><?php echo $order['customer_email']; ?></small>
                                            </td>
                                            <td><?php echo format_currency($order['total_amount']); ?></td>
                                            <td><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></td>
                                            <td>
                                                <?php
                                                $badge_class = 'secondary';
                                                if ($order['payment_status'] == 'paid') $badge_class = 'success';
                                                elseif ($order['payment_status'] == 'pending') $badge_class = 'warning';
                                                elseif ($order['payment_status'] == 'failed') $badge_class = 'danger';
                                                ?>
                                                <span class="badge bg-<?php echo $badge_class; ?>">
                                                    <?php echo ucfirst($order['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($order['payment_proof']): ?>
                                                    <a href="../uploads/payments/<?php echo $order['payment_proof']; ?>"
                                                       target="_blank" class="btn btn-sm btn-info">
                                                        <i class="bi bi-image"></i> Lihat
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo format_datetime($order['created_at']); ?></td>
                                            <td class="table-actions">
                                                <button type="button" class="btn btn-sm btn-primary"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#detailModal<?php echo $order['order_id']; ?>">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <?php if ($order['payment_status'] == 'pending'): ?>
                                                    <button type="button" class="btn btn-sm btn-success"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#verifyModal<?php echo $order['order_id']; ?>">
                                                        <i class="bi bi-check-circle"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Modals -->
                <?php foreach ($orders as $order): ?>
                    <!-- Detail Modal -->
                    <div class="modal fade" id="detailModal<?php echo $order['order_id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Detail Order: <?php echo $order['order_number']; ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <?php
                                    // Get order items
                                    $items_query = "SELECT oi.*, t.ticket_name, e.event_name
                                                   FROM order_items oi
                                                   JOIN tickets t ON oi.ticket_id = t.ticket_id
                                                   JOIN events e ON t.event_id = e.event_id
                                                   WHERE oi.order_id = ?";
                                    $stmt = mysqli_prepare($conn, $items_query);
                                    mysqli_stmt_bind_param($stmt, "i", $order['order_id']);
                                    mysqli_stmt_execute($stmt);
                                    $items_result = mysqli_stmt_get_result($stmt);
                                    ?>
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Event</th>
                                                <th>Tiket</th>
                                                <th>Qty</th>
                                                <th>Harga</th>
                                                <th>Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                                                <tr>
                                                    <td><?php echo $item['event_name']; ?></td>
                                                    <td><?php echo $item['ticket_name']; ?></td>
                                                    <td><?php echo $item['quantity']; ?></td>
                                                    <td><?php echo format_currency($item['price']); ?></td>
                                                    <td><?php echo format_currency($item['subtotal']); ?></td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="4" class="text-end">Total:</th>
                                                <th><?php echo format_currency($order['total_amount']); ?></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Verify Payment Modal -->
                    <?php if ($order['payment_status'] == 'pending'): ?>
                        <div class="modal fade" id="verifyModal<?php echo $order['order_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Verifikasi Pembayaran</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                            <input type="hidden" name="old_status" value="<?php echo $order['payment_status']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Status Pembayaran</label>
                                                <select name="status" class="form-select" required>
                                                    <option value="paid">Paid (Dibayar)</option>
                                                    <option value="failed">Failed (Gagal)</option>
                                                </select>
                                            </div>
                                            <div class="alert alert-warning">
                                                <small>
                                                    <i class="bi bi-info-circle"></i>
                                                    Jika status diubah ke Failed, stok tiket akan dikembalikan.
                                                </small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="verify_payment" class="btn btn-success">Verifikasi</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
