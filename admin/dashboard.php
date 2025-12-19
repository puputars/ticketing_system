<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!is_logged_in() || !check_role('admin')) {
    redirect('../login.php');
}

// Get statistics
$stats = [];

// Total events
$query = "SELECT COUNT(*) as total FROM events";
$result = mysqli_query($conn, $query);
$stats['total_events'] = mysqli_fetch_assoc($result)['total'];

// Total users
$query = "SELECT COUNT(*) as total FROM users WHERE role = 'customer'";
$result = mysqli_query($conn, $query);
$stats['total_customers'] = mysqli_fetch_assoc($result)['total'];

// Total organizers
$query = "SELECT COUNT(*) as total FROM users WHERE role = 'organizer'";
$result = mysqli_query($conn, $query);
$stats['total_organizers'] = mysqli_fetch_assoc($result)['total'];

// Total revenue
$query = "SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'";
$result = mysqli_query($conn, $query);
$stats['total_revenue'] = mysqli_fetch_assoc($result)['total'] ?? 0;

// Pending payments
$query = "SELECT COUNT(*) as total FROM orders WHERE payment_status = 'pending'";
$result = mysqli_query($conn, $query);
$stats['pending_payments'] = mysqli_fetch_assoc($result)['total'];

// Recent orders
$query = "SELECT o.*, u.full_name as customer_name
          FROM orders o
          JOIN users u ON o.customer_id = u.user_id
          ORDER BY o.created_at DESC
          LIMIT 10";
$recent_orders = mysqli_query($conn, $query);

// Popular events (paid orders only)
$query = "SELECT e.event_name, e.event_date,
          COUNT(oi.order_item_id) as total_tickets,
          SUM(oi.subtotal) as revenue
          FROM events e
          LEFT JOIN tickets t ON e.event_id = t.event_id
          LEFT JOIN order_items oi ON t.ticket_id = oi.ticket_id
          LEFT JOIN orders o ON oi.order_id = o.order_id
          WHERE o.payment_status = 'paid' OR o.order_id IS NULL
          GROUP BY e.event_id
          ORDER BY total_tickets DESC
          LIMIT 5";
$popular_events = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard Admin</h1>
                    <div>
                        <span class="text-muted">Welcome, <?php echo $_SESSION['full_name']; ?></span>
                    </div>
                </div>

                <?php show_message(); ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card success shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-2">Total Events</h6>
                                        <h3 class="mb-0"><?php echo $stats['total_events']; ?></h3>
                                    </div>
                                    <div>
                                        <i class="bi bi-calendar-event text-success" style="font-size: 2.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 mb-3">
                        <div class="card stat-card shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-2">Total Customers</h6>
                                        <h3 class="mb-0"><?php echo $stats['total_customers']; ?></h3>
                                    </div>
                                    <div>
                                        <i class="bi bi-people text-primary" style="font-size: 2.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 mb-3">
                        <div class="card stat-card warning shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-2">Total Revenue</h6>
                                        <h3 class="mb-0"><?php echo format_currency($stats['total_revenue']); ?></h3>
                                    </div>
                                    <div>
                                        <i class="bi bi-cash-coin text-warning" style="font-size: 2.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 mb-3">
                        <div class="card stat-card danger shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-2">Pending Payments</h6>
                                        <h3 class="mb-0"><?php echo $stats['pending_payments']; ?></h3>
                                    </div>
                                    <div>
                                        <i class="bi bi-clock-history text-danger" style="font-size: 2.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders & Popular Events -->
                <div class="row">
                    <div class="col-md-7 mb-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">
                                    <i class="bi bi-receipt"></i> Pesanan Terbaru
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Order Number</th>
                                                <th>Customer</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                                <th>Tanggal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (mysqli_num_rows($recent_orders) > 0): ?>
                                                <?php while ($order = mysqli_fetch_assoc($recent_orders)): ?>
                                                    <tr>
                                                        <td><strong><?php echo $order['order_number']; ?></strong></td>
                                                        <td><?php echo $order['customer_name']; ?></td>
                                                        <td><?php echo format_currency($order['total_amount']); ?></td>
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
                                                        <td><?php echo format_datetime($order['created_at']); ?></td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted">Belum ada pesanan</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-5 mb-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">
                                    <i class="bi bi-star"></i> Event Populer
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="list-group list-group-flush">
                                    <?php if (mysqli_num_rows($popular_events) > 0): ?>
                                        <?php while ($event = mysqli_fetch_assoc($popular_events)): ?>
                                            <div class="list-group-item px-0">
                                                <div class="d-flex justify-content-between">
                                                    <div>
                                                        <h6 class="mb-1"><?php echo $event['event_name']; ?></h6>
                                                        <small class="text-muted">
                                                            <i class="bi bi-ticket"></i> <?php echo $event['total_tickets']; ?> tiket terjual
                                                        </small>
                                                    </div>
                                                    <div class="text-end">
                                                        <strong class="text-success">
                                                            <?php echo format_currency($event['revenue']); ?>
                                                        </strong>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <p class="text-center text-muted">Belum ada data</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>
