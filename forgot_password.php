<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$error = '';
$success = '';
$reset_link = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = clean_input($_POST['email']);

    // Check if email exists
    $query = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Save token to database (you may need to create password_resets table)
        // For now, we'll just generate the link
        $_SESSION['reset_token'] = $token;
        $_SESSION['reset_user_id'] = $user['user_id'];
        $_SESSION['reset_expires'] = $expires;

        $reset_link = SITE_URL . '/reset_password.php?token=' . $token;
        $success = 'Link reset password berhasil dibuat!';
    } else {
        $error = 'Email tidak ditemukan';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - <?php echo SITE_NAME; ?></title>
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
                            <i class="bi bi-key text-primary" style="font-size: 3rem;"></i>
                            <h3 class="mt-2">Lupa Password?</h3>
                            <p class="text-muted">Masukkan email Anda untuk reset password</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                            </div>

                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6>Link Reset Password:</h6>
                                    <div class="input-group mb-3">
                                        <input type="text" class="form-control" id="resetLink"
                                               value="<?php echo $reset_link; ?>" readonly>
                                        <button class="btn btn-primary" onclick="copyLink()">
                                            <i class="bi bi-clipboard"></i> Copy
                                        </button>
                                    </div>
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle"></i>
                                        Link akan kadaluarsa dalam 1 jam. Copy link ini dan paste di browser untuk reset password.
                                    </small>
                                </div>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-arrow-clockwise"></i> Reset Password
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
    <script>
        function copyLink() {
            var copyText = document.getElementById("resetLink");
            copyText.select();
            copyText.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(copyText.value);

            alert("Link berhasil di-copy!");
        }
    </script>
</body>
</html>
