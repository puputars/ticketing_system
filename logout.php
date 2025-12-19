<?php
session_start();

// Check if confirmed
if (isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout Confirmation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script>
        // Auto show modal on page load
        window.onload = function() {
            var myModal = new bootstrap.Modal(document.getElementById('logoutModal'));
            myModal.show();

            // Redirect back if modal is closed without logout
            document.getElementById('logoutModal').addEventListener('hidden.bs.modal', function () {
                if (!window.loggedOut) {
                    window.history.back();
                }
            });
        }

        function confirmLogout() {
            window.loggedOut = true;
            window.location.href = 'logout.php?confirm=yes';
        }
    </script>
</head>
<body>
    <!-- Logout Confirmation Modal -->
    <div class="modal fade" id="logoutModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-box-arrow-right"></i> Konfirmasi Logout
                    </h5>
                </div>
                <div class="modal-body text-center py-4">
                    <i class="bi bi-question-circle text-warning" style="font-size: 4rem;"></i>
                    <h5 class="mt-3">Apakah Anda yakin ingin keluar?</h5>
                    <p class="text-muted">Anda akan keluar dari sistem</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Batal
                    </button>
                    <button type="button" class="btn btn-danger" onclick="confirmLogout()">
                        <i class="bi bi-box-arrow-right"></i> Ya, Logout
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
