<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !check_role('admin')) {
    redirect('../login.php');
}

// Handle user status update
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action == 'block') {
        $query = "UPDATE users SET status = 'blocked' WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        if (mysqli_stmt_execute($stmt)) {
            set_message('User berhasil diblokir', 'success');
        }
    } elseif ($action == 'activate') {
        $query = "UPDATE users SET status = 'active' WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        if (mysqli_stmt_execute($stmt)) {
            set_message('User berhasil diaktifkan', 'success');
        }
    } elseif ($action == 'delete') {
        $query = "DELETE FROM users WHERE user_id = ? AND role != 'admin'";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        if (mysqli_stmt_execute($stmt)) {
            set_message('User berhasil dihapus', 'success');
        }
    }

    redirect('users.php');
}

// Get all users
$query = "SELECT * FROM users ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Admin</title>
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
                    <h1 class="h2">Kelola User</h1>
                    <a href="user_add.php" class="btn btn-primary">
                        <i class="bi bi-person-plus"></i> Tambah User
                    </a>
                </div>

                <?php show_message(); ?>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Nama Lengkap</th>
                                        <th>Telepon</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Terdaftar</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($user = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td><?php echo $user['user_id']; ?></td>
                                            <td><?php echo $user['username']; ?></td>
                                            <td><?php echo $user['email']; ?></td>
                                            <td><?php echo $user['full_name']; ?></td>
                                            <td><?php echo $user['phone'] ?: '-'; ?></td>
                                            <td>
                                                <?php
                                                $role_badge = 'secondary';
                                                if ($user['role'] == 'admin') $role_badge = 'danger';
                                                elseif ($user['role'] == 'organizer') $role_badge = 'primary';
                                                elseif ($user['role'] == 'customer') $role_badge = 'success';
                                                ?>
                                                <span class="badge bg-<?php echo $role_badge; ?>">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $status_badge = 'success';
                                                if ($user['status'] == 'inactive') $status_badge = 'secondary';
                                                elseif ($user['status'] == 'blocked') $status_badge = 'danger';
                                                ?>
                                                <span class="badge bg-<?php echo $status_badge; ?>">
                                                    <?php echo ucfirst($user['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo format_datetime($user['created_at']); ?></td>
                                            <td class="table-actions">
                                                <?php if ($user['role'] != 'admin'): ?>
                                                    <?php if ($user['status'] == 'active'): ?>
                                                        <a href="?action=block&id=<?php echo $user['user_id']; ?>"
                                                           class="btn btn-sm btn-warning"
                                                           onclick="return confirm('Blokir user ini?')">
                                                            <i class="bi bi-lock"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="?action=activate&id=<?php echo $user['user_id']; ?>"
                                                           class="btn btn-sm btn-success"
                                                           onclick="return confirm('Aktifkan user ini?')">
                                                            <i class="bi bi-unlock"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="?action=delete&id=<?php echo $user['user_id']; ?>"
                                                       class="btn btn-sm btn-danger"
                                                       onclick="return confirm('Hapus user ini? Semua data terkait akan ikut terhapus.')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
