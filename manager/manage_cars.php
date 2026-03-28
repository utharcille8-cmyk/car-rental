<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'manager') {
    header("Location: ../index.php");
    exit;
}

$success = '';
$error = '';

// Delete car
if(isset($_POST['delete_car'])) {
    $car_id = $_POST['car_id'] ?? 0;
    
    try {
        // Check if car has bookings
        $check = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE car_id = ?");
        $check->execute([$car_id]);
        $booking_count = $check->fetchColumn();
        
        if($booking_count > 0) {
            $error = "❌ Cannot delete car with existing bookings. Cancel or complete bookings first.";
        } else {
            // Get image path to delete file
            $img_stmt = $pdo->prepare("SELECT image_url FROM cars WHERE id = ?");
            $img_stmt->execute([$car_id]);
            $img = $img_stmt->fetch();
            
            if($img && file_exists($img['image_url'])) {
                unlink($img['image_url']);
            }
            
            $pdo->prepare("DELETE FROM cars WHERE id = ?")->execute([$car_id]);
            $success = "✅ Car deleted successfully!";
        }
    } catch(PDOException $e) {
        $error = "❌ Error deleting car: " . $e->getMessage();
    }
}

// Update car status
if(isset($_POST['update_status'])) {
    $car_id = $_POST['car_id'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    if(in_array($status, ['available', 'rented', 'maintenance'])) {
        try {
            $pdo->prepare("UPDATE cars SET status = ? WHERE id = ?")->execute([$status, $car_id]);
            $success = "✅ Car status updated successfully!";
        } catch(PDOException $e) {
            $error = "❌ Error updating status: " . $e->getMessage();
        }
    }
}

// Update car details
if(isset($_POST['update_car'])) {
    $car_id = $_POST['car_id'] ?? 0;
    $make = trim($_POST['make'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $year = $_POST['year'] ?? '';
    $price = $_POST['price'] ?? '';
    $description = trim($_POST['description'] ?? '');
    
    if($car_id && $make && $model && $year && $price) {
        try {
            $pdo->prepare("UPDATE cars SET make = ?, model = ?, year = ?, price_per_day = ?, description = ? WHERE id = ?")
                ->execute([$make, $model, $year, $price, $description, $car_id]);
            $success = "✅ Car details updated successfully!";
        } catch(PDOException $e) {
            $error = "❌ Error updating car: " . $e->getMessage();
        }
    }
}

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT * FROM cars WHERE 1=1";
$params = [];

if($filter_status !== 'all') {
    $sql .= " AND status = ?";
    $params[] = $filter_status;
}

if($search) {
    $sql .= " AND (make LIKE ? OR model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cars = $stmt->fetchAll();

// Get statistics
$total_cars = $pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();
$available_cars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'available'")->fetchColumn();
$rented_cars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'rented'")->fetchColumn();
$maintenance_cars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'maintenance'")->fetchColumn();
$total_value = $pdo->query("SELECT SUM(price_per_day) FROM cars WHERE status = 'available'")->fetchColumn() ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Cars - Manager Panel</title>
    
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
        
        .bg-gradient-yellow {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .bg-gradient-red {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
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
        
        .status-available {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .status-rented {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .status-maintenance {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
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
        
        .btn-delete {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
            color: white;
        }
        
        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
            color: white;
        }
        
        .btn-view {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            color: white;
        }
        
        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.4);
            color: white;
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
        
        /* Edit Modal */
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
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-state .icon {
            font-size: 5rem;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .empty-state h5 {
            color: #666;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #999;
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
            <h4><i class="fas fa-user-tie me-2"></i>Manager Panel</h4>
            <div class="subtitle">Welcome, <?= htmlspecialchars($_SESSION['name'] ?? 'Manager') ?></div>
        </div>
        <ul class="nav flex-column sidebar-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-chart-line"></i>
                    Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="add_car.php" class="nav-link">
                    <i class="fas fa-car"></i>
                    Add Car
                </a>
            </li>
            <li class="nav-item">
                <a href="manage_cars.php" class="nav-link active">
                    <i class="fas fa-cogs"></i>
                    Manage Cars
                </a>
            </li>
            <li class="nav-item">
                <a href="bookings.php" class="nav-link">
                    <i class="fas fa-calendar-check"></i>
                    Bookings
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
                    <i class="fas fa-cogs"></i>
                    Manage Cars
                </h2>
                <p>Edit, update, and manage your fleet inventory</p>
            </div>
            <a href="add_car.php" class="btn btn-success">
                <i class="fas fa-plus-circle me-2"></i>
                Add New Car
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
        <div class="row stats-row animate-on-scroll">
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="card-body">
                        <div class="icon bg-gradient-purple">
                            <i class="fas fa-car"></i>
                        </div>
                        <span class="number"><?= $total_cars ?></span>
                        <span class="label">Total Cars</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="card-body">
                        <div class="icon bg-gradient-green">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <span class="number"><?= $available_cars ?></span>
                        <span class="label">Available</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="card-body">
                        <div class="icon bg-gradient-yellow">
                            <i class="fas fa-key"></i>
                        </div>
                        <span class="number"><?= $rented_cars ?></span>
                        <span class="label">Rented</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="card-body">
                        <div class="icon bg-gradient-red">
                            <i class="fas fa-tools"></i>
                        </div>
                        <span class="number"><?= $maintenance_cars ?></span>
                        <span class="label">Maintenance</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="filter-card animate-on-scroll">
            <div class="card-header">
                <h5><i class="fas fa-filter me-2"></i>Filter Cars</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">
                            <i class="fas fa-search me-1"></i>
                            Search
                        </label>
                        <input type="text" 
                               name="search" 
                               class="form-control" 
                               placeholder="Search by make or model" 
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-tag me-1"></i>
                            Status
                        </label>
                        <select name="status" class="form-select">
                            <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All Status</option>
                            <option value="available" <?= $filter_status === 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="rented" <?= $filter_status === 'rented' ? 'selected' : '' ?>>Rented</option>
                            <option value="maintenance" <?= $filter_status === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-filter w-100">
                            <i class="fas fa-search me-1"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="manage_cars.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-redo me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Cars Table -->
        <div class="table-card animate-on-scroll">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>Fleet Inventory (<?= count($cars) ?>)</h5>
                <div>
                    <span class="badge bg-light text-dark">
                        <i class="fas fa-dollar-sign me-1"></i>
                        Daily Value: $<?= number_format($total_value, 2) ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Car</th>
                                <th>Year</th>
                                <th>Price/Day</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($cars) > 0): ?>
                                <?php foreach($cars as $car): ?>
                                <tr>
                                    <td><strong>#<?= $car['id'] ?></strong></td>
                                    <td>
                                        <div class="car-preview">
                                            <img src="<?= htmlspecialchars($car['image_url'] ?: '../assets/images/default_car.jpg') ?>" 
                                                 alt="<?= htmlspecialchars($car['make']) ?>">
                                            <div class="car-info">
                                                <span class="car-name">
                                                    <?= htmlspecialchars($car['make']) ?> <?= htmlspecialchars($car['model']) ?>
                                                </span>
                                                <span class="car-meta">
                                                    <i class="fas fa-align-left me-1"></i>
                                                    <?= htmlspecialchars(substr($car['description'], 0, 40)) ?>...
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?= $car['year'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong style="color: #28a745;">$<?= number_format($car['price_per_day'], 2) ?></strong>
                                    </td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                                            <select name="status" 
                                                    class="form-select form-select-sm" 
                                                    style="width: 140px;"
                                                    onchange="if(confirm('Update car status?')) this.form.submit()">
                                                <option value="available" <?= $car['status'] === 'available' ? 'selected' : '' ?>>🟢 Available</option>
                                                <option value="rented" <?= $car['status'] === 'rented' ? 'selected' : '' ?>>🟡 Rented</option>
                                                <option value="maintenance" <?= $car['status'] === 'maintenance' ? 'selected' : '' ?>>🔴 Maintenance</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <td>
                                        <!-- Edit Button -->
                                        <button type="button" 
                                                class="btn btn-action btn-edit btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editModal<?= $car['id'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <!-- View Button -->
                                        <a href="../car_details.php?id=<?= $car['id'] ?>" 
                                           class="btn btn-action btn-view btn-sm" 
                                           target="_blank">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        
                                        <!-- Delete Button -->
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                                            <button type="submit" 
                                                    name="delete_car" 
                                                    class="btn btn-action btn-delete btn-sm"
                                                    onclick="return confirm('⚠️ Are you sure you want to delete this car? This action cannot be undone!')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Edit Modal -->
                                <div class="modal fade" id="editModal<?= $car['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">
                                                        <i class="fas fa-edit me-2"></i>
                                                        Edit Car Details
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                                                    
                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">
                                                                <i class="fas fa-car me-1"></i> Make
                                                            </label>
                                                            <input type="text" 
                                                                   name="make" 
                                                                   class="form-control" 
                                                                   value="<?= htmlspecialchars($car['make']) ?>"
                                                                   required>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">
                                                                <i class="fas fa-tag me-1"></i> Model
                                                            </label>
                                                            <input type="text" 
                                                                   name="model" 
                                                                   class="form-control" 
                                                                   value="<?= htmlspecialchars($car['model']) ?>"
                                                                   required>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">
                                                                <i class="fas fa-calendar me-1"></i> Year
                                                            </label>
                                                            <input type="number" 
                                                                   name="year" 
                                                                   class="form-control" 
                                                                   value="<?= $car['year'] ?>"
                                                                   min="1900" 
                                                                   max="<?= date('Y') + 1 ?>"
                                                                   required>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">
                                                                <i class="fas fa-dollar-sign me-1"></i> Price Per Day
                                                            </label>
                                                            <input type="number" 
                                                                   name="price" 
                                                                   class="form-control" 
                                                                   value="<?= $car['price_per_day'] ?>"
                                                                   step="0.01" 
                                                                   min="0"
                                                                   required>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <label class="form-label">
                                                            <i class="fas fa-align-left me-1"></i> Description
                                                        </label>
                                                        <textarea name="description" 
                                                                  class="form-control" 
                                                                  rows="4"><?= htmlspecialchars($car['description']) ?></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times me-1"></i> Cancel
                                                    </button>
                                                    <button type="submit" name="update_car" class="btn btn-primary">
                                                        <i class="fas fa-save me-1"></i> Save Changes
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <div class="icon">
                                                <i class="fas fa-car"></i>
                                            </div>
                                            <h5>No Cars Found</h5>
                                            <p>Start by adding cars to your fleet</p>
                                            <a href="add_car.php" class="btn btn-success mt-3">
                                                <i class="fas fa-plus-circle me-2"></i> Add First Car
                                            </a>
                                        </div>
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
        
        document.querySelectorAll('.page-header, .stat-card, .filter-card, .table-card').forEach(el => {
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