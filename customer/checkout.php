<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('customer')) {
    redirect('../login.php');
}

// Check if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    set_message('Keranjang Anda kosong', 'warning');
    redirect('cart.php');
}

// Get cart items
$cart_items = [];
$total = 0;
$ticket_ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ticket_ids), '?'));

$query = "SELECT t.*, e.event_name, e.event_date, e.event_time
          FROM tickets t
          JOIN events e ON t.event_id = e.event_id
          WHERE t.ticket_id IN ($placeholders)";

$stmt = mysqli_prepare($conn, $query);
$types = str_repeat('i', count($ticket_ids));
mysqli_stmt_bind_param($stmt, $types, ...$ticket_ids);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

while ($item = mysqli_fetch_assoc($result)) {
    $quantity = $_SESSION['cart'][$item['ticket_id']];
    $subtotal = $item['price'] * $quantity;
    $total += $subtotal;

    $cart_items[] = [
        'ticket' => $item,
        'quantity' => $quantity,
        'subtotal' => $subtotal
    ];
}

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_checkout'])) {
    $payment_method = clean_input($_POST['payment_method']);
    $notes = clean_input($_POST['notes']);

    // Start transaction
    mysqli_begin_transaction($conn);

    try {
        // Generate order number
        $order_number = generate_order_number();

        // Insert order
        $customer_id = $_SESSION['user_id'];
        $insert_order = "INSERT INTO orders (customer_id, order_number, total_amount, payment_method, payment_status, notes)
                        VALUES (?, ?, ?, ?, 'pending', ?)";
        $stmt = mysqli_prepare($conn, $insert_order);
        mysqli_stmt_bind_param($stmt, "isdss", $customer_id, $order_number, $total, $payment_method, $notes);
        mysqli_stmt_execute($stmt);
        $order_id = mysqli_insert_id($conn);

        // Insert order items and update ticket quantity
        foreach ($cart_items as $item) {
            $ticket_id = $item['ticket']['ticket_id'];
            $quantity = $item['quantity'];
            $price = $item['ticket']['price'];
            $subtotal = $item['subtotal'];

            // Check availability
            $check_query = "SELECT available_quantity FROM tickets WHERE ticket_id = ?";
            $stmt = mysqli_prepare($conn, $check_query);
            mysqli_stmt_bind_param($stmt, "i", $ticket_id);
            mysqli_stmt_execute($stmt);
            $check_result = mysqli_stmt_get_result($stmt);
            $ticket_check = mysqli_fetch_assoc($check_result);

            if ($ticket_check['available_quantity'] < $quantity) {
                throw new Exception('Tiket tidak tersedia dalam jumlah yang diminta');
            }

            // Insert order item
            $insert_item = "INSERT INTO order_items (order_id, ticket_id, quantity, price, subtotal)
                           VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $insert_item);
            mysqli_stmt_bind_param($stmt, "iiidd", $order_id, $ticket_id, $quantity, $price, $subtotal);
            mysqli_stmt_execute($stmt);

            // Update ticket quantity
            $update_ticket = "UPDATE tickets SET available_quantity = available_quantity - ? WHERE ticket_id = ?";
            $stmt = mysqli_prepare($conn, $update_ticket);
            mysqli_stmt_bind_param($stmt, "ii", $quantity, $ticket_id);
            mysqli_stmt_execute($stmt);
        }

        // Commit transaction
        mysqli_commit($conn);

        // Clear cart
        unset($_SESSION['cart']);

        // Redirect to payment page
        set_message('Order berhasil dibuat! Silakan lakukan pembayaran.', 'success');
        redirect('payment.php?order_id=' . $order_id);

    } catch (Exception $e) {
        // Rollback transaction
        mysqli_rollback($conn);
        set_message('Checkout gagal: ' . $e->getMessage(), 'danger');
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo SITE_NAME; ?></title>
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
        <h2 class="mb-4"><i class="bi bi-credit-card"></i> Checkout</h2>

        <?php show_message(); ?>

        <div class="row">
            <div class="col-md-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Detail Pesanan</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="row border-bottom py-3">
                                <div class="col-md-6">
                                    <h6><?php echo $item['ticket']['event_name']; ?></h6>
                                    <p class="mb-1 text-muted small">
                                        <strong><?php echo $item['ticket']['ticket_name']; ?></strong>
                                    </p>
                                    <p class="mb-0 text-muted small">
                                        <i class="bi bi-calendar"></i> <?php echo format_date($item['ticket']['event_date']); ?>
                                    </p>
                                </div>
                                <div class="col-md-2 text-center">
                                    <p class="mb-0"><?php echo $item['quantity']; ?>x</p>
                                </div>
                                <div class="col-md-2">
                                    <p class="mb-0"><?php echo format_currency($item['ticket']['price']); ?></p>
                                </div>
                                <div class="col-md-2 text-end">
                                    <p class="mb-0"><strong><?php echo format_currency($item['subtotal']); ?></strong></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Metode Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Pilih Metode Pembayaran *</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method"
                                           id="transfer" value="transfer_bank" checked>
                                    <label class="form-check-label" for="transfer">
                                        <i class="bi bi-bank"></i> Transfer Bank
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method"
                                           id="ewallet" value="e_wallet">
                                    <label class="form-check-label" for="ewallet">
                                        <i class="bi bi-wallet2"></i> E-Wallet (GoPay, OVO, Dana)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method"
                                           id="credit" value="credit_card">
                                    <label class="form-check-label" for="credit">
                                        <i class="bi bi-credit-card"></i> Kartu Kredit
                                    </label>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="notes" class="form-label">Catatan (Opsional)</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3"
                                          placeholder="Tambahkan catatan untuk pesanan Anda..."></textarea>
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="agree" required>
                                <label class="form-check-label" for="agree">
                                    Saya setuju dengan syarat dan ketentuan yang berlaku
                                </label>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="cart.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" name="process_checkout" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Proses Pesanan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm sticky-top" style="top: 20px;">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Ringkasan Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Item</span>
                            <span><?php echo count($cart_items); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Tiket</span>
                            <span><?php echo array_sum($_SESSION['cart']); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <h5>Total Bayar</h5>
                            <h5 class="text-primary"><?php echo format_currency($total); ?></h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
