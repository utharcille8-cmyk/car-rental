<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$success = '';
$error = '';

// Update booking status
if(isset($_POST['update_booking'])) {
    $booking_id = $_POST['booking_id'] ?? 0;
    $new_status = $_POST['status'] ?? '';
    
    if($booking_id > 0 && in_array($new_status, ['pending', 'confirmed', 'completed', 'cancelled'])) {
        try {
            $check_stmt = $pdo->prepare("SELECT status, car_id FROM bookings WHERE id = ?");
            $check_stmt->execute([$booking_id]);
            $current = $check_stmt->fetch();
            
            if($current) {
                $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?")->execute([$new_status, $booking_id]);
                
                // If cancelled, make car available again
                if($new_status === 'cancelled' && $current['status'] !== 'cancelled') {
                    $pdo->prepare("UPDATE cars SET status = 'available' WHERE id = ?")->execute([$current['car_id']]);
                }
                
                // If confirmed from pending, make sure car is rented
                if($new_status === 'confirmed' && $current['status'] === 'pending') {
                    $pdo->prepare("UPDATE cars SET status = 'rented' WHERE id = ?")->execute([$current['car_id']]);
                }
                
                $success = "✅ Booking status updated successfully!";
            }
        } catch(PDOException $e) {
            $error = "❌ Error updating booking: " . $e->getMessage();
        }
    }
}

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$date_filter = $_GET['date_filter'] ?? '';

// Build query
$sql = "SELECT b.*, u.name as user_name, u.email as user_email, c.make, c.model, c.image_url 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        JOIN cars c ON b.car_id = c.id 
        WHERE 1=1";
$params = [];

if($filter_status !== 'all') {
    $sql .= " AND b.status = ?";
    $params[] = $filter_status;
}

if($search) {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR c.make LIKE ? OR c.model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if($date_filter) {
    if($date_filter === 'today') {
        $sql .= " AND DATE(b.created_at) = CURDATE()";
    } elseif($date_filter === 'week') {
        $sql .= " AND YEARWEEK(b.created_at) = YEARWEEK(NOW())";
    } elseif($date_filter === 'month') {
        $sql .= " AND MONTH(b.created_at) = MONTH(NOW())";
    }
}

$sql .= " ORDER BY b.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Get statistics
$total_bookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$pending_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
$confirmed_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn();
$completed_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();
$cancelled_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'")->fetchColumn();
$total_revenue = $pdo->query("SELECT SUM(total_price) FROM bookings WHERE status IN ('confirmed', 'completed')")->fetchColumn() ?? 0;
$pending_revenue = $pdo->query("SELECT SUM(total_price) FROM bookings WHERE status = 'pending'")->fetchColumn() ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage All Bookings - Admin Panel</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: #f8f9fa;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-header h4 {
            color: white;
            font-weight: 700;
            margin: 0;
            font-size: 1.3rem;
        }
        
        .sidebar-header .subtitle {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.85rem;
            margin-top: 5px;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-menu .nav-item {
            margin: 5px 15px;
        }
        
        .sidebar-menu .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        
        .sidebar-menu .nav-link i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }
        
        .sidebar-menu .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar-menu .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }
        
        .sidebar-menu .nav-link.logout {
            color: #ff6b6b;
        }
        
        .sidebar-menu .nav-link.logout:hover {
            background: rgba(255, 107, 107, 0.2);
        }
        
        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 40px;
            min-height: 100vh;
        }
        
        /* Page Header */
        .page-header {
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-header h2 {
            font-weight: 700;
            color: #333;
            display: flex;
            align-items: center;
            margin: 0;
        }
        
        .page-header h2 i {
            margin-right: 15px;
            color: #1e3c72;
        }
        
        .page-header p {
            color: #666;
            margin: 5px 0 0 0;
        }
        
        /* Stats Cards */
        .stats-row {
            margin-bottom: 30px;
        }
        
        .stat-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        
        .stat-card .card-body {
            padding: 25px;
        }
        
        .stat-card .icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            margin-bottom: 15px;
        }
        
        .stat-card .number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #333;
            display: block;
            margin-bottom: 5px;
        }
        
        .stat-card .label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .bg-gradient-purple {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .bg-gradient-yellow {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .bg-gradient-green {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .bg-gradient-blue {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }
        
        .bg-gradient-red {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
        }
        
        /* Revenue Card */
        .revenue-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .revenue-card .icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.9;
        }
        
        .revenue-card .amount {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .revenue-card .label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        /* Filter Card */
        .filter-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            background: white;
        }
        
        .filter-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 20px 25px;
        }
        
        .filter-card .card-header h5 {
            color: white;
            font-weight: 600;
            margin: 0;
        }
        
        .filter-card .card-body {
            padding: 25px;
        }
        
        /* Table Card */
        .table-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            background: white;
        }
        
        .table-card .card-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border: none;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-card .card-header h5 {
            color: white;
            font-weight: 600;
            margin: 0;
        }
        
        .table-card .card-body {
            padding: 0;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            margin: 0;
        }
        
        .table thead th {
            background: #f8f9fa;
            color: #333;
            font-weight: 600;
            padding: 15px;
            border: none;
            white-space: nowrap;
        }
        
        .table tbody td {
            padding: 15px;
            vertical-align: middle;
            border-color: #e1e1e1;
        }
        
        .table tbody tr {
            transition: all 0.3s ease;
        }
        
        .table tbody tr:hover {
            background: #f8f9fa;
        }
        
        /* Car Preview */
        .car-preview {
            display: flex;
            align-items: center;
        }
        
        .car-preview img {
            width: 70px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .car-preview .car-info {
            display: flex;
            flex-direction: column;
        }
        
        .car-preview .car-name {
            font-weight: 600;
            color: #333;
        }
        
        .car-preview .car-meta {
            font-size: 0.85rem;
            color: #666;
        }
        
        /* User Info */
        .user-info {
            display: flex;
            flex-direction: column;
        }
        
        .user-info .name {
            font-weight: 600;
            color: #333;
        }
        
        .user-info .email {
            font-size: 0.85rem;
            color: #666;
        }
        
        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
            color: white;
        }
        
        .status-pending {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .status-confirmed {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .status-completed {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }
        
        .status-cancelled {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
        }
        
        /* Form Styles */
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e1e1e1;
            padding: 12px 15px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-filter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }
        
        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        /* Alerts */
        .alert {
            border-radius: 15px;
            border: none;
            font-size: 0.95rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-on-scroll {
            animation: fadeInUp 0.6s ease forwards;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                width: 100%;
                position: relative;
                min-height: auto;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .stats-row .col-md-3 {
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-shield-alt me-2"></i>Admin Panel</h4>
            <div class="subtitle">Welcome, <?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?></div>
        </div>
        <ul class="nav flex-column sidebar-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-chart-line"></i>
                    Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="managers.php" class="nav-link">
                    <i class="fas fa-user-tie"></i>
                    Manage Managers
                </a>
            </li>
            <li class="nav-item">
                <a href="users.php" class="nav-link">
                    <i class="fas fa-users"></i>
                    All Users
                </a>
            </li>
            <li class="nav-item">
                <a href="cars.php" class="nav-link">
                    <i class="fas fa-car"></i>
                    Manage Cars
                </a>
            </li>
            <li class="nav-item">
                <a href="bookings.php" class="nav-link active">
                    <i class="fas fa-calendar-check"></i>
                    All Bookings
                </a>
            </li>
            <li class="nav-item">
                <a href="reviews.php" class="nav-link">
                    <i class="fas fa-star"></i>
                    Reviews
                </a>
            </li>
            <li class="nav-item mt-4">
                <a href="../logout.php" class="nav-link logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header animate-on-scroll">
            <div>
                <h2>
                    <i class="fas fa-calendar-alt"></i>
                    Manage All Bookings
                </h2>
                <p>View and manage all customer reservations across the system</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>

        <!-- Revenue Card -->
        <div class="revenue-card animate-on-scroll">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="amount">$<?= number_format($total_revenue, 2) ?></div>
                    <div class="label">Total Revenue (Confirmed + Completed)</div>
                </div>
                <div class="col-md-4 text-md-end">
                    <div style="font-size: 1.2rem; opacity: 0.9;">
                        <div class="mb-2">
                            <i class="fas fa-clock me-2"></i>
                            Pending Revenue: $<?= number_format($pending_revenue, 2) ?>
                        </div>
                        <div>
                            <i class="fas fa-chart-line me-2"></i>
                            Total Bookings: <?= $total_bookings ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="row stats-row">
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-purple">
                            <i class="fas fa-calendar"></i>
                        </div>
                        <span class="number"><?= $total_bookings ?></span>
                        <span class="label">Total Bookings</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-yellow">
                            <i class="fas fa-clock"></i>
                        </div>
                        <span class="number"><?= $pending_bookings ?></span>
                        <span class="label">Pending</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-green">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <span class="number"><?= $confirmed_bookings ?></span>
                        <span class="label">Confirmed</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-blue">
                            <i class="fas fa-star"></i>
                        </div>
                        <span class="number"><?= $completed_bookings ?></span>
                        <span class="label">Completed</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="filter-card animate-on-scroll">
            <div class="card-header">
                <h5><i class="fas fa-filter me-2"></i>Filter Bookings</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-search me-1"></i>
                            Search
                        </label>
                        <input type="text" 
                               name="search" 
                               class="form-control" 
                               placeholder="Customer or car" 
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">
                            <i class="fas fa-tag me-1"></i>
                            Status
                        </label>
                        <select name="status" class="form-select">
                            <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All Status</option>
                            <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="confirmed" <?= $filter_status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">
                            <i class="fas fa-calendar me-1"></i>
                            Date
                        </label>
                        <select name="date_filter" class="form-select">
                            <option value="" <?= empty($date_filter) ? 'selected' : '' ?>>All Time</option>
                            <option value="today" <?= $date_filter === 'today' ? 'selected' : '' ?>>Today</option>
                            <option value="week" <?= $date_filter === 'week' ? 'selected' : '' ?>>This Week</option>
                            <option value="month" <?= $date_filter === 'month' ? 'selected' : '' ?>>This Month</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-filter w-100">
                            <i class="fas fa-search me-1"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="bookings.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-redo me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bookings Table -->
        <div class="table-card animate-on-scroll">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>All Bookings (<?= count($bookings) ?>)</h5>
                <div>
                    <span class="badge bg-light text-dark">
                        <i class="fas fa-download me-1"></i>
                        Export Available
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Car</th>
                                <th>Dates</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($bookings) > 0): ?>
                                <?php foreach($bookings as $booking): ?>
                                <tr>
                                    <td>
                                        <strong>#<?= $booking['id'] ?></strong>
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <span class="name"><?= htmlspecialchars($booking['user_name']) ?></span>
                                            <span class="email"><?= htmlspecialchars($booking['user_email']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="car-preview">
                                            <img src="<?= htmlspecialchars($booking['image_url'] ?: '../assets/images/default_car.jpg') ?>" 
                                                 alt="<?= htmlspecialchars($booking['make']) ?>">
                                            <span class="car-name">
                                                <?= htmlspecialchars($booking['make']) ?> <?= htmlspecialchars($booking['model']) ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <div><i class="fas fa-calendar-alt me-1 text-primary"></i><?= $booking['start_date'] ?></div>
                                            <div><i class="fas fa-calendar-check me-1 text-success"></i><?= $booking['end_date'] ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong style="color: #28a745;">$<?= number_format($booking['total_price'], 2) ?></strong>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $booking['status'] ?>">
                                            <i class="fas fa-circle me-1"></i>
                                            <?= ucfirst($booking['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                                            <select name="status" 
                                                    class="form-select form-select-sm" 
                                                    style="width: 140px;"
                                                    onchange="if(confirm('Update booking status?')) this.form.submit()">
                                                <option value="pending" <?= $booking['status'] === 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                                                <option value="confirmed" <?= $booking['status'] === 'confirmed' ? 'selected' : '' ?>>✅ Confirmed</option>
                                                <option value="completed" <?= $booking['status'] === 'completed' ? 'selected' : '' ?>>⭐ Completed</option>
                                                <option value="cancelled" <?= $booking['status'] === 'cancelled' ? 'selected' : '' ?>>❌ Cancelled</option>
                                            </select>
                                            <input type="hidden" name="update_booking" value="1">
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <i class="fas fa-inbox" style="font-size: 4rem; color: #ddd; margin-bottom: 20px;"></i>
                                        <h5 class="text-muted">No bookings found</h5>
                                        <p class="text-muted">Try adjusting your filters</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Animate elements on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if(entry.isIntersecting) {
                    entry.target.classList.add('animate-on-scroll');
                }
            });
        }, observerOptions);
        
        document.querySelectorAll('.page-header, .stat-card, .filter-card, .table-card, .revenue-card').forEach(el => {
            observer.observe(el);
        });
        
        // Image error handling
        document.querySelectorAll('.car-preview img').forEach(img => {
            img.onerror = function() {
                this.src = '../assets/images/default_car.jpg';
            };
        });
    </script>
</body>
</html>