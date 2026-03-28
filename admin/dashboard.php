<?php
session_start();
require_once '../config/db.php';

/* =========================
   SECURITY CHECK
========================= */
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$admin_name = $_SESSION['name'] ?? "Administrator";
$admin_email = $_SESSION['email'] ?? "admin@rental.com";

/* =========================
   SAFE STATISTICS
========================= */
function getStat($pdo, $sql) {
    try {
        $stmt = $pdo->query($sql);
        return $stmt ? $stmt->fetchColumn() : 0;
    } catch(PDOException $e) {
        return 0;
    }
}

// User Statistics
$total_users = getStat($pdo, "SELECT COUNT(*) FROM users");
$admin_users = getStat($pdo, "SELECT COUNT(*) FROM users WHERE role = 'admin'");
$manager_users = getStat($pdo, "SELECT COUNT(*) FROM users WHERE role = 'manager'");
$customer_users = getStat($pdo, "SELECT COUNT(*) FROM users WHERE role = 'customer'");

// Car Statistics
$total_cars = getStat($pdo, "SELECT COUNT(*) FROM cars");
$available_cars = getStat($pdo, "SELECT COUNT(*) FROM cars WHERE status = 'available'");
$rented_cars = getStat($pdo, "SELECT COUNT(*) FROM cars WHERE status = 'rented'");
$maintenance_cars = getStat($pdo, "SELECT COUNT(*) FROM cars WHERE status = 'maintenance'");

// Booking Statistics
$total_bookings = getStat($pdo, "SELECT COUNT(*) FROM bookings");
$pending_bookings = getStat($pdo, "SELECT COUNT(*) FROM bookings WHERE status = 'pending'");
$confirmed_bookings = getStat($pdo, "SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'");
$completed_bookings = getStat($pdo, "SELECT COUNT(*) FROM bookings WHERE status = 'completed'");
$cancelled_bookings = getStat($pdo, "SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'");

// Revenue Statistics
$total_revenue = getStat($pdo, "SELECT SUM(total_price) FROM bookings WHERE status IN ('confirmed', 'completed')") ?? 0;
$pending_revenue = getStat($pdo, "SELECT SUM(total_price) FROM bookings WHERE status = 'pending'") ?? 0;
$today_bookings = getStat($pdo, "SELECT COUNT(*) FROM bookings WHERE DATE(created_at) = CURDATE()");
$today_revenue = getStat($pdo, "SELECT SUM(total_price) FROM bookings WHERE DATE(created_at) = CURDATE() AND status IN ('confirmed', 'completed')") ?? 0;

// Reviews Statistics
$total_reviews = getStat($pdo, "SELECT COUNT(*) FROM reviews");
$avg_rating = getStat($pdo, "SELECT AVG(rating) FROM reviews") ?? 0;

// Contact Messages Statistics
try {
    $total_messages = $pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
    $unread_messages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();
    
    // Get recent messages
    $recent_messages_stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 3");
    $recent_messages = $recent_messages_stmt->fetchAll();
} catch(PDOException $e) {
    $total_messages = 0;
    $unread_messages = 0;
    $recent_messages = [];
}

/* =========================
   RECENT BOOKINGS
========================= */
try {
    $recent_stmt = $pdo->query("
        SELECT b.id, u.name as user_name, c.make, c.model, b.total_price, b.status, b.created_at 
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN cars c ON b.car_id = c.id
        ORDER BY b.created_at DESC
        LIMIT 5
    ");
} catch(PDOException $e) {
    $recent_stmt = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Car Rental System</title>
    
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
            justify-content: space-between;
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
        
        .sidebar-menu .badge {
            background: #ff6b6b;
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 10px;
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
        
        .admin-badge {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 500;
        }
        
        /* Stats Cards */
        .stats-row {
            margin-bottom: 30px;
        }
        
        .stat-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        
        .stat-card .card-body {
            padding: 25px;
        }
        
        .stat-card .icon {
            width: 70px;
            height: 70px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            margin-bottom: 20px;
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
            font-weight: 500;
        }
        
        .stat-card .change {
            font-size: 0.85rem;
            margin-top: 10px;
        }
        
        .change.positive {
            color: #28a745;
        }
        
        .change.negative {
            color: #dc3545;
        }
        
        .bg-gradient-purple {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .bg-gradient-green {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .bg-gradient-blue {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }
        
        .bg-gradient-yellow {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .bg-gradient-orange {
            background: linear-gradient(135deg, #ff6b6b 0%, #feca57 100%);
        }
        
        .bg-gradient-red {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
        }
        
        .bg-gradient-pink {
            background: linear-gradient(135deg, #fd79a8 0%, #e84393 100%);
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
        
        /* Content Cards */
        .content-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            background: white;
            margin-bottom: 30px;
        }
        
        .content-card .card-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border: none;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .content-card .card-header h5 {
            color: white;
            font-weight: 600;
            margin: 0;
        }
        
        .content-card .card-body {
            padding: 25px;
        }
        
        /* Table Styles */
        .table {
            margin: 0;
        }
        
        .table thead th {
            background: #f8f9fa;
            color: #333;
            font-weight: 600;
            padding: 15px;
            border: none;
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
        
        /* Quick Actions */
        .quick-actions {
            margin-bottom: 30px;
        }
        
        .action-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            color: inherit;
        }
        
        .action-card .card-body {
            padding: 25px;
            text-align: center;
        }
        
        .action-card .icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin: 0 auto 15px;
        }
        
        .action-card .title {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .action-card .subtitle {
            color: #666;
            font-size: 0.85rem;
        }
        
        /* Message Preview */
        .message-preview {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
            transition: all 0.3s ease;
        }
        
        .message-preview:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .message-preview.unread {
            border-left-color: #fd79a8;
            background: linear-gradient(135deg, #fff0f6 0%, #ffe3e3 100%);
        }
        
        .message-preview .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .message-preview .sender {
            font-weight: 600;
            color: #333;
        }
        
        .message-preview .message-time {
            font-size: 0.85rem;
            color: #999;
        }
        
        .message-preview .message-excerpt {
            color: #666;
            font-size: 0.9rem;
            margin: 0;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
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
            
            .admin-badge {
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>
    
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-shield-alt me-2"></i>Admin Panel</h4>
            <div class="subtitle">Welcome, <?= htmlspecialchars($admin_name) ?></div>
        </div>
        <ul class="nav flex-column sidebar-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link active">
                    <span><i class="fas fa-chart-line"></i> Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="managers.php" class="nav-link">
                    <span><i class="fas fa-user-tie"></i> Manage Managers</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="users.php" class="nav-link">
                    <span><i class="fas fa-users"></i> All Users</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="cars.php" class="nav-link">
                    <span><i class="fas fa-car"></i> Manage Cars</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="bookings.php" class="nav-link">
                    <span><i class="fas fa-calendar-check"></i> All Bookings</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="reviews.php" class="nav-link">
                    <span><i class="fas fa-star"></i> Reviews</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="contact_messages.php" class="nav-link">
                    <span><i class="fas fa-envelope"></i> Messages</span>
                    <?php if($unread_messages > 0): ?>
                        <span class="badge"><?= $unread_messages ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item mt-4">
                <a href="../logout.php" class="nav-link logout">
                    <span><i class="fas fa-sign-out-alt"></i> Logout</span>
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
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </h2>
                <p>Complete overview of your car rental business</p>
            </div>
            <div class="admin-badge">
                <i class="fas fa-crown me-2"></i>
                Administrator
            </div>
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
                            Pending: $<?= number_format($pending_revenue, 2) ?>
                        </div>
                        <div>
                            <i class="fas fa-calendar-day me-2"></i>
                            Today: $<?= number_format($today_revenue, 2) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Row 1 -->
        <div class="row stats-row">
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-purple">
                            <i class="fas fa-users"></i>
                        </div>
                        <span class="number"><?= $total_users ?></span>
                        <span class="label">Total Users</span>
                        <div class="change positive">
                            <i class="fas fa-user-shield me-1"></i>
                            <?= $admin_users ?> Admins, <?= $manager_users ?> Managers
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-green">
                            <i class="fas fa-car"></i>
                        </div>
                        <span class="number"><?= $total_cars ?></span>
                        <span class="label">Total Cars</span>
                        <div class="change positive">
                            <i class="fas fa-check-circle me-1"></i>
                            <?= $available_cars ?> Available
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-blue">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <span class="number"><?= $total_bookings ?></span>
                        <span class="label">Total Bookings</span>
                        <div class="change positive">
                            <i class="fas fa-clock me-1"></i>
                            <?= $pending_bookings ?> Pending
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-pink">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <span class="number"><?= $total_messages ?></span>
                        <span class="label">Messages</span>
                        <div class="change <?= $unread_messages > 0 ? 'negative' : 'positive' ?>">
                            <i class="fas fa-envelope me-1"></i>
                            <?= $unread_messages ?> Unread
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Row 2 - Detailed -->
        <div class="row stats-row">
            <div class="col-md-2 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body text-center">
                        <span class="number" style="font-size: 2rem;"><?= $admin_users ?></span>
                        <span class="label">Admins</span>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body text-center">
                        <span class="number" style="font-size: 2rem;"><?= $manager_users ?></span>
                        <span class="label">Managers</span>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body text-center">
                        <span class="number" style="font-size: 2rem;"><?= $customer_users ?></span>
                        <span class="label">Customers</span>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body text-center">
                        <span class="number" style="font-size: 2rem;"><?= $rented_cars ?></span>
                        <span class="label">Rented</span>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body text-center">
                        <span class="number" style="font-size: 2rem;"><?= $maintenance_cars ?></span>
                        <span class="label">Maintenance</span>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body text-center">
                        <span class="number" style="font-size: 2rem;"><?= $today_bookings ?></span>
                        <span class="label">Today</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h4 class="mb-3"><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</h4>
            <div class="row">
                <div class="col-md-3 col-6">
                    <a href="managers.php" class="action-card animate-on-scroll">
                        <div class="card-body">
                            <div class="icon bg-gradient-purple">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <div class="title">Add Manager</div>
                            <div class="subtitle">Create admin account</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3 col-6">
                    <a href="cars.php" class="action-card animate-on-scroll">
                        <div class="card-body">
                            <div class="icon bg-gradient-green">
                                <i class="fas fa-car"></i>
                            </div>
                            <div class="title">Manage Cars</div>
                            <div class="subtitle">Edit fleet inventory</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3 col-6">
                    <a href="bookings.php" class="action-card animate-on-scroll">
                        <div class="card-body">
                            <div class="icon bg-gradient-blue">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="title">View Bookings</div>
                            <div class="subtitle">Manage reservations</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3 col-6">
                    <a href="contact_messages.php" class="action-card animate-on-scroll">
                        <div class="card-body">
                            <div class="icon bg-gradient-pink">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="title">View Messages</div>
                            <div class="subtitle"><?= $unread_messages ?> unread</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Messages -->
        <?php if(count($recent_messages) > 0): ?>
        <div class="content-card animate-on-scroll">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-envelope me-2"></i>Recent Messages</h5>
                <a href="contact_messages.php" class="btn btn-sm btn-light">View All (<?= $total_messages ?>)</a>
            </div>
            <div class="card-body">
                <?php foreach($recent_messages as $message): ?>
                <div class="message-preview <?= ($message['status'] ?? 'unread') === 'unread' ? 'unread' : '' ?>">
                    <div class="message-header">
                        <div class="sender">
                            <i class="fas fa-user me-2"></i>
                            <?= htmlspecialchars($message['name']) ?>
                            <?php if(($message['status'] ?? 'unread') === 'unread'): ?>
                                <span class="badge bg-danger ms-2">New</span>
                            <?php endif; ?>
                        </div>
                        <div class="message-time">
                            <i class="fas fa-clock me-1"></i>
                            <?= date('M d, h:i A', strtotime($message['created_at'])) ?>
                        </div>
                    </div>
                    <p class="message-excerpt">
                        <?= htmlspecialchars(substr($message['message'], 0, 100)) ?>...
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent Bookings -->
        <div class="content-card animate-on-scroll">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-clock me-2"></i>Recent Bookings</h5>
                <a href="bookings.php" class="btn btn-sm btn-light">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Car</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($recent_stmt && $recent_stmt->rowCount() > 0): ?>
                                <?php while($row = $recent_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                <tr>
                                    <td><strong>#<?= $row['id'] ?></strong></td>
                                    <td><?= htmlspecialchars($row['user_name']) ?></td>
                                    <td><?= htmlspecialchars($row['make']) ?> <?= htmlspecialchars($row['model']) ?></td>
                                    <td><strong>$<?= number_format($row['total_price'], 2) ?></strong></td>
                                    <td>
                                        <span class="status-badge status-<?= $row['status'] ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox me-2"></i>No recent bookings
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- System Info & Booking Status -->
        <div class="row">
            <div class="col-md-6">
                <div class="content-card animate-on-scroll">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle me-2"></i>System Information</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="py-2 border-bottom">
                                <i class="fas fa-user me-2 text-primary"></i>
                                Logged in as: <strong><?= htmlspecialchars($admin_name) ?></strong>
                            </li>
                            <li class="py-2 border-bottom">
                                <i class="fas fa-envelope me-2 text-success"></i>
                                Email: <strong><?= htmlspecialchars($admin_email) ?></strong>
                            </li>
                            <li class="py-2 border-bottom">
                                <i class="fas fa-id-badge me-2 text-warning"></i>
                                Role: <strong>Administrator</strong>
                            </li>
                            <li class="py-2 border-bottom">
                                <i class="fas fa-clock me-2 text-info"></i>
                                Session Started: <strong><?= date('h:i A') ?></strong>
                            </li>
                            <li class="py-2">
                                <i class="fas fa-calendar me-2 text-danger"></i>
                                Today: <strong><?= date('F d, Y') ?></strong>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="content-card animate-on-scroll">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie me-2"></i>Booking Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="p-3 bg-warning bg-opacity-10 rounded">
                                    <h3 class="text-warning mb-0"><?= $pending_bookings ?></h3>
                                    <small>Pending</small>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="p-3 bg-success bg-opacity-10 rounded">
                                    <h3 class="text-success mb-0"><?= $confirmed_bookings ?></h3>
                                    <small>Confirmed</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-info bg-opacity-10 rounded">
                                    <h3 class="text-info mb-0"><?= $completed_bookings ?></h3>
                                    <small>Completed</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-danger bg-opacity-10 rounded">
                                    <h3 class="text-danger mb-0"><?= $cancelled_bookings ?></h3>
                                    <small>Cancelled</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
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
        
        document.querySelectorAll('.stat-card, .content-card, .action-card, .revenue-card, .message-preview').forEach(el => {
            observer.observe(el);
        });
        
        // Auto-refresh stats every 60 seconds (optional)
        setInterval(function() {
            location.reload();
        }, 60000);
        
        // Add hover effect to sidebar links
        document.querySelectorAll('.sidebar-menu .nav-link').forEach(link => {
            link.addEventListener('mouseenter', function() {
                this.style.transform = 'translateX(5px)';
            });
            
            link.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0)';
            });
        });
    </script>
</body>
</html>