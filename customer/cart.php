<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('customer')) {
    redirect('../login.php');
}

// Handle cart actions
if (isset($_GET['action'])) {
    $ticket_id = (int)$_GET['ticket_id'];

    if ($_GET['action'] == 'remove') {
        unset($_SESSION['cart'][$ticket_id]);
        set_message('Tiket dihapus dari keranjang', 'success');
        redirect('cart.php');
    } elseif ($_GET['action'] == 'update' && isset($_POST['quantity'])) {
        $quantity = (int)$_POST['quantity'];
        if ($quantity > 0) {
            $_SESSION['cart'][$ticket_id] = $quantity;
        } else {
            unset($_SESSION['cart'][$ticket_id]);
        }
        redirect('cart.php');
    }
}

// Get cart items
$cart_items = [];
$total = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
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
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="cart.php">
                            <i class="bi bi-cart"></i> Keranjang
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="orders.php">Pesanan Saya</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="mb-4"><i class="bi bi-cart"></i> Keranjang Belanja</h2>

        <?php show_message(); ?>

        <?php if (!empty($cart_items)): ?>
            <div class="row">
                <div class="col-md-8">
                    <div class="card shadow-sm">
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
                                            <?php echo date('H:i', strtotime($item['ticket']['event_time'])); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-2">
                                        <p class="mb-0"><strong><?php echo format_currency($item['ticket']['price']); ?></strong></p>
                                    </div>
                                    <div class="col-md-2">
                                        <form method="POST" action="?action=update&ticket_id=<?php echo $item['ticket']['ticket_id']; ?>">
                                            <input type="number" name="quantity" class="form-control form-control-sm"
                                                   value="<?php echo $item['quantity']; ?>"
                                                   min="1" max="<?php echo $item['ticket']['available_quantity']; ?>"
                                                   onchange="this.form.submit()">
                                        </form>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <p class="mb-2"><strong><?php echo format_currency($item['subtotal']); ?></strong></p>
                                        <a href="?action=remove&ticket_id=<?php echo $item['ticket']['ticket_id']; ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Hapus tiket ini dari keranjang?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm sticky-top" style="top: 20px;">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Ringkasan Belanja</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-3">
                                <span>Total Item</span>
                                <strong><?php echo count($cart_items); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span>Total Tiket</span>
                                <strong><?php echo array_sum($_SESSION['cart']); ?></strong>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-3">
                                <h5>Total Bayar</h5>
                                <h5 class="text-primary"><?php echo format_currency($total); ?></h5>
                            </div>
                            <a href="checkout.php" class="btn btn-primary w-100">
                                <i class="bi bi-credit-card"></i> Lanjut ke Pembayaran
                            </a>
                            <a href="../index.php" class="btn btn-outline-secondary w-100 mt-2">
                                <i class="bi bi-arrow-left"></i> Lanjut Belanja
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-cart-x text-muted" style="font-size: 5rem;"></i>
                <h4 class="mt-3">Keranjang Anda Kosong</h4>
                <p class="text-muted">Belum ada tiket di keranjang. Yuk, cari event menarik!</p>
                <a href="../index.php" class="btn btn-primary mt-3">
                    <i class="bi bi-search"></i> Browse Event
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
