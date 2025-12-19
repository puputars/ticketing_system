<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$event_id = $_GET['id'] ?? null;

if (!$event_id) {
    redirect('../index.php');
}

// Get event details
$query = "SELECT e.*, ec.category_name, u.full_name as organizer_name, u.email as organizer_email
          FROM events e
          JOIN event_categories ec ON e.category_id = ec.category_id
          JOIN users u ON e.organizer_id = u.user_id
          WHERE e.event_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $event_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$event = mysqli_fetch_assoc($result);

if (!$event) {
    set_message('Event tidak ditemukan', 'danger');
    redirect('../index.php');
}

// Get tickets for this event
$tickets_query = "SELECT t.*, tc.category_name as ticket_category
                  FROM tickets t
                  JOIN ticket_categories tc ON t.ticket_category_id = tc.ticket_category_id
                  WHERE t.event_id = ? AND t.available_quantity > 0
                  ORDER BY t.price ASC";
$stmt = mysqli_prepare($conn, $tickets_query);
mysqli_stmt_bind_param($stmt, "i", $event_id);
mysqli_stmt_execute($stmt);
$tickets_result = mysqli_stmt_get_result($stmt);

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    if (!is_logged_in()) {
        set_message('Silakan login terlebih dahulu', 'warning');
        redirect('../login.php');
    }

    if (!check_role('customer')) {
        set_message('Hanya customer yang dapat membeli tiket', 'warning');
        redirect('event_detail.php?id=' . $event_id);
    }

    $ticket_id = (int)$_POST['ticket_id'];
    $quantity = (int)$_POST['quantity'];

    // Check if cart exists in session
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Check ticket availability
    $check_query = "SELECT available_quantity FROM tickets WHERE ticket_id = ?";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, "i", $ticket_id);
    mysqli_stmt_execute($stmt);
    $check_result = mysqli_stmt_get_result($stmt);
    $ticket_check = mysqli_fetch_assoc($check_result);

    if ($ticket_check && $ticket_check['available_quantity'] >= $quantity) {
        // Add or update cart
        if (isset($_SESSION['cart'][$ticket_id])) {
            $_SESSION['cart'][$ticket_id] += $quantity;
        } else {
            $_SESSION['cart'][$ticket_id] = $quantity;
        }

        set_message('Tiket berhasil ditambahkan ke keranjang', 'success');
        redirect('cart.php');
    } else {
        set_message('Jumlah tiket tidak tersedia', 'danger');
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $event['event_name']; ?> - <?php echo SITE_NAME; ?></title>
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
                    <?php if (is_logged_in() && check_role('customer')): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="cart.php">
                                <i class="bi bi-cart"></i> Keranjang
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">Pesanan Saya</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <?php show_message(); ?>

        <div class="row">
            <div class="col-md-8">
                <!-- Event Image -->
                <?php if ($event['image']): ?>
                    <img src="../uploads/events/<?php echo $event['image']; ?>"
                         alt="<?php echo $event['event_name']; ?>"
                         class="img-fluid rounded shadow-sm mb-4"
                         style="width: 100%; height: 400px; object-fit: cover;">
                <?php else: ?>
                    <div class="bg-secondary rounded d-flex align-items-center justify-content-center mb-4"
                         style="width: 100%; height: 400px;">
                        <i class="bi bi-calendar-event text-white" style="font-size: 5rem;"></i>
                    </div>
                <?php endif; ?>

                <!-- Event Info -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <span class="badge bg-primary mb-2"><?php echo $event['category_name']; ?></span>
                        <h2 class="card-title"><?php echo $event['event_name']; ?></h2>

                        <div class="row mt-4">
                            <div class="col-md-6 mb-3">
                                <h6 class="text-muted"><i class="bi bi-calendar"></i> Tanggal & Waktu</h6>
                                <p class="mb-0">
                                    <?php echo format_date($event['event_date']); ?><br>
                                    <?php echo date('H:i', strtotime($event['event_time'])); ?> WIB
                                </p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6 class="text-muted"><i class="bi bi-geo-alt"></i> Lokasi</h6>
                                <p class="mb-0">
                                    <?php echo $event['location']; ?><br>
                                    <?php echo $event['city']; ?>
                                </p>
                            </div>
                        </div>

                        <div class="mt-3">
                            <h6 class="text-muted"><i class="bi bi-person"></i> Organizer</h6>
                            <p class="mb-0"><?php echo $event['organizer_name']; ?></p>
                        </div>

                        <?php if ($event['description']): ?>
                            <hr>
                            <h5>Deskripsi Event</h5>
                            <p><?php echo nl2br($event['description']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Tickets -->
                <div class="card shadow-sm sticky-top" style="top: 20px;">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-ticket-perforated"></i> Pilih Tiket</h5>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($tickets_result) > 0): ?>
                            <?php while ($ticket = mysqli_fetch_assoc($tickets_result)): ?>
                                <div class="border rounded p-3 mb-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <div>
                                            <h6 class="mb-0"><?php echo $ticket['ticket_name']; ?></h6>
                                            <small class="text-muted"><?php echo $ticket['ticket_category']; ?></small>
                                        </div>
                                        <div class="text-end">
                                            <strong class="text-primary"><?php echo format_currency($ticket['price']); ?></strong>
                                        </div>
                                    </div>

                                    <?php if ($ticket['description']): ?>
                                        <p class="small text-muted mb-2"><?php echo $ticket['description']; ?></p>
                                    <?php endif; ?>

                                    <p class="small mb-2">
                                        <i class="bi bi-check-circle text-success"></i>
                                        Tersedia: <?php echo $ticket['available_quantity']; ?> tiket
                                    </p>

                                    <form method="POST" class="mt-2">
                                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['ticket_id']; ?>">
                                        <div class="input-group input-group-sm">
                                            <input type="number" name="quantity" class="form-control"
                                                   value="1" min="1" max="<?php echo $ticket['available_quantity']; ?>" required>
                                            <button type="submit" name="add_to_cart" class="btn btn-primary">
                                                <i class="bi bi-cart-plus"></i> Tambah
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="alert alert-warning mb-0">
                                <i class="bi bi-exclamation-triangle"></i> Tiket belum tersedia atau sudah habis
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p>&copy; 2025 <?php echo SITE_NAME; ?>. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
