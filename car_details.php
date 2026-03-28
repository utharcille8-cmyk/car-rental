<?php 
session_start();
require_once 'config/db.php'; 

$car_id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$car_id]);
$car = $stmt->fetch();

if(!$car) {
    header("Location: cars.php");
    exit;
}

// Get reviews for this car
$reviews_stmt = $pdo->prepare("SELECT r.*, u.name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.car_id = ? ORDER BY r.created_at DESC LIMIT 10");
$reviews_stmt->execute([$car_id]);
$reviews = $reviews_stmt->fetchAll();

// Calculate average rating
$rating_stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews WHERE car_id = ?");
$rating_stmt->execute([$car_id]);
$rating_data = $rating_stmt->fetch();

// Get similar cars
$similar_stmt = $pdo->prepare("SELECT * FROM cars WHERE id != ? AND status = 'available' ORDER BY price_per_day ASC LIMIT 4");
$similar_stmt->execute([$car_id]);
$similar_cars = $similar_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($car['make']) ?> <?= htmlspecialchars($car['model']) ?> - Car Rental System</title>
    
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
        
        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 60px 0 40px;
            color: white;
            margin-bottom: -50px;
            position: relative;
        }
        
        .page-header h1 {
            font-weight: 700;
            font-size: 2.5rem;
        }
        
        .breadcrumb {
            background: transparent;
            margin: 0;
        }
        
        .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
        }
        
        .breadcrumb-item.active {
            color: rgba(255, 255, 255, 0.7);
        }
        
        /* Main Container */
        .details-container {
            padding: 80px 0 60px;
        }
        
        /* Car Image Gallery */
        .car-gallery {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            margin-bottom: 30px;
        }
        
        .car-gallery .main-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            transition: all 0.3s ease;
        }
        
        .car-gallery .main-image:hover {
            transform: scale(1.02);
        }
        
        /* Car Info Card */
        .car-info-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .car-info-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 25px;
        }
        
        .car-info-card .card-header h4 {
            color: white;
            font-weight: 600;
            margin: 0;
        }
        
        .car-info-card .card-body {
            padding: 30px;
            background: white;
        }
        
        .car-title {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }
        
        .car-price {
            font-size: 2.5rem;
            font-weight: 800;
            color: #667eea;
            margin: 20px 0;
        }
        
        .car-price span {
            font-size: 1rem;
            color: #999;
            font-weight: 400;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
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
        
        /* Car Features */
        .car-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 30px 0;
            padding: 25px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
        }
        
        .feature-item {
            text-align: center;
            padding: 15px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .feature-item i {
            font-size: 2rem;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .feature-item span {
            display: block;
            color: #666;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        /* Rating Stars */
        .rating-stars {
            color: #ffc107;
            font-size: 1.3rem;
            margin: 15px 0;
        }
        
        .rating-count {
            color: #666;
            font-size: 0.9rem;
            margin-left: 10px;
        }
        
        /* Booking Form */
        .booking-form-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 100px;
        }
        
        .booking-form-card .card-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            padding: 25px;
            text-align: center;
        }
        
        .booking-form-card .card-header h4 {
            color: white;
            font-weight: 600;
            margin: 0;
        }
        
        .booking-form-card .card-body {
            padding: 30px;
            background: white;
        }
        
        .form-label {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e1e1e1;
            padding: 12px 15px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        
        .price-summary {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            border-radius: 15px;
            margin: 20px 0;
        }
        
        .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ddd;
        }
        
        .price-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .price-row.total {
            font-size: 1.3rem;
            font-weight: 700;
            color: #28a745;
        }
        
        .btn-book {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            border-radius: 10px;
            padding: 15px;
            font-weight: 600;
            font-size: 1.1rem;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
        }
        
        .btn-book:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.5);
            color: white;
        }
        
        .btn-book:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }
        
        /* Reviews Section */
        .reviews-section {
            margin-top: 60px;
        }
        
        .reviews-section h3 {
            font-weight: 700;
            color: #333;
            margin-bottom: 30px;
        }
        
        .review-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
            padding: 25px;
            background: white;
            transition: all 0.3s ease;
        }
        
        .review-card:hover {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e1e1e1;
        }
        
        .reviewer-name {
            font-weight: 600;
            color: #333;
            font-size: 1.1rem;
        }
        
        .review-date {
            color: #999;
            font-size: 0.85rem;
        }
        
        .review-rating {
            color: #ffc107;
            font-size: 1.1rem;
            margin-bottom: 15px;
        }
        
        .review-comment {
            color: #666;
            line-height: 1.6;
            margin: 0;
        }
        
        /* Similar Cars */
        .similar-cars-section {
            margin-top: 60px;
            padding-top: 60px;
            border-top: 1px solid #e1e1e1;
        }
        
        .similar-cars-section h3 {
            font-weight: 700;
            color: #333;
            margin-bottom: 30px;
        }
        
        .similar-car-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .similar-car-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        
        .similar-car-card img {
            height: 180px;
            object-fit: cover;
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
                font-size: 1.8rem;
            }
            
            .car-title {
                font-size: 1.5rem;
            }
            
            .car-price {
                font-size: 2rem;
            }
            
            .car-gallery .main-image {
                height: 250px;
            }
            
            .booking-form-card {
                position: static;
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
                        <a class="nav-link" href="cars.php">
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
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php"><i class="fas fa-home me-1"></i> Home</a></li>
                    <li class="breadcrumb-item"><a href="cars.php">Cars</a></li>
                    <li class="breadcrumb-item active"><?= htmlspecialchars($car['make']) ?> <?= htmlspecialchars($car['model']) ?></li>
                </ol>
            </nav>
            <h1><i class="fas fa-car me-2"></i><?= htmlspecialchars($car['make']) ?> <?= htmlspecialchars($car['model']) ?></h1>
        </div>
    </header>

    <!-- Main Content -->
    <div class="details-container">
        <div class="container">
            <div class="row">
                <!-- Left Column - Car Info -->
                <div class="col-lg-8">
                    <!-- Car Gallery -->
                    <div class="car-gallery animate-on-scroll">
                        <img src="<?= htmlspecialchars($car['image_url'] ?: 'assets/images/default_car.jpg') ?>" 
                             class="main-image" 
                             alt="<?= htmlspecialchars($car['make']) ?>">
                    </div>
                    
                    <!-- Car Info Card -->
                    <div class="car-info-card animate-on-scroll">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h1 class="car-title"><?= htmlspecialchars($car['make']) ?> <?= htmlspecialchars($car['model']) ?> (<?= $car['year'] ?>)</h1>
                                <span class="status-badge status-<?= $car['status'] ?>">
                                    <i class="fas fa-circle me-1"></i>
                                    <?= ucfirst($car['status']) ?>
                                </span>
                            </div>
                            
                            <div class="car-price">
                                $<?= number_format($car['price_per_day'], 2) ?>
                                <span>/ day</span>
                            </div>
                            
                            <!-- Rating -->
                            <div class="mb-4">
                                <div class="rating-stars">
                                    <?php 
                                    $avg_rating = $rating_data['avg_rating'] ?? 0;
                                    for($i = 1; $i <= 5; $i++): 
                                    ?>
                                        <i class="<?= $i <= round($avg_rating) ? 'fas fa-star' : 'far fa-star' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <span class="rating-count">
                                    <i class="fas fa-comment-alt me-1"></i>
                                    <?= $rating_data['total_reviews'] ?> customer reviews
                                </span>
                            </div>
                            
                            <!-- Car Features -->
                            <div class="car-features">
                                <div class="feature-item">
                                    <i class="fas fa-calendar"></i>
                                    <span>Year: <?= $car['year'] ?></span>
                                </div>
                                <div class="feature-item">
                                    <i class="fas fa-cog"></i>
                                    <span>Automatic</span>
                                </div>
                                <div class="feature-item">
                                    <i class="fas fa-gas-pump"></i>
                                    <span>Petrol</span>
                                </div>
                                <div class="feature-item">
                                    <i class="fas fa-users"></i>
                                    <span>5 Seats</span>
                                </div>
                                <div class="feature-item">
                                    <i class="fas fa-suitcase"></i>
                                    <span>2 Bags</span>
                                </div>
                                <div class="feature-item">
                                    <i class="fas fa-snowflake"></i>
                                    <span>A/C</span>
                                </div>
                            </div>
                            
                            <!-- Description -->
                            <div class="mb-4">
                                <h4><i class="fas fa-info-circle me-2 text-primary"></i>Description</h4>
                                <p class="text-muted" style="line-height: 1.8;"><?= nl2br(htmlspecialchars($car['description'])) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Section -->
                    <div class="reviews-section animate-on-scroll">
                        <h3><i class="fas fa-star me-2 text-warning"></i>Customer Reviews</h3>
                        
                        <?php if(count($reviews) > 0): ?>
                            <div class="row">
                                <?php foreach($reviews as $review): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="review-card">
                                        <div class="review-header">
                                            <div class="reviewer-name">
                                                <i class="fas fa-user-circle me-2 text-primary"></i>
                                                <?= htmlspecialchars($review['name']) ?>
                                            </div>
                                            <div class="review-date">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?= date('M d, Y', strtotime($review['created_at'])) ?>
                                            </div>
                                        </div>
                                        <div class="review-rating">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <i class="<?= $i <= $review['rating'] ? 'fas fa-star' : 'far fa-star' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <p class="review-comment"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <?php if($rating_data['total_reviews'] > 10): ?>
                            <div class="text-center mt-4">
                                <a href="#" class="btn btn-outline-primary">
                                    <i class="fas fa-eye me-1"></i> View All <?= $rating_data['total_reviews'] ?> Reviews
                                </a>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No reviews yet. Be the first to review this car!
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Similar Cars -->
                    <?php if(count($similar_cars) > 0): ?>
                    <div class="similar-cars-section animate-on-scroll">
                        <h3><i class="fas fa-car me-2 text-primary"></i>Similar Cars You Might Like</h3>
                        <div class="row">
                            <?php foreach($similar_cars as $similar): ?>
                            <div class="col-md-6 col-lg-3 mb-4">
                                <div class="similar-car-card">
                                    <img src="<?= htmlspecialchars($similar['image_url'] ?: 'assets/images/default_car.jpg') ?>" 
                                         class="card-img-top" 
                                         alt="<?= htmlspecialchars($similar['make']) ?>">
                                    <div class="card-body p-3">
                                        <h6 class="card-title"><?= htmlspecialchars($similar['make']) ?> <?= htmlspecialchars($similar['model']) ?></h6>
                                        <p class="text-success fw-bold">$<?= number_format($similar['price_per_day'], 0) ?>/<small>day</small></p>
                                        <a href="car_details.php?id=<?= $similar['id'] ?>" class="btn btn-sm btn-primary w-100">View</a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Right Column - Booking Form -->
                <div class="col-lg-4">
                    <div class="booking-form-card animate-on-scroll">
                        <div class="card-header">
                            <h4><i class="fas fa-calendar-check me-2"></i>Book This Car</h4>
                        </div>
                        <div class="card-body">
                            <?php if(isset($_SESSION['user_id'])): ?>
                                <?php if($car['status'] == 'available'): ?>
                                <form action="booking.php" method="POST" id="bookingForm">
                                    <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                                    
                                    <div class="mb-3">
                                        <label for="start_date" class="form-label">
                                            <i class="fas fa-calendar-alt me-1"></i> Pick-up Date
                                        </label>
                                        <input type="date" 
                                               name="start_date" 
                                               id="start_date" 
                                               class="form-control" 
                                               required 
                                               min="<?= date('Y-m-d') ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="end_date" class="form-label">
                                            <i class="fas fa-calendar-check me-1"></i> Return Date
                                        </label>
                                        <input type="date" 
                                               name="end_date" 
                                               id="end_date" 
                                               class="form-control" 
                                               required 
                                               min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                                    </div>
                                    
                                    <!-- Price Summary -->
                                    <div class="price-summary">
                                        <div class="price-row">
                                            <span>Daily Rate:</span>
                                            <span>$<?= number_format($car['price_per_day'], 2) ?></span>
                                        </div>
                                        <div class="price-row">
                                            <span>Rental Days:</span>
                                            <span id="rental_days">0</span>
                                        </div>
                                        <div class="price-row">
                                            <span>Subtotal:</span>
                                            <span id="subtotal">$0.00</span>
                                        </div>
                                        <div class="price-row">
                                            <span>Tax (10%):</span>
                                            <span id="tax">$0.00</span>
                                        </div>
                                        <div class="price-row total">
                                            <span>Total:</span>
                                            <span id="total">$0.00</span>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="book_now" class="btn btn-book w-100">
                                        <i class="fas fa-check-circle me-2"></i>
                                        Confirm Booking
                                    </button>
                                    
                                    <div class="text-center mt-3">
                                        <small class="text-muted">
                                            <i class="fas fa-lock me-1"></i>
                                            Secure booking powered by SSL
                                        </small>
                                    </div>
                                </form>
                                <?php else: ?>
                                <div class="alert alert-warning text-center">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    This car is currently not available for booking.
                                </div>
                                <a href="cars.php" class="btn btn-primary w-100">
                                    <i class="fas fa-car me-1"></i> Browse Other Cars
                                </a>
                                <?php endif; ?>
                            <?php else: ?>
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle me-2"></i>
                                Please login to book this car
                            </div>
                            <a href="login.php" class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-sign-in-alt me-1"></i> Login
                            </a>
                            <a href="register.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-user-plus me-1"></i> Register
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Contact Support -->
                    <div class="card mt-4 animate-on-scroll" style="border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                        <div class="card-body text-center">
                            <h5><i class="fas fa-headset me-2 text-primary"></i>Need Help?</h5>
                            <p class="text-muted mb-3">Our support team is available 24/7</p>
                            <a href="contact.php" class="btn btn-outline-primary">
                                <i class="fas fa-envelope me-1"></i> Contact Us
                            </a>
                            <a href="ai_assistant/chatbot.php" class="btn btn-outline-success ms-2">
                                <i class="fas fa-robot me-1"></i> AI Chat
                            </a>
                        </div>
                    </div>
                </div>
            </div>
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
        const pricePerDay = <?= $car['price_per_day'] ?>;
        const taxRate = 0.10;
        
        // Date change handlers
        document.getElementById('start_date')?.addEventListener('change', calculateTotal);
        document.getElementById('end_date')?.addEventListener('change', calculateTotal);
        
        // Set minimum dates
        const today = new Date().toISOString().split('T')[0];
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const tomorrowStr = tomorrow.toISOString().split('T')[0];
        
        const startDateInput = document.getElementById('start_date');
        const endDateInput = document.getElementById('end_date');
        
        if(startDateInput) startDateInput.min = today;
        if(endDateInput) endDateInput.min = tomorrowStr;
        
        // Update end date min when start date changes
        if(startDateInput) {
            startDateInput.addEventListener('change', function() {
                if(endDateInput) {
                    const startDate = new Date(this.value);
                    startDate.setDate(startDate.getDate() + 1);
                    endDateInput.min = startDate.toISOString().split('T')[0];
                }
                calculateTotal();
            });
        }
        
        function calculateTotal() {
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            
            if(!startDateInput || !endDateInput || !startDateInput.value || !endDateInput.value) {
                return;
            }
            
            const start = new Date(startDateInput.value);
            const end = new Date(endDateInput.value);
            
            if(end <= start) {
                alert('Return date must be after pick-up date');
                endDateInput.value = '';
                return;
            }
            
            const days = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
            const subtotal = days * pricePerDay;
            const tax = subtotal * taxRate;
            const total = subtotal + tax;
            
            document.getElementById('rental_days').textContent = days + ' day' + (days > 1 ? 's' : '');
            document.getElementById('subtotal').textContent = '$' + subtotal.toFixed(2);
            document.getElementById('tax').textContent = '$' + tax.toFixed(2);
            document.getElementById('total').textContent = '$' + total.toFixed(2);
        }
        
        // Form validation
        document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            
            if(!startDate || !endDate) {
                e.preventDefault();
                alert('❌ Please select both pick-up and return dates');
                return false;
            }
            
            const total = document.getElementById('total').textContent;
            if(!confirm(`✅ Confirm booking for ${total}?`)) {
                e.preventDefault();
                return false;
            }
        });
        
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
        
        document.querySelectorAll('.car-gallery, .car-info-card, .booking-form-card, .reviews-section, .similar-cars-section').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>