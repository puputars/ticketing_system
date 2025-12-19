<?php
// General helper functions

// Sanitize input
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Check user role
function check_role($role) {
    if (!is_logged_in()) {
        return false;
    }
    return $_SESSION['role'] == $role;
}

// Redirect function
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Format currency
function format_currency($amount) {
    if ($amount === null || $amount === '') {
        return 'Rp 0';
    }
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

// Format date
function format_date($date) {
    return date('d/m/Y', strtotime($date));
}

// Format datetime
function format_datetime($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}

// Generate unique order number
function generate_order_number() {
    return 'ORD' . date('Ymd') . rand(1000, 9999);
}

// Generate unique ticket code
function generate_ticket_code() {
    return 'TIK' . date('Ymd') . rand(100000, 999999);
}

// Upload file function
function upload_file($file, $upload_path) {
    $target_dir = $upload_path;
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $new_filename = uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;

    // Check file size
    if ($file["size"] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File terlalu besar. Maksimal 5MB'];
    }

    // Allow certain file formats
    $allowed_extensions = array("jpg", "jpeg", "png", "gif");
    if (!in_array($file_extension, $allowed_extensions)) {
        return ['success' => false, 'message' => 'Format file tidak diizinkan. Hanya JPG, JPEG, PNG, GIF'];
    }

    // Upload file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ['success' => true, 'filename' => $new_filename];
    } else {
        return ['success' => false, 'message' => 'Gagal upload file'];
    }
}

// Delete file function
function delete_file($filename, $upload_path) {
    $file_path = $upload_path . $filename;
    if (file_exists($file_path)) {
        unlink($file_path);
        return true;
    }
    return false;
}

// Pagination function
function paginate($total_records, $records_per_page, $current_page) {
    $total_pages = ceil($total_records / $records_per_page);
    $offset = ($current_page - 1) * $records_per_page;

    return [
        'total_pages' => $total_pages,
        'offset' => $offset,
        'current_page' => $current_page
    ];
}

// Alert message function
function set_message($message, $type = 'success') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

function show_message() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        $type = $_SESSION['message_type'];

        echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">';
        echo $message;
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';

        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
}
?>
