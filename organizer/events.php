<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('organizer')) {
    redirect('../login.php');
}

$organizer_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';
$event_id = $_GET['id'] ?? null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_event'])) {
        $category_id = (int)$_POST['category_id'];
        $event_name = clean_input($_POST['event_name']);
        $description = clean_input($_POST['description']);
        $event_date = clean_input($_POST['event_date']);
        $event_time = clean_input($_POST['event_time']);
        $location = clean_input($_POST['location']);
        $city = clean_input($_POST['city']);
        $status = clean_input($_POST['status']);

        // Handle image upload
        $image_filename = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_result = upload_file($_FILES['image'], UPLOAD_PATH_EVENTS);
            if ($upload_result['success']) {
                $image_filename = $upload_result['filename'];
            } else {
                set_message($upload_result['message'], 'danger');
                redirect('events.php?action=' . $action . ($event_id ? '&id=' . $event_id : ''));
            }
        }

        if ($action == 'add') {
            // Insert new event
            $query = "INSERT INTO events (organizer_id, category_id, event_name, description, event_date, event_time, location, city, image, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "iissssssss", $organizer_id, $category_id, $event_name, $description, $event_date, $event_time, $location, $city, $image_filename, $status);

            if (mysqli_stmt_execute($stmt)) {
                set_message('Event berhasil ditambahkan', 'success');
                redirect('events.php');
            } else {
                set_message('Gagal menambahkan event', 'danger');
            }
        } elseif ($action == 'edit' && $event_id) {
            // Update event
            if ($image_filename) {
                // Delete old image
                $query = "SELECT image FROM events WHERE event_id = ? AND organizer_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "ii", $event_id, $organizer_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                if ($row = mysqli_fetch_assoc($result)) {
                    if ($row['image']) {
                        delete_file($row['image'], UPLOAD_PATH_EVENTS);
                    }
                }

                $query = "UPDATE events SET category_id = ?, event_name = ?, description = ?, event_date = ?, event_time = ?, location = ?, city = ?, image = ?, status = ?
                         WHERE event_id = ? AND organizer_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "issssssssii", $category_id, $event_name, $description, $event_date, $event_time, $location, $city, $image_filename, $status, $event_id, $organizer_id);
            } else {
                $query = "UPDATE events SET category_id = ?, event_name = ?, description = ?, event_date = ?, event_time = ?, location = ?, city = ?, status = ?
                         WHERE event_id = ? AND organizer_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "isssssssii", $category_id, $event_name, $description, $event_date, $event_time, $location, $city, $status, $event_id, $organizer_id);
            }

            if (mysqli_stmt_execute($stmt)) {
                set_message('Event berhasil diupdate', 'success');
                redirect('events.php');
            } else {
                set_message('Gagal mengupdate event', 'danger');
            }
        }
    }
}

// Handle delete
if ($action == 'delete' && $event_id) {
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

    // Delete image first
    $query = "SELECT image FROM events WHERE event_id = ? AND organizer_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $event_id, $organizer_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        if ($row['image']) {
            delete_file($row['image'], UPLOAD_PATH_EVENTS);
        }
    }

    $query = "DELETE FROM events WHERE event_id = ? AND organizer_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $event_id, $organizer_id);

    if (mysqli_stmt_execute($stmt)) {
        set_message('Event berhasil dihapus', 'success');
    } else {
        set_message('Gagal menghapus event', 'danger');
    }

    redirect('events.php');
}

// Get categories
$categories_query = "SELECT * FROM event_categories ORDER BY category_name ASC";
$categories_result = mysqli_query($conn, $categories_query);

// Get event data for edit
$event_data = null;
if ($action == 'edit' && $event_id) {
    $query = "SELECT * FROM events WHERE event_id = ? AND organizer_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $event_id, $organizer_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $event_data = mysqli_fetch_assoc($result);

    if (!$event_data) {
        set_message('Event tidak ditemukan', 'danger');
        redirect('events.php');
    }
}

// Get all events for list
if ($action == 'list') {
    $query = "SELECT e.*, ec.category_name FROM events e
              JOIN event_categories ec ON e.category_id = ec.category_id
              WHERE e.organizer_id = ?
              ORDER BY e.created_at DESC";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $organizer_id);
    mysqli_stmt_execute($stmt);
    $events_result = mysqli_stmt_get_result($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Event - Organizer</title>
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
                    <h1 class="h2">
                        <?php
                        if ($action == 'add') echo 'Tambah Event Baru';
                        elseif ($action == 'edit') echo 'Edit Event';
                        else echo 'Kelola Event';
                        ?>
                    </h1>
                    <?php if ($action == 'list'): ?>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Tambah Event
                        </a>
                    <?php else: ?>
                        <a href="events.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                    <?php endif; ?>
                </div>

                <?php show_message(); ?>

                <?php if ($action == 'list'): ?>
                    <!-- Events List -->
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Event</th>
                                            <th>Kategori</th>
                                            <th>Tanggal</th>
                                            <th>Lokasi</th>
                                            <th>Status</th>
                                            <th>Dibuat</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (mysqli_num_rows($events_result) > 0): ?>
                                            <?php while ($event = mysqli_fetch_assoc($events_result)): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo $event['event_name']; ?></strong>
                                                        <?php if ($event['image']): ?>
                                                            <br><small class="text-muted"><i class="bi bi-image"></i> Ada gambar</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo $event['category_name']; ?></td>
                                                    <td><?php echo format_date($event['event_date']); ?> <?php echo date('H:i', strtotime($event['event_time'])); ?></td>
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
                                                    <td><?php echo format_datetime($event['created_at']); ?></td>
                                                    <td class="table-actions">
                                                        <a href="?action=edit&id=<?php echo $event['event_id']; ?>"
                                                           class="btn btn-sm btn-primary">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <a href="tickets.php?event_id=<?php echo $event['event_id']; ?>"
                                                           class="btn btn-sm btn-info" title="Kelola Tiket">
                                                            <i class="bi bi-ticket"></i>
                                                        </a>
                                                        <a href="?action=delete&id=<?php echo $event['event_id']; ?>"
                                                           class="btn btn-sm btn-danger"
                                                           onclick="return confirm('Hapus event ini? Semua tiket terkait akan ikut terhapus.')">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted">
                                                    Belum ada event. <a href="?action=add">Tambah event sekarang</a>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Add/Edit Form -->
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label for="event_name" class="form-label">Nama Event *</label>
                                            <input type="text" class="form-control" id="event_name" name="event_name"
                                                   value="<?php echo $event_data['event_name'] ?? ''; ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="description" class="form-label">Deskripsi</label>
                                            <textarea class="form-control" id="description" name="description" rows="4"><?php echo $event_data['description'] ?? ''; ?></textarea>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="event_date" class="form-label">Tanggal Event *</label>
                                                <input type="date" class="form-control" id="event_date" name="event_date"
                                                       value="<?php echo $event_data['event_date'] ?? ''; ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="event_time" class="form-label">Waktu Event *</label>
                                                <input type="time" class="form-control" id="event_time" name="event_time"
                                                       value="<?php echo $event_data['event_time'] ?? ''; ?>" required>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="location" class="form-label">Lokasi *</label>
                                            <input type="text" class="form-control" id="location" name="location"
                                                   value="<?php echo $event_data['location'] ?? ''; ?>"
                                                   placeholder="Contoh: Stadion Utama, Jl. Sudirman No. 123" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="city" class="form-label">Kota *</label>
                                            <input type="text" class="form-control" id="city" name="city"
                                                   value="<?php echo $event_data['city'] ?? ''; ?>" required>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="category_id" class="form-label">Kategori *</label>
                                            <select class="form-select" id="category_id" name="category_id" required>
                                                <option value="">Pilih Kategori</option>
                                                <?php mysqli_data_seek($categories_result, 0); ?>
                                                <?php while ($cat = mysqli_fetch_assoc($categories_result)): ?>
                                                    <option value="<?php echo $cat['category_id']; ?>"
                                                            <?php echo (isset($event_data['category_id']) && $event_data['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                                                        <?php echo $cat['category_name']; ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label for="status" class="form-label">Status *</label>
                                            <select class="form-select" id="status" name="status" required>
                                                <option value="draft" <?php echo (isset($event_data['status']) && $event_data['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                                <option value="active" <?php echo (isset($event_data['status']) && $event_data['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                                <option value="inactive" <?php echo (isset($event_data['status']) && $event_data['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label for="image" class="form-label">Gambar Event</label>
                                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                            <small class="text-muted">Format: JPG, PNG, GIF. Max 5MB</small>
                                            <?php if (isset($event_data['image']) && $event_data['image']): ?>
                                                <div class="mt-2">
                                                    <img src="../uploads/events/<?php echo $event_data['image']; ?>"
                                                         alt="Current image" class="img-thumbnail" style="max-width: 200px;">
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="text-end">
                                    <a href="events.php" class="btn btn-secondary">Batal</a>
                                    <button type="submit" name="save_event" class="btn btn-primary">
                                        <i class="bi bi-save"></i> Simpan Event
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
