<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Get all active events
$query = "SELECT e.*, ec.category_name, u.full_name as organizer_name,
          (SELECT MIN(price) FROM tickets WHERE event_id = e.event_id) as min_price
          FROM events e
          JOIN event_categories ec ON e.category_id = ec.category_id
          JOIN users u ON e.organizer_id = u.user_id
          WHERE e.status = 'active' AND e.event_date >= CURDATE()
          ORDER BY e.event_date ASC";
$result = mysqli_query($conn, $query);

// Get categories for filter
$categories_query = "SELECT * FROM event_categories ORDER BY category_name ASC";
$categories_result = mysqli_query($conn, $categories_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Beranda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-ticket-perforated"></i> <?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Beranda</a>
                    </li>
                    <?php if (is_logged_in()): ?>
                        <?php if (check_role('admin')): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="admin/dashboard.php">Dashboard Admin</a>
                            </li>
                        <?php elseif (check_role('organizer')): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="organizer/dashboard.php">Dashboard Organizer</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="customer/cart.php">
                                    <i class="bi bi-cart"></i> Keranjang
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="customer/orders.php">Pesanan Saya</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i> <?php echo $_SESSION['full_name']; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="profile.php">Profil</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="bg-light py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="display-4 fw-bold">Temukan Event Favoritmu</h1>
                    <p class="lead">Pesan tiket event konser, seminar, olahraga, dan lainnya dengan mudah</p>
                </div>
                <div class="col-md-6">
                    <img src="assets/images/hero.svg" alt="Hero" class="img-fluid" onerror="this.style.display='none'">
                </div>
            </div>
        </div>
    </section>

    <!-- Search & Filter Section -->
    <section class="py-4 bg-white border-bottom">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <input type="text" class="form-control" id="searchEvent" placeholder="Cari event...">
                </div>
                <div class="col-md-4">
                    <select class="form-select" id="filterCategory">
                        <option value="">Semua Kategori</option>
                        <?php while ($cat = mysqli_fetch_assoc($categories_result)): ?>
                            <option value="<?php echo $cat['category_id']; ?>">
                                <?php echo $cat['category_name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" onclick="filterEvents()">
                        <i class="bi bi-search"></i> Cari
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Events Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="mb-4">Event Tersedia</h2>
            <?php show_message(); ?>
            <div class="row" id="eventsContainer">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($event = mysqli_fetch_assoc($result)): ?>
                        <div class="col-md-4 mb-4 event-card" data-category="<?php echo $event['category_id']; ?>">
                            <div class="card h-100 shadow-sm">
                                <?php if ($event['image']): ?>
                                    <img src="uploads/events/<?php echo $event['image']; ?>"
                                         class="card-img-top" alt="<?php echo $event['event_name']; ?>"
                                         style="height: 200px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="card-img-top bg-secondary d-flex align-items-center justify-content-center"
                                         style="height: 200px;">
                                        <i class="bi bi-calendar-event text-white" style="font-size: 3rem;"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="card-body">
                                    <span class="badge bg-primary mb-2"><?php echo $event['category_name']; ?></span>
                                    <h5 class="card-title"><?php echo $event['event_name']; ?></h5>
                                    <p class="card-text text-muted small">
                                        <i class="bi bi-calendar"></i> <?php echo format_date($event['event_date']); ?>
                                        <?php echo date('H:i', strtotime($event['event_time'])); ?><br>
                                        <i class="bi bi-geo-alt"></i> <?php echo $event['location']; ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="text-primary fw-bold">
                                            Mulai <?php echo format_currency($event['min_price']); ?>
                                        </span>
                                        <a href="customer/event_detail.php?id=<?php echo $event['event_id']; ?>"
                                           class="btn btn-sm btn-primary">Detail</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="bi bi-info-circle"></i> Belum ada event tersedia saat ini.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p>&copy; 2025 <?php echo SITE_NAME; ?>. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
