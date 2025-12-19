<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('organizer')) {
    redirect('../login.php');
}

$organizer_id = $_SESSION['user_id'];

// Get sales data (paid only)
$query = "SELECT e.event_name, e.event_date,
          COUNT(DISTINCT CASE WHEN o.payment_status = 'paid' THEN o.order_id END) as total_orders,
          SUM(CASE WHEN o.payment_status = 'paid' THEN oi.quantity ELSE 0 END) as tickets_sold,
          SUM(CASE WHEN o.payment_status = 'paid' THEN oi.subtotal ELSE 0 END) as revenue,
          COUNT(DISTINCT CASE WHEN o.payment_status = 'pending' THEN o.order_id END) as pending_orders,
          SUM(CASE WHEN o.payment_status = 'pending' THEN oi.quantity ELSE 0 END) as pending_tickets
          FROM events e
          LEFT JOIN tickets t ON e.event_id = t.event_id
          LEFT JOIN order_items oi ON t.ticket_id = oi.ticket_id
          LEFT JOIN orders o ON oi.order_id = o.order_id
          WHERE e.organizer_id = ?
          GROUP BY e.event_id
          ORDER BY e.event_date DESC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $organizer_id);
mysqli_stmt_execute($stmt);
$sales_result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Organizer</title>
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
                        <i class="bi bi-printer"></i> Print
                    </button>
                </div>

                <?php show_message(); ?>

                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Penjualan Event Saya</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Event</th>
                                        <th>Tanggal</th>
                                        <th>Paid Orders</th>
                                        <th>Tiket Terjual</th>
                                        <th>Pending</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($sales_result) > 0): ?>
                                        <?php
                                        $total_orders = 0;
                                        $total_tickets = 0;
                                        $total_revenue = 0;
                                        $total_pending = 0;
                                        ?>
                                        <?php while ($sale = mysqli_fetch_assoc($sales_result)): ?>
                                            <?php
                                            $total_orders += $sale['total_orders'];
                                            $total_tickets += $sale['tickets_sold'];
                                            $total_revenue += $sale['revenue'];
                                            $total_pending += $sale['pending_orders'];
                                            ?>
                                            <tr>
                                                <td><strong><?php echo $sale['event_name']; ?></strong></td>
                                                <td><?php echo format_date($sale['event_date']); ?></td>
                                                <td><?php echo $sale['total_orders']; ?> paid</td>
                                                <td><?php echo $sale['tickets_sold'] ?? 0; ?> tiket</td>
                                                <td>
                                                    <?php if ($sale['pending_orders'] > 0): ?>
                                                        <span class="badge bg-warning text-dark">
                                                            <?php echo $sale['pending_orders']; ?> pending (<?php echo $sale['pending_tickets']; ?> tiket)
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><strong><?php echo format_currency($sale['revenue'] ?? 0); ?></strong></td>
                                            </tr>
                                        <?php endwhile; ?>
                                        <tr class="table-secondary">
                                            <th colspan="2">TOTAL (PAID)</th>
                                            <th><?php echo $total_orders; ?></th>
                                            <th><?php echo $total_tickets; ?></th>
                                            <th>
                                                <span class="badge bg-warning text-dark"><?php echo $total_pending; ?> pending</span>
                                            </th>
                                            <th><?php echo format_currency($total_revenue); ?></th>
                                        </tr>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">Belum ada data penjualan</td>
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
