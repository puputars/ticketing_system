<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('admin')) {
    redirect('../login.php');
}

// Filter parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$event_filter = $_GET['event_id'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Get statistics
$stats = [];

// Total revenue in period
$query = "SELECT SUM(total_amount) as total FROM orders
          WHERE payment_status = 'paid'
          AND DATE(created_at) BETWEEN ? AND ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$stats['revenue'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0;

// Total tickets sold
$query = "SELECT SUM(oi.quantity) as total
          FROM order_items oi
          JOIN orders o ON oi.order_id = o.order_id
          WHERE o.payment_status = 'paid'
          AND DATE(o.created_at) BETWEEN ? AND ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$stats['tickets_sold'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0;

// Total transactions
$query = "SELECT COUNT(*) as total FROM orders
          WHERE DATE(created_at) BETWEEN ? AND ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$stats['transactions'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Get sales by event
$sales_query = "SELECT e.event_name, e.event_date,
                COUNT(DISTINCT o.order_id) as total_orders,
                SUM(oi.quantity) as tickets_sold,
                SUM(oi.subtotal) as revenue
                FROM events e
                LEFT JOIN tickets t ON e.event_id = t.event_id
                LEFT JOIN order_items oi ON t.ticket_id = oi.ticket_id
                LEFT JOIN orders o ON oi.order_id = o.order_id AND o.payment_status = 'paid'
                WHERE DATE(o.created_at) BETWEEN ? AND ?";

if ($event_filter) {
    $sales_query .= " AND e.event_id = ?";
}

$sales_query .= " GROUP BY e.event_id ORDER BY revenue DESC";

$stmt = mysqli_prepare($conn, $sales_query);
if ($event_filter) {
    mysqli_stmt_bind_param($stmt, "ssi", $start_date, $end_date, $event_filter);
} else {
    mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
}
mysqli_stmt_execute($stmt);
$sales_result = mysqli_stmt_get_result($stmt);

// Get all events for filter
$events_query = "SELECT event_id, event_name FROM events ORDER BY event_name ASC";
$events_result = mysqli_query($conn, $events_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Admin</title>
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
                    <h1 class="h2">Laporan Penjualan</h1>
                    <button onclick="window.print()" class="btn btn-primary no-print">
                        <i class="bi bi-printer"></i> Print Laporan
                    </button>
                </div>

                <?php show_message(); ?>

                <!-- Filter -->
                <div class="card shadow-sm mb-4 no-print">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-filter"></i> Filter Laporan</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="start_date" class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" id="start_date" name="start_date"
                                       value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="end_date" class="form-label">Tanggal Akhir</label>
                                <input type="date" class="form-control" id="end_date" name="end_date"
                                       value="<?php echo $end_date; ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="event_id" class="form-label">Event</label>
                                <select class="form-select" id="event_id" name="event_id">
                                    <option value="">Semua Event</option>
                                    <?php while ($event = mysqli_fetch_assoc($events_result)): ?>
                                        <option value="<?php echo $event['event_id']; ?>"
                                                <?php echo ($event_filter == $event['event_id']) ? 'selected' : ''; ?>>
                                            <?php echo $event['event_name']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search"></i> Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Total Revenue</h6>
                                <h3 class="mb-0 text-success"><?php echo format_currency($stats['revenue']); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Tiket Terjual</h6>
                                <h3 class="mb-0 text-primary"><?php echo $stats['tickets_sold']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card shadow-sm">
                            <div class="card-body">
                                <h6 class="text-muted mb-2">Total Transaksi</h6>
                                <h3 class="mb-0 text-info"><?php echo $stats['transactions']; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sales Report -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Penjualan per Event</h5>
                        <small class="text-muted">
                            Periode: <?php echo format_date($start_date); ?> - <?php echo format_date($end_date); ?>
                        </small>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Event</th>
                                        <th>Tanggal Event</th>
                                        <th>Total Order</th>
                                        <th>Tiket Terjual</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($sales_result) > 0): ?>
                                        <?php
                                        $total_orders = 0;
                                        $total_tickets = 0;
                                        $total_revenue = 0;
                                        ?>
                                        <?php while ($sale = mysqli_fetch_assoc($sales_result)): ?>
                                            <?php
                                            $total_orders += $sale['total_orders'];
                                            $total_tickets += $sale['tickets_sold'];
                                            $total_revenue += $sale['revenue'];
                                            ?>
                                            <tr>
                                                <td><strong><?php echo $sale['event_name']; ?></strong></td>
                                                <td><?php echo format_date($sale['event_date']); ?></td>
                                                <td><?php echo $sale['total_orders']; ?></td>
                                                <td><?php echo $sale['tickets_sold']; ?></td>
                                                <td><strong><?php echo format_currency($sale['revenue']); ?></strong></td>
                                            </tr>
                                        <?php endwhile; ?>
                                        <tr class="table-secondary">
                                            <th colspan="2">TOTAL</th>
                                            <th><?php echo $total_orders; ?></th>
                                            <th><?php echo $total_tickets; ?></th>
                                            <th><?php echo format_currency($total_revenue); ?></th>
                                        </tr>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">
                                                Tidak ada data untuk periode ini
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            .sidebar {
                display: none !important;
            }
            main {
                margin: 0 !important;
                padding: 20px !important;
            }
        }
    </style>
</body>
</html>
