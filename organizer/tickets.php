<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('organizer')) {
    redirect('../login.php');
}

$organizer_id = $_SESSION['user_id'];
$event_id = $_GET['event_id'] ?? null;

if (!$event_id) {
    set_message('Event tidak ditemukan', 'danger');
    redirect('events.php');
}

// Check if event belongs to this organizer
$check_query = "SELECT * FROM events WHERE event_id = ? AND organizer_id = ?";
$stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($stmt, "ii", $event_id, $organizer_id);
mysqli_stmt_execute($stmt);
$event = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$event) {
    set_message('Event tidak ditemukan', 'danger');
    redirect('events.php');
}

// Handle add/edit ticket
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_ticket'])) {
    $ticket_category_id = (int)$_POST['ticket_category_id'];
    $ticket_name = clean_input($_POST['ticket_name']);
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];
    $description = clean_input($_POST['description']);
    $ticket_id = isset($_POST['ticket_id']) ? (int)$_POST['ticket_id'] : null;

    if ($ticket_id) {
        // Update
        $query = "UPDATE tickets SET ticket_category_id = ?, ticket_name = ?, price = ?, quantity = ?, available_quantity = ?, description = ?
                 WHERE ticket_id = ? AND event_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "isdiisii", $ticket_category_id, $ticket_name, $price, $quantity, $quantity, $description, $ticket_id, $event_id);
        $message = 'Tiket berhasil diupdate';
    } else {
        // Insert
        $query = "INSERT INTO tickets (event_id, ticket_category_id, ticket_name, price, quantity, available_quantity, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "iisdiis", $event_id, $ticket_category_id, $ticket_name, $price, $quantity, $quantity, $description);
        $message = 'Tiket berhasil ditambahkan';
    }

    if (mysqli_stmt_execute($stmt)) {
        set_message($message, 'success');
    } else {
        set_message('Gagal menyimpan tiket', 'danger');
    }

    redirect('tickets.php?event_id=' . $event_id);
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $ticket_id = (int)$_GET['id'];

    $query = "DELETE FROM tickets WHERE ticket_id = ? AND event_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $ticket_id, $event_id);

    if (mysqli_stmt_execute($stmt)) {
        set_message('Tiket berhasil dihapus', 'success');
    } else {
        set_message('Gagal menghapus tiket', 'danger');
    }

    redirect('tickets.php?event_id=' . $event_id);
}

// Get all tickets for this event
$tickets_query = "SELECT t.*, tc.category_name as ticket_category
                 FROM tickets t
                 JOIN ticket_categories tc ON t.ticket_category_id = tc.ticket_category_id
                 WHERE t.event_id = ?
                 ORDER BY t.price ASC";
$stmt = mysqli_prepare($conn, $tickets_query);
mysqli_stmt_bind_param($stmt, "i", $event_id);
mysqli_stmt_execute($stmt);
$tickets_result = mysqli_stmt_get_result($stmt);

// Get ticket categories
$categories_query = "SELECT * FROM ticket_categories ORDER BY category_name ASC";
$categories_result = mysqli_query($conn, $categories_query);

// Get ticket for edit
$edit_ticket = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM tickets WHERE ticket_id = ? AND event_id = ?";
    $stmt = mysqli_prepare($conn, $edit_query);
    mysqli_stmt_bind_param($stmt, "ii", $edit_id, $event_id);
    mysqli_stmt_execute($stmt);
    $edit_result = mysqli_stmt_get_result($stmt);
    $edit_ticket = mysqli_fetch_assoc($edit_result);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Tiket - Organizer</title>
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
                    <h1 class="h2">Kelola Tiket: <?php echo $event['event_name']; ?></h1>
                    <a href="events.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>
                </div>

                <?php show_message(); ?>

                <div class="row">
                    <div class="col-md-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <?php echo $edit_ticket ? 'Edit Tiket' : 'Tambah Tiket'; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <?php if ($edit_ticket): ?>
                                        <input type="hidden" name="ticket_id" value="<?php echo $edit_ticket['ticket_id']; ?>">
                                    <?php endif; ?>

                                    <div class="mb-3">
                                        <label for="ticket_name" class="form-label">Nama Tiket *</label>
                                        <input type="text" class="form-control" id="ticket_name" name="ticket_name"
                                               value="<?php echo $edit_ticket['ticket_name'] ?? ''; ?>"
                                               placeholder="Contoh: Tiket VIP, Early Bird" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="ticket_category_id" class="form-label">Kategori *</label>
                                        <select class="form-select" id="ticket_category_id" name="ticket_category_id" required>
                                            <option value="">Pilih Kategori</option>
                                            <?php mysqli_data_seek($categories_result, 0); ?>
                                            <?php while ($cat = mysqli_fetch_assoc($categories_result)): ?>
                                                <option value="<?php echo $cat['ticket_category_id']; ?>"
                                                        <?php echo (isset($edit_ticket['ticket_category_id']) && $edit_ticket['ticket_category_id'] == $cat['ticket_category_id']) ? 'selected' : ''; ?>>
                                                    <?php echo $cat['category_name']; ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="price" class="form-label">Harga *</label>
                                        <input type="number" class="form-control" id="price" name="price"
                                               value="<?php echo $edit_ticket['price'] ?? ''; ?>"
                                               min="0" step="1000" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="quantity" class="form-label">Kuota *</label>
                                        <input type="number" class="form-control" id="quantity" name="quantity"
                                               value="<?php echo $edit_ticket['quantity'] ?? ''; ?>"
                                               min="1" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="description" class="form-label">Deskripsi</label>
                                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_ticket['description'] ?? ''; ?></textarea>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" name="save_ticket" class="btn btn-primary">
                                            <i class="bi bi-save"></i> Simpan Tiket
                                        </button>
                                        <?php if ($edit_ticket): ?>
                                            <a href="tickets.php?event_id=<?php echo $event_id; ?>" class="btn btn-secondary">Batal</a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Daftar Tiket</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Nama Tiket</th>
                                                <th>Kategori</th>
                                                <th>Harga</th>
                                                <th>Kuota</th>
                                                <th>Tersedia</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (mysqli_num_rows($tickets_result) > 0): ?>
                                                <?php while ($ticket = mysqli_fetch_assoc($tickets_result)): ?>
                                                    <tr>
                                                        <td><strong><?php echo $ticket['ticket_name']; ?></strong></td>
                                                        <td><?php echo $ticket['ticket_category']; ?></td>
                                                        <td><?php echo format_currency($ticket['price']); ?></td>
                                                        <td><?php echo $ticket['quantity']; ?></td>
                                                        <td>
                                                            <span class="badge bg-<?php echo $ticket['available_quantity'] > 0 ? 'success' : 'danger'; ?>">
                                                                <?php echo $ticket['available_quantity']; ?>
                                                            </span>
                                                        </td>
                                                        <td class="table-actions">
                                                            <a href="?event_id=<?php echo $event_id; ?>&edit=<?php echo $ticket['ticket_id']; ?>"
                                                               class="btn btn-sm btn-primary">
                                                                <i class="bi bi-pencil"></i>
                                                            </a>
                                                            <a href="?event_id=<?php echo $event_id; ?>&action=delete&id=<?php echo $ticket['ticket_id']; ?>"
                                                               class="btn btn-sm btn-danger"
                                                               onclick="return confirm('Hapus tiket ini?')">
                                                                <i class="bi bi-trash"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted">
                                                        Belum ada tiket. Tambahkan tiket untuk event ini.
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
