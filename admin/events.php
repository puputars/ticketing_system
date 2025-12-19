<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('admin')) {
    redirect('../login.php');
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $event_id = (int)$_GET['id'];

    // Check if event has paid orders
    $check_query = "SELECT COUNT(*) as total FROM orders o
                    JOIN order_items oi ON o.order_id = oi.order_id
                    JOIN tickets t ON oi.ticket_id = t.ticket_id
                    WHERE t.event_id = ? AND o.payment_status = 'paid'";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, "i", $event_id);
    mysqli_stmt_execute($stmt);
    $check_result = mysqli_stmt_get_result($stmt);
    $has_sales = mysqli_fetch_assoc($check_result)['total'] > 0;

    if ($has_sales) {
        set_message('Event tidak dapat dihapus karena sudah ada transaksi yang dibayar', 'danger');
        redirect('events.php');
    }

    // Delete image
    $query = "SELECT image FROM events WHERE event_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $event_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        if ($row['image']) {
            delete_file($row['image'], UPLOAD_PATH_EVENTS);
        }
    }

    $query = "DELETE FROM events WHERE event_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $event_id);

    if (mysqli_stmt_execute($stmt)) {
        set_message('Event berhasil dihapus', 'success');
    } else {
        set_message('Gagal menghapus event', 'danger');
    }

    redirect('events.php');
}

// Get all events
$query = "SELECT e.*, ec.category_name, u.full_name as organizer_name
          FROM events e
          JOIN event_categories ec ON e.category_id = ec.category_id
          JOIN users u ON e.organizer_id = u.user_id
          ORDER BY e.created_at DESC";
$result = mysqli_query($conn, $query);

// Store all events in array to avoid modal flickering
$events = [];
while ($row = mysqli_fetch_assoc($result)) {
    $events[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Event - Admin</title>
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
                    <h1 class="h2">Kelola Event</h1>
                </div>

                <?php show_message(); ?>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Event</th>
                                        <th>Organizer</th>
                                        <th>Kategori</th>
                                        <th>Tanggal</th>
                                        <th>Lokasi</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($events) > 0): ?>
                                        <?php foreach ($events as $event): ?>
                                            <tr>
                                                <td><?php echo $event['event_id']; ?></td>
                                                <td>
                                                    <strong><?php echo $event['event_name']; ?></strong>
                                                    <?php if ($event['image']): ?>
                                                        <br><small class="text-muted"><i class="bi bi-image"></i></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $event['organizer_name']; ?></td>
                                                <td><?php echo $event['category_name']; ?></td>
                                                <td>
                                                    <?php echo format_date($event['event_date']); ?><br>
                                                    <small class="text-muted"><?php echo date('H:i', strtotime($event['event_time'])); ?></small>
                                                </td>
                                                <td><?php echo $event['city']; ?></td>
                                                <td>
                                                    <?php
                                                    $badge_class = 'secondary';
                                                    if ($event['status'] == 'active') $badge_class = 'success';
                                                    elseif ($event['status'] == 'draft') $badge_class = 'warning';
                                                    ?>
                                                    <span class="badge bg-<?php echo $badge_class; ?>">
                                                        <?php echo ucfirst($event['status']); ?>
                                                    </span>
                                                </td>
                                                <td class="table-actions">
                                                    <button type="button" class="btn btn-sm btn-info"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#detailModal<?php echo $event['event_id']; ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                    <a href="?action=delete&id=<?php echo $event['event_id']; ?>"
                                                       class="btn btn-sm btn-danger"
                                                       onclick="return confirm('Hapus event ini?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">Belum ada event</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Modals -->
                <?php foreach ($events as $event): ?>
                    <!-- Detail Modal -->
                    <div class="modal fade" id="detailModal<?php echo $event['event_id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title"><?php echo $event['event_name']; ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <?php if ($event['image']): ?>
                                        <img src="../uploads/events/<?php echo $event['image']; ?>"
                                             class="img-fluid mb-3" style="max-height: 300px;">
                                    <?php endif; ?>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Kategori:</strong> <?php echo $event['category_name']; ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Organizer:</strong> <?php echo $event['organizer_name']; ?>
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Tanggal:</strong> <?php echo format_date($event['event_date']); ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Waktu:</strong> <?php echo date('H:i', strtotime($event['event_time'])); ?>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Lokasi:</strong><br>
                                        <?php echo $event['location']; ?>, <?php echo $event['city']; ?>
                                    </div>
                                    <?php if ($event['description']): ?>
                                        <div class="mb-3">
                                            <strong>Deskripsi:</strong>
                                            <p><?php echo nl2br($event['description']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
