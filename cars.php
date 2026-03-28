<?php 
session_start();
require_once 'config/db.php'; 

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? 'available';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'price_asc';

// Build query
$sql = "SELECT * FROM cars WHERE 1=1";
$params = [];

if($search) {
    $sql .= " AND (make LIKE ? OR model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if($status) {
    $sql .= " AND status = ?";
    $params[] = $status;
}

if($min_price) {
    $sql .= " AND price_per_day >= ?";
    $params[] = $min_price;
}

if($max_price) {
    $sql .= " AND price_per_day <= ?";
    $params[] = $max_price;
}

// Sorting
switch($sort) {
    case 'price_asc':
        $sql .= " ORDER BY price_per_day ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY price_per_day DESC";
        break;
    case 'newest':
        $sql .= " ORDER BY year DESC";
        break;
    case 'oldest':
        $sql .= " ORDER BY year ASC";
        break;
    default:
        $sql .= " ORDER BY price_per_day ASC";
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $cars = [];
    error_log("Cars Query Error: " . $e->getMessage());
}

// Get statistics
try {
    $total_cars = $pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();
    $available_cars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status='available'")->fetchColumn();
} catch(PDOException $e) {
    $total_cars = 0;
    $available_cars = 0;
}

// Helper function to fix image path
function fixImagePath($image_url) {
    if(empty($image_url)) {
        return 'assets/images/default_car.jpg';
    }
    
    // Remove ../ if present (fix manager upload path)
    $image_url = str_replace('../', '', $image_url);
    
    // Check if file exists
    if(!file_exists($image_url)) {
        return 'assets/images/default_car.jpg';
    }
    
    return $image_url;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Cars - Car Rental System</title>
    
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
        
        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%) !important;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .nav-link:hover {
            color: white !important;
        }
        
        .nav-link.active {
            color: #ffc107 !important;
        }
        
        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 80px 0 60px;
            color: white;
            text-align: center;
            margin-bottom: -50px;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,138.7C960,139,1056,117,1152,106.7C1248,96,1344,96,1392,96L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
        }
        
        .page-header h1 {
            font-weight: 800;
            font-size: 3rem;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }
        
        .page-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        .page-header .icon {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.9;
        }
        
        /* Stats Bar */
        .stats-bar {
            background: white;
            padding: 30px 0;
            margin-top: -50px;
            position: relative;
            z-index: 10;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            border-radius: 15px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
        }
        
        .stat-item .number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #667eea;
            display: block;
        }
        
        .stat-item .label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Main Container */
        .cars-container {
            padding: 80px 0 60px;
        }
        
        /* Filter Section */
        .filter-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 40px;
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
            background: white;
        }
        
        .form-label {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
            font-size: 0.9rem;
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
        
        .btn-filter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
            color: white;
        }
        
        .btn-reset {
            background: #6c757d;
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }
        
        .btn-reset:hover {
            background: #5a6268;
            color: white;
        }
        
        /* Car Cards */
        .car-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            height: 100%;
            background: white;
        }
        
        .car-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        
        .car-card .card-img-wrapper {
            position: relative;
            overflow: hidden;
            height: 220px;
        }
        
        .car-card .card-img-top {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: all 0.5s ease;
        }
        
        .car-card:hover .card-img-top {
            transform: scale(1.1);
        }
        
        .car-card .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            color: white;
            z-index: 10;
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
        
        .car-card .card-body {
            padding: 25px;
        }
        
        .car-card .car-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }
        
        .car-card .car-title i {
            color: #667eea;
            margin-right: 10px;
        }
        
        .car-card .car-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e1e1e1;
        }
        
        .car-card .car-meta span {
            color: #666;
            font-size: 0.9rem;
        }
        
        .car-card .car-meta span i {
            margin-right: 5px;
            color: #667eea;
        }
        
        .car-card .car-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 20px;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .car-card .car-price {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .car-card .price {
            font-size: 1.8rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .car-card .price span {
            font-size: 0.9rem;
            color: #999;
            font-weight: 400;
        }
        
        .car-card .btn-view {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 10px 25px;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .car-card .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }
        
        .empty-state .icon {
            font-size: 5rem;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: #333;
            margin-bottom: 15px;
        }
        
        .empty-state p {
            color: #666;
            margin-bottom: 25px;
        }
        
        /* Footer */
        footer {
            background: #1a1a2e;
            color: white;
            padding: 60px 0 30px;
            margin-top: 80px;
        }
        
        footer .copyright {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 40px;
            padding-top: 30px;
            text-align: center;
            color: rgba(255, 255, 255, 0.6);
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
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }
            
            .page-header {
                padding: 60px 0 40px;
            }
            
            .cars-container {
                padding: 40px 0;
            }
            
            .stat-item .number {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-car me-2"></i>
                RentCar
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home me-1"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="cars.php">
                            <i class="fas fa-car me-1"></i> Cars
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">
                            <i class="fas fa-envelope me-1"></i> Contact
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="ai_assistant/chatbot.php">
                            <i class="fas fa-robot me-1"></i> AI Assistant
                        </a>
                    </li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="booking.php">
                                <i class="fas fa-calendar-check me-1"></i> My Bookings
                            </a>
                        </li>
                        <?php if($_SESSION['role'] === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link text-warning" href="admin/dashboard.php">
                                    <i class="fas fa-cog me-1"></i> Admin Panel
                                </a>
                            </li>
                        <?php elseif($_SESSION['role'] === 'manager'): ?>
                            <li class="nav-item">
                                <a class="nav-link text-info" href="manager/dashboard.php">
                                    <i class="fas fa-user-tie me-1"></i> Manager Panel
                                </a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link text-danger" href="logout.php">
                                <i class="fas fa-sign-out-alt me-1"></i> Logout
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">
                                <i class="fas fa-sign-in-alt me-1"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">
                                <i class="fas fa-user-plus me-1"></i> Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <header class="page-header">
        <div class="container">
            <div class="icon">
                <i class="fas fa-car-side"></i>
            </div>
            <h1>Browse Our Fleet</h1>
            <p>Find the perfect car for your journey from our premium selection</p>
        </div>
    </header>

    <!-- Main Content -->
    <div class="cars-container">
        <div class="container">
            
            <!-- Stats Bar -->
            <div class="stats-bar mb-5">
                <div class="row">
                    <div class="col-md-4">
                        <div class="stat-item">
                            <span class="number"><?= $total_cars ?></span>
                            <span class="label"><i class="fas fa-car me-1"></i> Total Cars</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-item">
                            <span class="number"><?= $available_cars ?></span>
                            <span class="label"><i class="fas fa-check-circle me-1"></i> Available</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-item">
                            <span class="number"><?= count($cars) ?></span>
                            <span class="label"><i class="fas fa-search me-1"></i> Showing</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-card animate-on-scroll">
                <div class="card-header">
                    <h5><i class="fas fa-filter me-2"></i>Filter & Search Cars</h5>
                </div>
                <div class="card-body">
                    <form method="GET" id="filterForm">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label for="search" class="form-label">
                                    <i class="fas fa-search me-1"></i> Search
                                </label>
                                <input type="text" 
                                       name="search" 
                                       id="search" 
                                       class="form-control" 
                                       placeholder="Make or Model" 
                                       value="<?= htmlspecialchars($search) ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">
                                    <i class="fas fa-tag me-1"></i> Status
                                </label>
                                <select name="status" id="status" class="form-select">
                                    <option value="">All Status</option>
                                    <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
                                    <option value="rented" <?= $status === 'rented' ? 'selected' : '' ?>>Rented</option>
                                    <option value="maintenance" <?= $status === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="min_price" class="form-label">
                                    <i class="fas fa-dollar-sign me-1"></i> Min Price
                                </label>
                                <input type="number" 
                                       name="min_price" 
                                       id="min_price" 
                                       class="form-control" 
                                       placeholder="$0" 
                                       value="<?= htmlspecialchars($min_price) ?>"
                                       min="0">
                            </div>
                            <div class="col-md-2">
                                <label for="max_price" class="form-label">
                                    <i class="fas fa-dollar-sign me-1"></i> Max Price
                                </label>
                                <input type="number" 
                                       name="max_price" 
                                       id="max_price" 
                                       class="form-control" 
                                       placeholder="$500" 
                                       value="<?= htmlspecialchars($max_price) ?>"
                                       min="0">
                            </div>
                            <div class="col-md-2">
                                <label for="sort" class="form-label">
                                    <i class="fas fa-sort me-1"></i> Sort By
                                </label>
                                <select name="sort" id="sort" class="form-select">
                                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                                </select>
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-filter w-100">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mt-3 text-end">
                            <a href="cars.php" class="btn btn-reset">
                                <i class="fas fa-redo me-1"></i> Reset Filters
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Cars Grid -->
            <?php if(count($cars) > 0): ?>
            <div class="row">
                <?php foreach($cars as $car): ?>
                    <?php 
                    // Fix image path
                    $image_url = fixImagePath($car['image_url']);
                    ?>
                <div class="col-md-6 col-lg-4 col-xl-3 mb-4">
                    <div class="car-card animate-on-scroll">
                        <div class="card-img-wrapper">
                            <img src="<?= htmlspecialchars($image_url) ?>" 
                                 class="card-img-top" 
                                 alt="<?= htmlspecialchars($car['make']) ?>"
                                 onerror="this.src='https://via.placeholder.com/300x200?text=No+Image+Available'">
                            <span class="status-badge status-<?= $car['status'] ?>">
                                <i class="fas fa-circle me-1"></i>
                                <?= ucfirst($car['status']) ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <h5 class="car-title">
                                <i class="fas fa-car"></i>
                                <?= htmlspecialchars($car['make']) ?> <?= htmlspecialchars($car['model']) ?>
                            </h5>
                            
                            <div class="car-meta">
                                <span><i class="fas fa-calendar"></i> <?= $car['year'] ?></span>
                                <span><i class="fas fa-cog"></i> Auto</span>
                                <span><i class="fas fa-gas-pump"></i> Petrol</span>
                            </div>
                            
                            <p class="car-description">
                                <?= htmlspecialchars(substr($car['description'], 0, 80)) ?>...
                            </p>
                            
                            <div class="car-price">
                                <div class="price">
                                    $<?= number_format($car['price_per_day'], 0) ?>
                                    <span>/ day</span>
                                </div>
                            </div>
                            
                            <a href="car_details.php?id=<?= $car['id'] ?>" class="btn btn-view w-100">
                                <i class="fas fa-eye me-1"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state animate-on-scroll">
                <div class="icon">
                    <i class="fas fa-car-crash"></i>
                </div>
                <h3>No Cars Found</h3>
                <p>We couldn't find any cars matching your search criteria. Try adjusting your filters.</p>
                <a href="cars.php" class="btn btn-filter">
                    <i class="fas fa-redo me-2"></i> Clear All Filters
                </a>
            </div>
            <?php endif; ?>
            
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-car me-2"></i> RentCar</h5>
                    <p class="text-muted">Your trusted partner for quality car rentals. We provide the best vehicles at the best prices.</p>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-muted text-decoration-none">Home</a></li>
                        <li><a href="cars.php" class="text-muted text-decoration-none">Browse Cars</a></li>
                        <li><a href="booking.php" class="text-muted text-decoration-none">My Bookings</a></li>
                        <li><a href="contact.php" class="text-muted text-decoration-none">Contact Us</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Contact Info</h5>
                    <ul class="list-unstyled text-muted">
                        <li><i class="fas fa-map-marker-alt me-2"></i> 123 Rental Street, City</li>
                        <li><i class="fas fa-phone me-2"></i> +1 234 567 8900</li>
                        <li><i class="fas fa-envelope me-2"></i> support@rentcar.com</li>
                    </ul>
                </div>
            </div>
            <div class="copyright">
                <p class="mb-0">&copy; 2024 Car Rental System. All Rights Reserved. | Designed with <i class="fas fa-heart text-danger"></i></p>
            </div>
        </div>
    </footer>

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
        
        document.querySelectorAll('.car-card, .filter-card, .empty-state').forEach(el => {
            observer.observe(el);
        });
        
        // Price validation
        document.getElementById('filterForm').addEventListener('submit', function(e) {
            const minPrice = document.getElementById('min_price').value;
            const maxPrice = document.getElementById('max_price').value;
            
            if(minPrice && maxPrice && parseFloat(minPrice) > parseFloat(maxPrice)) {
                e.preventDefault();
                alert('❌ Minimum price cannot be greater than maximum price');
                return false;
            }
        });
        
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if(target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
</body>
</html>