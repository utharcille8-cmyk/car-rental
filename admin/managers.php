<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$success = '';
$error = '';

// Add new manager
if(isset($_POST['add_manager'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if(empty($name) || empty($email) || empty($password)) {
        $error = "❌ All fields are required";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "❌ Invalid email format";
    } elseif(strlen($password) < 6) {
        $error = "❌ Password must be at least 6 characters";
    } else {
        try {
            // Check if email exists
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            
            if($check->fetch()) {
                $error = "❌ Email already exists";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'manager')")
                    ->execute([$name, $email, $hashed_password]);
                $success = "✅ Manager added successfully!";
            }
        } catch(PDOException $e) {
            $error = "❌ Database error: " . $e->getMessage();
        }
    }
}

// Delete manager
if(isset($_POST['delete_manager'])) {
    $manager_id = $_POST['manager_id'] ?? 0;
    
    if($manager_id == $_SESSION['user_id']) {
        $error = "❌ You cannot delete your own account";
    } else {
        try {
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'manager'")
                ->execute([$manager_id]);
            $success = "✅ Manager deleted successfully!";
        } catch(PDOException $e) {
            $error = "❌ Error deleting manager: " . $e->getMessage();
        }
    }
}

// Update manager
if(isset($_POST['update_manager'])) {
    $manager_id = $_POST['manager_id'] ?? 0;
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if($manager_id && $name && $email) {
        try {
            $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ? AND role = 'manager'")
                ->execute([$name, $email, $manager_id]);
            $success = "✅ Manager updated successfully!";
        } catch(PDOException $e) {
            $error = "❌ Error updating manager: " . $e->getMessage();
        }
    }
}

// Reset password
if(isset($_POST['reset_password'])) {
    $manager_id = $_POST['manager_id'] ?? 0;
    $new_password = $_POST['new_password'] ?? '';
    
    if(strlen($new_password) >= 6) {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'manager'")
                ->execute([$hashed_password, $manager_id]);
            $success = "✅ Password reset successfully!";
        } catch(PDOException $e) {
            $error = "❌ Error resetting password: " . $e->getMessage();
        }
    } else {
        $error = "❌ Password must be at least 6 characters";
    }
}

// Get all managers
$managers_stmt = $pdo->query("SELECT * FROM users WHERE role = 'manager' ORDER BY created_at DESC");
$managers = $managers_stmt->fetchAll();

// Get statistics
$total_managers = count($managers);
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_admins = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$total_customers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Managers - Admin Panel</title>
    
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
        
        .bg-gradient-green {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .bg-gradient-blue {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }
        
        .bg-gradient-orange {
            background: linear-gradient(135deg, #ff6b6b 0%, #feca57 100%);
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 20px 25px;
        }
        
        .content-card .card-header h5 {
            color: white;
            font-weight: 600;
            margin: 0;
        }
        
        .content-card .card-body {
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
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e1e1e1;
            padding: 12px 15px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-add {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }
        
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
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
        
        .btn-edit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-edit:hover {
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
                <a href="managers.php" class="nav-link active">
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
                    <i class="fas fa-user-tie"></i>
                    Manage Managers
                </h2>
                <p>Create, edit, and manage manager accounts</p>
            </div>
            <button class="btn btn-add" data-bs-toggle="modal" data-bs-target="#addManagerModal">
                <i class="fas fa-plus-circle me-2"></i>
                Add New Manager
            </button>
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
                        <div class="icon bg-gradient-blue">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <span class="number"><?= $total_admins ?></span>
                        <span class="label">Admins</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-green">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <span class="number"><?= $total_managers ?></span>
                        <span class="label">Managers</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-orange">
                            <i class="fas fa-user"></i>
                        </div>
                        <span class="number"><?= $total_customers ?></span>
                        <span class="label">Customers</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Managers Table -->
        <div class="content-card animate-on-scroll">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>All Managers (<?= $total_managers ?>)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($managers) > 0): ?>
                                <?php foreach($managers as $manager): ?>
                                <tr>
                                    <td><strong>#<?= $manager['id'] ?></strong></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-gradient-purple rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                 style="width: 40px; height: 40px; color: white; font-weight: 600;">
                                                <?= strtoupper(substr($manager['name'], 0, 1)) ?>
                                            </div>
                                            <span><?= htmlspecialchars($manager['name']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($manager['email']) ?></td>
                                    <td>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?= date('M d, Y', strtotime($manager['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <!-- Edit Button -->
                                        <button type="button" 
                                                class="btn btn-action btn-edit btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editModal<?= $manager['id'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <!-- Password Reset Button -->
                                        <button type="button" 
                                                class="btn btn-action btn-password btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#passwordModal<?= $manager['id'] ?>">
                                            <i class="fas fa-key"></i>
                                        </button>
                                        
                                        <!-- Delete Button -->
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="manager_id" value="<?= $manager['id'] ?>">
                                            <button type="submit" 
                                                    name="delete_manager" 
                                                    class="btn btn-action btn-delete btn-sm"
                                                    onclick="return confirm('⚠️ Are you sure you want to delete this manager? This action cannot be undone!')"
                                                    <?= $manager['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Edit Modal -->
                                <div class="modal fade" id="editModal<?= $manager['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">
                                                        <i class="fas fa-edit me-2"></i>
                                                        Edit Manager
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="manager_id" value="<?= $manager['id'] ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">
                                                            <i class="fas fa-user"></i>
                                                            Full Name
                                                        </label>
                                                        <input type="text" 
                                                               name="name" 
                                                               class="form-control" 
                                                               value="<?= htmlspecialchars($manager['name']) ?>"
                                                               required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">
                                                            <i class="fas fa-envelope"></i>
                                                            Email Address
                                                        </label>
                                                        <input type="email" 
                                                               name="email" 
                                                               class="form-control" 
                                                               value="<?= htmlspecialchars($manager['email']) ?>"
                                                               required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times me-1"></i> Cancel
                                                    </button>
                                                    <button type="submit" name="update_manager" class="btn btn-primary">
                                                        <i class="fas fa-save me-1"></i> Save Changes
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Password Reset Modal -->
                                <div class="modal fade" id="passwordModal<?= $manager['id'] ?>" tabindex="-1">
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
                                                    <input type="hidden" name="manager_id" value="<?= $manager['id'] ?>">
                                                    <div class="alert alert-info">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        Manager: <strong><?= htmlspecialchars($manager['name']) ?></strong>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">
                                                            <i class="fas fa-lock"></i>
                                                            New Password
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
                                                            Confirm Password
                                                        </label>
                                                        <input type="password" 
                                                               name="confirm_password" 
                                                               class="form-control" 
                                                               required 
                                                               minlength="6"
                                                               placeholder="Re-enter password">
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
                                        <i class="fas fa-user-tie" style="font-size: 4rem; color: #ddd; margin-bottom: 20px;"></i>
                                        <h5 class="text-muted">No managers found</h5>
                                        <p class="text-muted">Add your first manager to get started</p>
                                        <button class="btn btn-add" data-bs-toggle="modal" data-bs-target="#addManagerModal">
                                            <i class="fas fa-plus-circle me-2"></i> Add Manager
                                        </button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Manager Modal -->
    <div class="modal fade" id="addManagerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-user-plus me-2"></i>
                            Add New Manager
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-user"></i>
                                Full Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   name="name" 
                                   class="form-control" 
                                   required 
                                   placeholder="John Doe">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-envelope"></i>
                                Email Address <span class="text-danger">*</span>
                            </label>
                            <input type="email" 
                                   name="email" 
                                   class="form-control" 
                                   required 
                                   placeholder="manager@rental.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-lock"></i>
                                Password <span class="text-danger">*</span>
                            </label>
                            <input type="password" 
                                   name="password" 
                                   class="form-control" 
                                   required 
                                   minlength="6"
                                   placeholder="Min 6 characters">
                            <div class="form-text">
                                <i class="fas fa-info-circle me-1"></i>
                                Password must be at least 6 characters
                            </div>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Manager Permissions:</strong><br>
                            • Manage cars (add, edit, delete)<br>
                            • View and manage bookings<br>
                            • Update car status<br>
                            • View reports
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" name="add_manager" class="btn btn-add">
                            <i class="fas fa-user-plus me-1"></i> Add Manager
                        </button>
                    </div>
                </form>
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
        
        document.querySelectorAll('.page-header, .stat-card, .content-card').forEach(el => {
            observer.observe(el);
        });
        
        // Password confirmation validation
        document.querySelectorAll('form[name*="reset_password"], form:has(input[name="confirm_password"])').forEach(form => {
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