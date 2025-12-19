<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

// Validate token
if (empty($token)) {
    $error = 'Token tidak valid';
} elseif (!isset($_SESSION['reset_token']) || $_SESSION['reset_token'] !== $token) {
    $error = 'Token tidak valid atau sudah digunakan';
} elseif (strtotime($_SESSION['reset_expires']) < time()) {
    $error = 'Token sudah kadaluarsa. Silakan buat permintaan reset password baru.';
    unset($_SESSION['reset_token'], $_SESSION['reset_user_id'], $_SESSION['reset_expires']);
}

// Process password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate passwords
    if (empty($new_password) || empty($confirm_password)) {
        $error = 'Semua field harus diisi';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password minimal 6 karakter';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Password tidak cocok';
    } else {
        // Update password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $user_id = $_SESSION['reset_user_id'];

        $query = "UPDATE users SET password = ?, updated_at = NOW() WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);

        if (mysqli_stmt_execute($stmt)) {
            $success = 'Password berhasil diubah! Silakan login dengan password baru.';
            // Clear reset token
            unset($_SESSION['reset_token'], $_SESSION['reset_user_id'], $_SESSION['reset_expires']);
        } else {
            $error = 'Gagal mengubah password. Silakan coba lagi.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-5">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="bi bi-shield-lock text-primary" style="font-size: 3rem;"></i>
                            <h3 class="mt-2">Reset Password</h3>
                            <p class="text-muted">Masukkan password baru Anda</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                            <?php if (strpos($error, 'kadaluarsa') !== false || strpos($error, 'tidak valid') !== false): ?>
                                <div class="text-center">
                                    <a href="forgot_password.php" class="btn btn-primary">
                                        <i class="bi bi-arrow-clockwise"></i> Buat Permintaan Baru
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                            </div>
                            <div class="d-grid">
                                <a href="login.php" class="btn btn-primary">
                                    <i class="bi bi-box-arrow-in-right"></i> Login Sekarang
                                </a>
                            </div>
                        <?php elseif (!$error || (strpos($error, 'tidak cocok') !== false || strpos($error, 'minimal') !== false || strpos($error, 'diisi') !== false)): ?>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">Password Baru</label>
                                    <input type="password" class="form-control" id="new_password"
                                           name="new_password" required minlength="6">
                                    <small class="text-muted">Minimal 6 karakter</small>
                                </div>

                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                                    <input type="password" class="form-control" id="confirm_password"
                                           name="confirm_password" required minlength="6">
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Reset Password
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>

                        <hr class="my-4">

                        <div class="text-center">
                            <p class="mb-0">Sudah ingat password? <a href="login.php">Login di sini</a></p>
                            <p class="mt-2"><a href="index.php">Kembali ke Beranda</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
