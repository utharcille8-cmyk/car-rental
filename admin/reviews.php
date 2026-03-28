<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$success = '';
$error = '';

// Delete review
if(isset($_POST['delete_review'])) {
    $review_id = $_POST['review_id'] ?? 0;
    
    try {
        $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$review_id]);
        $success = "✅ Review deleted successfully!";
    } catch(PDOException $e) {
        $error = "❌ Error deleting review: " . $e->getMessage();
    }
}

// Get filter parameters
$filter_rating = $_GET['rating'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT r.*, u.name as user_name, u.email as user_email, c.make, c.model, c.image_url 
        FROM reviews r 
        JOIN users u ON r.user_id = u.id 
        JOIN cars c ON r.car_id = c.id 
        WHERE 1=1";
$params = [];

if($filter_rating !== 'all') {
    $sql .= " AND r.rating = ?";
    $params[] = $filter_rating;
}

if($search) {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR c.make LIKE ? OR c.model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

// Get statistics
$total_reviews = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$avg_rating = $pdo->query("SELECT AVG(rating) FROM reviews")->fetchColumn() ?? 0;
$five_star = $pdo->query("SELECT COUNT(*) FROM reviews WHERE rating = 5")->fetchColumn();
$four_star = $pdo->query("SELECT COUNT(*) FROM reviews WHERE rating = 4")->fetchColumn();
$three_star = $pdo->query("SELECT COUNT(*) FROM reviews WHERE rating = 3")->fetchColumn();
$two_star = $pdo->query("SELECT COUNT(*) FROM reviews WHERE rating = 2")->fetchColumn();
$one_star = $pdo->query("SELECT COUNT(*) FROM reviews WHERE rating = 1")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reviews - Admin Panel</title>
    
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
        
        /* Rating Progress Bars */
        .rating-breakdown {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .rating-breakdown h5 {
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .rating-bar {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
        }
        
        .rating-bar .stars {
            width: 80px;
            color: #ffc107;
            font-size: 1.1rem;
        }
        
        .rating-bar .progress {
            flex: 1;
            margin: 0 15px;
            height: 10px;
            border-radius: 10px;
            background: #e9ecef;
        }
        
        .rating-bar .progress-bar {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            border-radius: 10px;
        }
        
        .rating-bar .count {
            width: 50px;
            text-align: right;
            font-weight: 600;
            color: #666;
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
        
        /* Content Card */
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
        
        /* Review Card */
        .review-card {
            border: 1px solid #e1e1e1;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            background: white;
            transition: all 0.3s ease;
        }
        
        .review-card:hover {
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e1e1e1;
        }
        
        .reviewer-info {
            display: flex;
            align-items: center;
        }
        
        .reviewer-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.2rem;
            margin-right: 15px;
        }
        
        .reviewer-details .name {
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }
        
        .reviewer-details .email {
            font-size: 0.85rem;
            color: #666;
        }
        
        .review-rating {
            color: #ffc107;
            font-size: 1.2rem;
            margin-bottom: 10px;
        }
        
        .review-car {
            display: flex;
            align-items: center;
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        
        .review-car img {
            width: 60px;
            height: 40px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 12px;
        }
        
        .review-car .car-name {
            font-weight: 600;
            color: #333;
        }
        
        .review-comment {
            color: #555;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        .review-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #e1e1e1;
        }
        
        .review-date {
            color: #999;
            font-size: 0.85rem;
        }
        
        .review-date i {
            margin-right: 5px;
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
        
        /* Action Buttons */
        .btn-action {
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn-view {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-view:hover {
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
                <a href="bookings.php" class="nav-link">
                    <i class="fas fa-calendar-check"></i>
                    All Bookings
                </a>
            </li>
            <li class="nav-item">
                <a href="reviews.php" class="nav-link active">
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
                    <i class="fas fa-star"></i>
                    Manage Reviews
                </h2>
                <p>View and moderate customer reviews and ratings</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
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
                            <i class="fas fa-star"></i>
                        </div>
                        <span class="number"><?= $total_reviews ?></span>
                        <span class="label">Total Reviews</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-yellow">
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                        <span class="number"><?= number_format($avg_rating, 1) ?></span>
                        <span class="label">Average Rating</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-green">
                            <i class="fas fa-smile"></i>
                        </div>
                        <span class="number"><?= $five_star ?></span>
                        <span class="label">5 Star Reviews</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card animate-on-scroll">
                    <div class="card-body">
                        <div class="icon bg-gradient-red">
                            <i class="fas fa-frown"></i>
                        </div>
                        <span class="number"><?= $one_star ?></span>
                        <span class="label">1 Star Reviews</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rating Breakdown -->
        <div class="rating-breakdown animate-on-scroll">
            <h5><i class="fas fa-chart-bar me-2"></i>Rating Breakdown</h5>
            
            <div class="rating-bar">
                <div class="stars">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
                <div class="progress">
                    <div class="progress-bar" style="width: <?= $total_reviews > 0 ? ($five_star / $total_reviews * 100) : 0 ?>%"></div>
                </div>
                <div class="count"><?= $five_star ?></div>
            </div>
            
            <div class="rating-bar">
                <div class="stars">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="far fa-star"></i>
                </div>
                <div class="progress">
                    <div class="progress-bar" style="width: <?= $total_reviews > 0 ? ($four_star / $total_reviews * 100) : 0 ?>%"></div>
                </div>
                <div class="count"><?= $four_star ?></div>
            </div>
            
            <div class="rating-bar">
                <div class="stars">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="far fa-star"></i>
                    <i class="far fa-star"></i>
                </div>
                <div class="progress">
                    <div class="progress-bar" style="width: <?= $total_reviews > 0 ? ($three_star / $total_reviews * 100) : 0 ?>%"></div>
                </div>
                <div class="count"><?= $three_star ?></div>
            </div>
            
            <div class="rating-bar">
                <div class="stars">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="far fa-star"></i>
                    <i class="far fa-star"></i>
                    <i class="far fa-star"></i>
                </div>
                <div class="progress">
                    <div class="progress-bar" style="width: <?= $total_reviews > 0 ? ($two_star / $total_reviews * 100) : 0 ?>%"></div>
                </div>
                <div class="count"><?= $two_star ?></div>
            </div>
            
            <div class="rating-bar">
                <div class="stars">
                    <i class="fas fa-star"></i>
                    <i class="far fa-star"></i>
                    <i class="far fa-star"></i>
                    <i class="far fa-star"></i>
                    <i class="far fa-star"></i>
                </div>
                <div class="progress">
                    <div class="progress-bar" style="width: <?= $total_reviews > 0 ? ($one_star / $total_reviews * 100) : 0 ?>%"></div>
                </div>
                <div class="count"><?= $one_star ?></div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="filter-card animate-on-scroll">
            <div class="card-header">
                <h5><i class="fas fa-filter me-2"></i>Filter Reviews</h5>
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
                               placeholder="Search by user or car" 
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-star me-1"></i>
                            Rating
                        </label>
                        <select name="rating" class="form-select" onchange="this.form.submit()">
                            <option value="all" <?= $filter_rating === 'all' ? 'selected' : '' ?>>All Ratings</option>
                            <option value="5" <?= $filter_rating === '5' ? 'selected' : '' ?>>⭐⭐⭐⭐⭐ (5 Stars)</option>
                            <option value="4" <?= $filter_rating === '4' ? 'selected' : '' ?>>⭐⭐⭐⭐☆ (4 Stars)</option>
                            <option value="3" <?= $filter_rating === '3' ? 'selected' : '' ?>>⭐⭐⭐☆☆ (3 Stars)</option>
                            <option value="2" <?= $filter_rating === '2' ? 'selected' : '' ?>>⭐⭐☆☆☆ (2 Stars)</option>
                            <option value="1" <?= $filter_rating === '1' ? 'selected' : '' ?>>⭐☆☆☆☆ (1 Star)</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-filter w-100">
                            <i class="fas fa-search me-1"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="reviews.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-redo me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reviews List -->
        <div class="content-card animate-on-scroll">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>All Reviews (<?= count($reviews) ?>)</h5>
                <div>
                    <span class="badge bg-light text-dark">
                        <i class="fas fa-database me-1"></i>
                        Last Updated: <?= date('M d, Y h:i A') ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <?php if(count($reviews) > 0): ?>
                    <?php foreach($reviews as $review): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="reviewer-info">
                                <div class="reviewer-avatar">
                                    <?= strtoupper(substr($review['user_name'], 0, 1)) ?>
                                </div>
                                <div class="reviewer-details">
                                    <div class="name"><?= htmlspecialchars($review['user_name']) ?></div>
                                    <div class="email"><?= htmlspecialchars($review['user_email']) ?></div>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="review-rating">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="<?= $i <= $review['rating'] ? 'fas fa-star' : 'far fa-star' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <small class="text-muted">Review #<?= $review['id'] ?></small>
                            </div>
                        </div>
                        
                        <div class="review-car">
                            <img src="<?= htmlspecialchars($review['image_url'] ?: '../assets/images/default_car.jpg') ?>" 
                                 alt="<?= htmlspecialchars($review['make']) ?>">
                            <span class="car-name">
                                <i class="fas fa-car me-1"></i>
                                <?= htmlspecialchars($review['make']) ?> <?= htmlspecialchars($review['model']) ?>
                            </span>
                        </div>
                        
                        <div class="review-comment">
                            <i class="fas fa-quote-left me-2 text-muted"></i>
                            <?= nl2br(htmlspecialchars($review['comment'])) ?>
                        </div>
                        
                        <div class="review-meta">
                            <div class="review-date">
                                <i class="fas fa-calendar"></i>
                                <?= date('M d, Y', strtotime($review['created_at'])) ?>
                                <span class="ms-2">
                                    <i class="fas fa-clock"></i>
                                    <?= date('h:i A', strtotime($review['created_at'])) ?>
                                </span>
                            </div>
                            <div>
                                <button type="button" 
                                        class="btn btn-action btn-view btn-sm" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#viewModal<?= $review['id'] ?>">
                                    <i class="fas fa-eye me-1"></i> View
                                </button>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
                                    <button type="submit" 
                                            name="delete_review" 
                                            class="btn btn-action btn-delete btn-sm"
                                            onclick="return confirm('⚠️ Are you sure you want to delete this review? This action cannot be undone!')">
                                        <i class="fas fa-trash me-1"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- View Modal -->
                    <div class="modal fade" id="viewModal<?= $review['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">
                                        <i class="fas fa-star me-2"></i>
                                        Review Details
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Reviewer</label>
                                            <p class="fw-bold"><?= htmlspecialchars($review['user_name']) ?></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Email</label>
                                            <p class="fw-bold"><?= htmlspecialchars($review['user_email']) ?></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Car</label>
                                            <p class="fw-bold"><?= htmlspecialchars($review['make']) ?> <?= htmlspecialchars($review['model']) ?></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Rating</label>
                                            <p class="fw-bold">
                                                <?php for($i = 1; $i <= 5; $i++): ?>
                                                    <i class="<?= $i <= $review['rating'] ? 'fas fa-star text-warning' : 'far fa-star text-muted' ?>"></i>
                                                <?php endfor; ?>
                                                (<?= $review['rating'] ?>/5)
                                            </p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Date Submitted</label>
                                            <p class="fw-bold"><?= date('M d, Y h:i A', strtotime($review['created_at'])) ?></p>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Review ID</label>
                                            <p class="fw-bold">#<?= $review['id'] ?></p>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label class="form-label text-muted">Comment</label>
                                            <div class="p-3 bg-light rounded">
                                                <?= nl2br(htmlspecialchars($review['comment'])) ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        <i class="fas fa-times me-1"></i> Close
                                    </button>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
                                        <button type="submit" name="delete_review" class="btn btn-danger"
                                                onclick="return confirm('⚠️ Delete this review?')">
                                            <i class="fas fa-trash me-1"></i> Delete Review
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-star" style="font-size: 5rem; color: #ddd; margin-bottom: 20px;"></i>
                        <h5 class="text-muted">No reviews found</h5>
                        <p class="text-muted">Try adjusting your filters</p>
                        <a href="reviews.php" class="btn btn-primary">
                            <i class="fas fa-redo me-1"></i> Reset Filters
                        </a>
                    </div>
                <?php endif; ?>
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
        
        document.querySelectorAll('.page-header, .stat-card, .rating-breakdown, .filter-card, .content-card, .review-card').forEach(el => {
            observer.observe(el);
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