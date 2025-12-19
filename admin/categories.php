<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('admin')) {
    redirect('../login.php');
}

// Handle add/edit category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_category'])) {
    $category_name = clean_input($_POST['category_name']);
    $description = clean_input($_POST['description']);
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : null;

    if ($category_id) {
        // Update
        $query = "UPDATE event_categories SET category_name = ?, description = ? WHERE category_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssi", $category_name, $description, $category_id);
        $message = 'Kategori berhasil diupdate';
    } else {
        // Insert
        $query = "INSERT INTO event_categories (category_name, description) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ss", $category_name, $description);
        $message = 'Kategori berhasil ditambahkan';
    }

    if (mysqli_stmt_execute($stmt)) {
        set_message($message, 'success');
    } else {
        set_message('Gagal menyimpan kategori', 'danger');
    }

    redirect('categories.php');
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $category_id = (int)$_GET['id'];

    $query = "DELETE FROM event_categories WHERE category_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $category_id);

    if (mysqli_stmt_execute($stmt)) {
        set_message('Kategori berhasil dihapus', 'success');
    } else {
        set_message('Gagal menghapus kategori. Mungkin masih digunakan oleh event.', 'danger');
    }

    redirect('categories.php');
}

// Get all categories
$query = "SELECT ec.*, COUNT(e.event_id) as event_count
          FROM event_categories ec
          LEFT JOIN events e ON ec.category_id = e.category_id
          GROUP BY ec.category_id
          ORDER BY ec.category_name ASC";
$result = mysqli_query($conn, $query);

// Get category for edit
$edit_category = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM event_categories WHERE category_id = ?";
    $stmt = mysqli_prepare($conn, $edit_query);
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_result = mysqli_stmt_get_result($stmt);
    $edit_category = mysqli_fetch_assoc($edit_result);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Admin</title>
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
                    <h1 class="h2">Kelola Kategori Event</h1>
                </div>

                <?php show_message(); ?>

                <div class="row">
                    <div class="col-md-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <?php echo $edit_category ? 'Edit Kategori' : 'Tambah Kategori'; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <?php if ($edit_category): ?>
                                        <input type="hidden" name="category_id" value="<?php echo $edit_category['category_id']; ?>">
                                    <?php endif; ?>

                                    <div class="mb-3">
                                        <label for="category_name" class="form-label">Nama Kategori *</label>
                                        <input type="text" class="form-control" id="category_name" name="category_name"
                                               value="<?php echo $edit_category['category_name'] ?? ''; ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="description" class="form-label">Deskripsi</label>
                                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_category['description'] ?? ''; ?></textarea>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" name="save_category" class="btn btn-primary">
                                            <i class="bi bi-save"></i> Simpan
                                        </button>
                                        <?php if ($edit_category): ?>
                                            <a href="categories.php" class="btn btn-secondary">Batal</a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Daftar Kategori</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nama Kategori</th>
                                                <th>Deskripsi</th>
                                                <th>Jumlah Event</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (mysqli_num_rows($result) > 0): ?>
                                                <?php while ($category = mysqli_fetch_assoc($result)): ?>
                                                    <tr>
                                                        <td><?php echo $category['category_id']; ?></td>
                                                        <td><strong><?php echo $category['category_name']; ?></strong></td>
                                                        <td><?php echo $category['description'] ?: '-'; ?></td>
                                                        <td><?php echo $category['event_count']; ?> event</td>
                                                        <td class="table-actions">
                                                            <a href="?edit=<?php echo $category['category_id']; ?>"
                                                               class="btn btn-sm btn-primary">
                                                                <i class="bi bi-pencil"></i>
                                                            </a>
                                                            <?php if ($category['event_count'] == 0): ?>
                                                                <a href="?action=delete&id=<?php echo $category['category_id']; ?>"
                                                                   class="btn btn-sm btn-danger"
                                                                   onclick="return confirm('Hapus kategori ini?')">
                                                                    <i class="bi bi-trash"></i>
                                                                </a>
                                                            <?php else: ?>
                                                                <button class="btn btn-sm btn-secondary" disabled title="Tidak bisa dihapus, masih ada event">
                                                                    <i class="bi bi-lock"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted">Belum ada kategori</td>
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
