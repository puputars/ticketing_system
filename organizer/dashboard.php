<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('organizer')) {
    redirect('../login.php');
}

$organizer_id = $_SESSION['user_id'];

// Get organizer statistics
$stats = [];

// Total events
$query = "SELECT COUNT(*) as total FROM events WHERE organizer_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $organizer_id);
mysqli_stmt_execute($stmt);
$stats['total_events'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Active events
$query = "SELECT COUNT(*) as total FROM events WHERE organizer_id = ? AND status = 'active'";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $organizer_id);
mysqli_stmt_execute($stmt);
$stats['active_events'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Total tickets sold
$query = "SELECT COUNT(oi.order_item_id) as total
          FROM order_items oi
          JOIN tickets t ON oi.ticket_id = t.ticket_id
          JOIN events e ON t.event_id = e.event_id
          JOIN orders o ON oi.order_id = o.order_id
          WHERE e.organizer_id = ? AND o.payment_status = 'paid'";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $organizer_id);
mysqli_stmt_execute($stmt);
$stats['tickets_sold'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0;

// Total revenue
$query = "SELECT SUM(oi.subtotal) as total
          FROM order_items oi
          JOIN tickets t ON oi.ticket_id = t.ticket_id
          JOIN events e ON t.event_id = e.event_id
          JOIN orders o ON oi.order_id = o.order_id
          WHERE e.organizer_id = ? AND o.payment_status = 'paid'";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $organizer_id);
mysqli_stmt_execute($stmt);
$stats['total_revenue'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0;

// Get organizer events
$query = "SELECT e.*, ec.category_name,
          (SELECT COUNT(*) FROM tickets WHERE event_id = e.event_id) as ticket_types,
          (SELECT SUM(quantity - available_quantity) FROM tickets WHERE event_id = e.event_id) as sold_tickets
          FROM events e
          JOIN event_categories ec ON e.category_id = ec.category_id
          WHERE e.organizer_id = ?
          ORDER BY e.created_at DESC
          LIMIT 5";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $organizer_id);
mysqli_stmt_execute($stmt);
$events_result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Dashboard - <?php echo SITE_NAME; ?></title>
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
                    <h1 class="h2">Dashboard Organizer</h1>
                    <div>
                        <a href="events.php?action=add" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Tambah Event
                        </a>
                    </div>
                </div>

                <?php show_message(); ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-2">Total Event</h6>
                                        <h3 class="mb-0"><?php echo $stats['total_events']; ?></h3>
                                    </div>
                                    <div>
                                        <i class="bi bi-calendar-event text-primary" style="font-size: 2.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 mb-3">
                        <div class="card stat-card success shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-2">Event Aktif</h6>
                                        <h3 class="mb-0"><?php echo $stats['active_events']; ?></h3>
                                    </div>
                                    <div>
                                        <i class="bi bi-check-circle text-success" style="font-size: 2.5rem;"></i>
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
                                        <h6 class="text-muted mb-2">Tiket Terjual</h6>
                                        <h3 class="mb-0"><?php echo $stats['tickets_sold']; ?></h3>
                                    </div>
                                    <div>
                                        <i class="bi bi-ticket text-warning" style="font-size: 2.5rem;"></i>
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
                                        <h6 class="text-muted mb-2">Total Revenue</h6>
                                        <h3 class="mb-0"><?php echo format_currency($stats['total_revenue']); ?></h3>
                                    </div>
                                    <div>
                                        <i class="bi bi-cash text-success" style="font-size: 2.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Events List -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="bi bi-calendar-event"></i> Event Saya
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Event</th>
                                        <th>Kategori</th>
                                        <th>Tanggal</th>
                                        <th>Lokasi</th>
                                        <th>Tipe Tiket</th>
                                        <th>Terjual</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($events_result) > 0): ?>
                                        <?php while ($event = mysqli_fetch_assoc($events_result)): ?>
                                            <tr>
                                                <td><strong><?php echo $event['event_name']; ?></strong></td>
                                                <td><?php echo $event['category_name']; ?></td>
                                                <td><?php echo format_date($event['event_date']); ?></td>
                                                <td><?php echo $event['location']; ?></td>
                                                <td><?php echo $event['ticket_types']; ?> tipe</td>
                                                <td><?php echo $event['sold_tickets'] ?? 0; ?> tiket</td>
                                                <td>
                                                    <?php
                                                    $badge_class = 'secondary';
                                                    if ($event['status'] == 'active') $badge_class = 'success';
                                                    elseif ($event['status'] == 'draft') $badge_class = 'warning';
                                                    elseif ($event['status'] == 'completed') $badge_class = 'info';
                                                    ?>
                                                    <span class="badge bg-<?php echo $badge_class; ?>">
                                                        <?php echo ucfirst($event['status']); ?>
                                                    </span>
                                                </td>
                                                <td class="table-actions">
                                                    <a href="events.php?action=edit&id=<?php echo $event['event_id']; ?>"
                                                       class="btn btn-sm btn-primary">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="tickets.php?event_id=<?php echo $event['event_id']; ?>"
                                                       class="btn btn-sm btn-info">
                                                        <i class="bi bi-ticket"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">
                                                Belum ada event. <a href="events.php?action=add">Buat event pertama Anda</a>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="events.php" class="btn btn-outline-primary">Lihat Semua Event</a>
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
