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
$query = "SELECT * FROM orders WHERE order_id = ? AND customer_id = ? AND payment_status = 'paid'";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);

if (!$order) {
    set_message('Order tidak ditemukan atau belum dibayar', 'danger');
    redirect('orders.php');
}

// Get e-tickets
$query = "SELECT et.*, t.ticket_name, e.event_name, e.event_date, e.event_time, e.location
          FROM e_tickets et
          JOIN tickets t ON et.ticket_id = t.ticket_id
          JOIN events e ON t.event_id = e.event_id
          WHERE et.order_id = ?
          ORDER BY et.e_ticket_id ASC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$tickets_result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary no-print">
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
        <div class="text-center mb-4 no-print">
            <h2><i class="bi bi-ticket-perforated"></i> E-Ticket Anda</h2>
            <p class="text-muted">Order: <?php echo $order['order_number']; ?></p>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer"></i> Print Semua Tiket
            </button>
            <a href="orders.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <?php if (mysqli_num_rows($tickets_result) > 0): ?>
            <?php while ($ticket = mysqli_fetch_assoc($tickets_result)): ?>
                <div class="card shadow-sm mb-4 ticket-card">
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-8">
                                <h4 class="card-title mb-3"><?php echo $ticket['event_name']; ?></h4>

                                <div class="row mb-3">
                                    <div class="col-6">
                                        <p class="mb-1"><strong><i class="bi bi-ticket"></i> Tipe Tiket:</strong></p>
                                        <p><?php echo $ticket['ticket_name']; ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p class="mb-1"><strong><i class="bi bi-hash"></i> Kode Tiket:</strong></p>
                                        <p class="ticket-code text-primary"><?php echo $ticket['ticket_code']; ?></p>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-6">
                                        <p class="mb-1"><strong><i class="bi bi-calendar"></i> Tanggal:</strong></p>
                                        <p><?php echo format_date($ticket['event_date']); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p class="mb-1"><strong><i class="bi bi-clock"></i> Waktu:</strong></p>
                                        <p><?php echo date('H:i', strtotime($ticket['event_time'])); ?> WIB</p>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <p class="mb-1"><strong><i class="bi bi-geo-alt"></i> Lokasi:</strong></p>
                                    <p><?php echo $ticket['location']; ?></p>
                                </div>

                                <div class="mb-3">
                                    <p class="mb-1"><strong><i class="bi bi-person"></i> Nama Pemegang:</strong></p>
                                    <p><?php echo $_SESSION['full_name']; ?></p>
                                </div>

                                <div class="alert alert-info mb-0">
                                    <small>
                                        <i class="bi bi-info-circle"></i>
                                        <strong>Penting:</strong> Tunjukkan tiket ini (print atau digital) saat masuk event.
                                        Tiket hanya berlaku sekali pakai.
                                    </small>
                                </div>
                            </div>

                            <div class="col-md-4 text-center">
                                <div class="border rounded p-3 bg-light">
                                    <div class="mb-3">
                                        <!-- QR Code Placeholder -->
                                        <div style="width: 200px; height: 200px; background: white; border: 2px solid #ddd; margin: 0 auto; display: flex; align-items: center; justify-content: center;">
                                            <div class="text-center">
                                                <i class="bi bi-qr-code" style="font-size: 3rem; color: #333;"></i>
                                                <p class="small mt-2 mb-0">QR Code</p>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="small mb-0 text-muted">Scan QR untuk verifikasi</p>
                                </div>

                                <div class="mt-3">
                                    <?php
                                    $status_badge = 'success';
                                    $status_text = 'Valid';
                                    if ($ticket['status'] == 'used') {
                                        $status_badge = 'secondary';
                                        $status_text = 'Sudah Digunakan';
                                    } elseif ($ticket['status'] == 'cancelled') {
                                        $status_badge = 'danger';
                                        $status_text = 'Dibatalkan';
                                    }
                                    ?>
                                    <span class="badge bg-<?php echo $status_badge; ?> p-2">
                                        Status: <?php echo $status_text; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-white border-top">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <small class="text-muted">
                                    Dibuat: <?php echo format_datetime($ticket['created_at']); ?>
                                </small>
                            </div>
                            <div class="col-md-6 text-end">
                                <small class="text-muted">
                                    <?php echo SITE_NAME; ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Page break for printing -->
                <div class="page-break"></div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-warning text-center">
                <i class="bi bi-exclamation-triangle"></i> Belum ada e-ticket untuk order ini.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            .page-break {
                page-break-after: always;
            }
            .ticket-card {
                page-break-inside: avoid;
            }
            body {
                margin: 0;
                padding: 20px;
            }
        }

        .ticket-code {
            font-family: 'Courier New', monospace;
            font-size: 1.1rem;
            letter-spacing: 2px;
        }
    </style>
</body>
</html>
