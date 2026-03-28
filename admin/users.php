<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$success = '';
$error = '';

// Delete User
if(isset($_POST['delete_user'])) {
    $user_id = $_POST['user_id'] ?? 0;
    
    if($user_id == $_SESSION['user_id']) {
        $error = "❌ You cannot delete your own account";
    } else {
        try {
            // Check if user has bookings
            $check = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
            $check->execute([$user_id]);
            $booking_count = $check->fetchColumn();
            
            if($booking_count > 0) {
                $error = "❌ Cannot delete user with existing bookings. Cancel or complete bookings first.";
            } else {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
                $success = "✅ User deleted successfully!";
            }
        } catch(PDOException $e) {
            $error = "❌ Database error: " . $e->getMessage();
        }
    }
}

// Update User Role
if(isset($_POST['update_role'])) {
    $user_id = $_POST['user_id'] ?? 0;
    $new_role = $_POST['new_role'] ?? '';
    
    if($user_id == $_SESSION['user_id'] && $new_role !== 'admin') {
        $error = "❌ You cannot change your own role from admin";
    } elseif(in_array($new_role, ['admin', 'manager', 'customer'])) {
        try {
            $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$new_role, $user_id]);
            $success = "✅ User role updated successfully!";
        } catch(PDOException $e) {
            $error = "❌ Database error: " . $e->getMessage();
        }
    }
}

// Reset User Password
if(isset($_POST['reset_password'])) {
    $user_id = $_POST['user_id'] ?? 0;
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if($new_password !== $confirm_password) {
        $error = "❌ Passwords do not match";
    } elseif(strlen($new_password) >= 6) {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed_password, $user_id]);
            $success = "✅ Password reset successfully!";
        } catch(PDOException $e) {
            $error = "❌ Database error: " . $e->getMessage();
        }
    } else {
        $error = "❌ Password must be at least 6 characters";
    }
}

// Get filter
$filter_role = $_GET['role'] ?? 'all';
$search = $_GET['search'] ?? '';

// Get users
$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if($filter_role !== 'all') {
    $sql .= " AND role = ?";
    $params[] = $filter_role;
}

if($search) {
    $sql .= " AND (name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";

$users_stmt = $pdo->prepare($sql);
$users_stmt->execute($params);
$users = $users_stmt->fetchAll();

// Get statistics
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$admin_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$manager_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'manager'")->fetchColumn();
$customer_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Users - Admin Panel</title>
    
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
        
        .bg-gradient-danger {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
        }
        
        .bg-gradient-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }
        
        .bg-gradient-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
        
        /* Form Styles */
        .form-label {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-label i {
            margin-right: 5px;
            color: #667eea;
        }
        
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
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
            color: white;
        }
        
        /* Table Styles */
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
        
        /* User Avatar */
        .user-avatar {
            display: flex;
            align-items: center;
        }
        
        .user-avatar .avatar-circle {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            margin-right: 12px;
            font-size: 1.1rem;
        }
        
        .user-avatar .user-info {
            display: flex;
            flex-direction: column;
        }
        
        .user-avatar .user-name {
            font-weight: 600;
            color: #333;
        }
        
        .user-avatar .user-email {
            font-size: 0.85rem;
            color: #666;
        }
        
        /* Status Badges */
        .role-badge {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
            color: white;
        }
        
        .role-admin {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
        }
        
        .role-manager {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }
        
        .role-customer {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        /* Action Buttons */
        .btn-action {
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            border: none;
            margin: 2px;
        }
        
        .btn-role {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-role:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .btn-password {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            color: white;
        }
        
        .btn-password:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 193, 7, 0.4);
            color: white;
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
            color: white;
        }
        
        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
            color: white;
        }
        
        /* Modal Styles */
        .modal-content {
            border-radius: 20px;
            border: none;
        }
        
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px 20px 0 0;
            border: none;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .modal-body {
            padding: 30px;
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
            
            .page-header .btn {
                margin-top: 15px;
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
                <a href="create_account.php" class="nav-link">
                    <i class="fas fa-user-plus"></i>
                    Create Account
                </a>
            </li>
            <li class="nav-item">
                <a href="managers.php" class="nav-link">
                    <i class="fas fa-user-tie"></i>
                    Manage Managers
                </a>
            </li>
            <li class="nav-item">
                <a href="users.php" class="nav-link active">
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
                <a href="bookings.php" class="nav-link">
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
                    <i class="fas fa-users"></i>
                    All Users
                </h2>
                <p>Manage all user accounts in the system</p>
            </div>
            <a href="create_account.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>
                Create New Account
            </a>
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
                            <i class="fas fa-users"></i>
                        </div>
                        <span class="number"><?= $total_users ?></span>
                        <span class="label">Total Users</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-danger">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <span class="number"><?= $admin_users ?></span>
                        <span class="label">Admins</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-info">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <span class="number"><?= $manager_users ?></span>
                        <span class="label">Managers</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-success">
                            <i class="fas fa-user"></i>
                        </div>
                        <span class="number"><?= $customer_users ?></span>
                        <span class="label">Customers</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="filter-card animate-on-scroll">
            <div class="card-header">
                <h5><i class="fas fa-filter me-2"></i>Filter Users</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">
                            <i class="fas fa-search me-1"></i>
                            Search
                        </label>
                        <input type="text" 
                               name="search" 
                               class="form-control" 
                               placeholder="Search by name or email" 
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-tag me-1"></i>
                            Role
                        </label>
                        <select name="role" class="form-select" onchange="this.form.submit()">
                            <option value="all" <?= $filter_role === 'all' ? 'selected' : '' ?>>All Roles</option>
                            <option value="admin" <?= $filter_role === 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="manager" <?= $filter_role === 'manager' ? 'selected' : '' ?>>Manager</option>
                            <option value="customer" <?= $filter_role === 'customer' ? 'selected' : '' ?>>Customer</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-1"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <a href="users.php" class="btn btn-secondary w-100">
                            <i class="fas fa-redo me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Users Table -->
        <div class="content-card animate-on-scroll">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>User List (<?= count($users) ?> users)</h5>
                <div>
                    <span class="badge bg-light text-dark">
                        <i class="fas fa-database me-1"></i>
                        Last Updated: <?= date('M d, Y h:i A') ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Role</th>
                                <th>Created Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($users) > 0): ?>
                                <?php foreach($users as $user): ?>
                                <tr>
                                    <td><strong>#<?= $user['id'] ?></strong></td>
                                    <td>
                                        <div class="user-avatar">
                                            <div class="avatar-circle bg-gradient-purple">
                                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                            </div>
                                            <div class="user-info">
                                                <span class="user-name"><?= htmlspecialchars($user['name']) ?></span>
                                                <span class="user-email"><?= htmlspecialchars($user['email']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="role-badge role-<?= $user['role'] ?>">
                                            <i class="fas fa-<?= $user['role'] === 'admin' ? 'user-shield' : ($user['role'] === 'manager' ? 'user-tie' : 'user') ?> me-1"></i>
                                            <?= ucfirst($user['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?= date('M d, Y', strtotime($user['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <!-- Change Role Button -->
                                        <button type="button" 
                                                class="btn btn-action btn-role btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#roleModal<?= $user['id'] ?>">
                                            <i class="fas fa-user-tag"></i>
                                        </button>
                                        
                                        <!-- Reset Password Button -->
                                        <button type="button" 
                                                class="btn btn-action btn-password btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#passwordModal<?= $user['id'] ?>">
                                            <i class="fas fa-key"></i>
                                        </button>
                                        
                                        <!-- Delete Button -->
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" 
                                                    name="delete_user" 
                                                    class="btn btn-action btn-delete btn-sm"
                                                    onclick="return confirm('⚠️ Are you sure you want to delete this user? This action cannot be undone!')"
                                                    <?= $user['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Change Role Modal -->
                                <div class="modal fade" id="roleModal<?= $user['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">
                                                        <i class="fas fa-user-tag me-2"></i>
                                                        Change User Role
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                    <div class="alert alert-info">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        User: <strong><?= htmlspecialchars($user['name']) ?></strong>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">
                                                            <i class="fas fa-user-tag"></i>
                                                            Current Role
                                                        </label>
                                                        <input type="text" 
                                                               class="form-control" 
                                                               value="<?= ucfirst($user['role']) ?>" 
                                                               disabled>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">
                                                            <i class="fas fa-exchange-alt"></i>
                                                            New Role
                                                        </label>
                                                        <select name="new_role" class="form-select" required>
                                                            <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>👨‍💼 Admin</option>
                                                            <option value="manager" <?= $user['role'] === 'manager' ? 'selected' : '' ?>>👔 Manager</option>
                                                            <option value="customer" <?= $user['role'] === 'customer' ? 'selected' : '' ?>>👤 Customer</option>
                                                        </select>
                                                    </div>
                                                    <?php if($user['id'] == $_SESSION['user_id']): ?>
                                                    <div class="alert alert-warning">
                                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                                        You cannot change your own role from admin
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times me-1"></i> Cancel
                                                    </button>
                                                    <button type="submit" name="update_role" class="btn btn-primary" <?= $user['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
                                                        <i class="fas fa-save me-1"></i> Save Changes
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Password Reset Modal -->
                                <div class="modal fade" id="passwordModal<?= $user['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">
                                                        <i class="fas fa-key me-2"></i>
                                                        Reset Password
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                    <div class="alert alert-info">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        User: <strong><?= htmlspecialchars($user['name']) ?></strong><br>
                                                        <i class="fas fa-envelope me-2"></i>
                                                        Email: <strong><?= htmlspecialchars($user['email']) ?></strong>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">
                                                            <i class="fas fa-lock"></i>
                                                            New Password <span class="text-danger">*</span>
                                                        </label>
                                                        <input type="password" 
                                                               name="new_password" 
                                                               class="form-control" 
                                                               required 
                                                               minlength="6"
                                                               placeholder="Min 6 characters">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">
                                                            <i class="fas fa-lock"></i>
                                                            Confirm Password <span class="text-danger">*</span>
                                                        </label>
                                                        <input type="password" 
                                                               name="confirm_password" 
                                                               class="form-control" 
                                                               required 
                                                               minlength="6"
                                                               placeholder="Re-enter password">
                                                    </div>
                                                    <div class="alert alert-warning">
                                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                                        The user will need to use this new password to login
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times me-1"></i> Cancel
                                                    </button>
                                                    <button type="submit" name="reset_password" class="btn btn-warning">
                                                        <i class="fas fa-key me-1"></i> Reset Password
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <i class="fas fa-users" style="font-size: 4rem; color: #ddd; margin-bottom: 20px;"></i>
                                        <h5 class="text-muted">No users found</h5>
                                        <p class="text-muted">Try adjusting your filters</p>
                                        <a href="users.php" class="btn btn-primary">
                                            <i class="fas fa-redo me-1"></i> Reset Filters
                                        </a>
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
        
        document.querySelectorAll('.page-header, .stat-card, .filter-card, .content-card').forEach(el => {
            observer.observe(el);
        });
        
        // Password confirmation validation
        document.querySelectorAll('form:has(input[name="confirm_password"])').forEach(form => {
            form.addEventListener('submit', function(e) {
                const password = this.querySelector('input[name="new_password"]')?.value;
                const confirmPassword = this.querySelector('input[name="confirm_password"]')?.value;
                
                if(password && confirmPassword && password !== confirmPassword) {
                    e.preventDefault();
                    alert('❌ Passwords do not match!');
                    return false;
                }
            });
        });
        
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