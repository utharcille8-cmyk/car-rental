<?php 
session_start();
require_once 'config/db.php'; 

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';

// Verify user exists in database
$verify_stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
$verify_stmt->execute([$user_id]);
if(!$verify_stmt->fetch()) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$error = '';
$success = '';

// Handle Booking Submission
if(isset($_POST['book_now'])) {
    $car_id = $_POST['car_id'] ?? 0;
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    
    // Validate inputs
    if(empty($car_id) || empty($start_date) || empty($end_date)) {
        $error = "❌ All fields are required";
    } elseif(strtotime($end_date) <= strtotime($start_date)) {
        $error = "❌ End date must be after start date";
    } else {
        try {
            // Verify car exists and is available
            $car_stmt = $pdo->prepare("SELECT id, price_per_day, status FROM cars WHERE id = ?");
            $car_stmt->execute([$car_id]);
            $car = $car_stmt->fetch();
            
            if(!$car) {
                $error = "❌ Car not found";
            } elseif($car['status'] != 'available') {
                $error = "❌ This car is not available for booking";
            } else {
                // Calculate total
                $days = (strtotime($end_date) - strtotime($start_date)) / 86400;
                if($days < 1) $days = 1;
                $total_price = $days * $car['price_per_day'];
                
                // Insert booking with validated user_id
                $sql = "INSERT INTO bookings (user_id, car_id, start_date, end_date, total_price, status) VALUES (?, ?, ?, ?, ?, 'pending')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$user_id, $car_id, $start_date, $end_date, $total_price]);
                
                // Update car status
                $pdo->prepare("UPDATE cars SET status = 'rented' WHERE id = ?")->execute([$car_id]);
                
                $success = "✅ Booking successful! Total: $" . number_format($total_price, 2);
            }
        } catch(PDOException $e) {
            $error = "❌ Database error: " . $e->getMessage();
            error_log("Booking Error: " . $e->getMessage());
        }
    }
}

// Handle Booking Cancellation
if(isset($_POST['cancel_booking'])) {
    $booking_id = $_POST['booking_id'] ?? 0;
    
    if($booking_id > 0) {
        try {
            $stmt = $pdo->prepare("SELECT car_id FROM bookings WHERE id = ? AND user_id = ?");
            $stmt->execute([$booking_id, $user_id]);
            $booking = $stmt->fetch();
            
            if($booking) {
                $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$booking_id]);
                $pdo->prepare("UPDATE cars SET status = 'available' WHERE id = ?")->execute([$booking['car_id']]);
                $success = "✅ Booking cancelled successfully";
            } else {
                $error = "❌ Booking not found or you don't have permission to cancel it";
            }
        } catch(PDOException $e) {
            $error = "❌ Error cancelling booking: " . $e->getMessage();
        }
    }
}

// Get user's bookings
$stmt = $pdo->prepare("SELECT b.*, c.make, c.model, c.image_url FROM bookings b JOIN cars c ON b.car_id = c.id WHERE b.user_id = ? ORDER BY b.created_at DESC");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();

// Get booking statistics
$total_bookings = count($bookings);
$pending_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'pending'));
$confirmed_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'confirmed'));
$completed_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'completed'));
$total_spent = array_sum(array_column($bookings, 'total_price'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Car Rental System</title>
    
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
            border-right: 1px solid #e1e1e1;
        }
        
        .stat-item:last-child {
            border-right: none;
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
        
        .stat-item .value {
            color: #28a745;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        /* Main Container */
        .bookings-container {
            padding: 80px 0 60px;
        }
        
        /* Section Title */
        .section-title {
            margin-bottom: 30px;
        }
        
        .section-title h2 {
            font-weight: 700;
            color: #333;
            display: flex;
            align-items: center;
        }
        
        .section-title h2 i {
            margin-right: 15px;
            color: #667eea;
        }
        
        /* Booking Cards */
        .booking-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
            transition: all 0.3s ease;
            background: white;
        }
        
        .booking-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
        }
        
        .booking-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .booking-card .card-header .booking-id {
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .booking-card .card-header .booking-date {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.9rem;
        }
        
        .booking-card .card-body {
            padding: 25px;
        }
        
        .booking-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .booking-detail {
            padding: 15px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
        }
        
        .booking-detail .label {
            color: #666;
            font-size: 0.85rem;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
        }
        
        .booking-detail .label i {
            margin-right: 8px;
            color: #667eea;
        }
        
        .booking-detail .value {
            color: #333;
            font-weight: 600;
            font-size: 1rem;
        }
        
        .car-preview {
            display: flex;
            align-items: center;
            padding: 15px;
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .car-preview img {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }
        
        .car-preview .car-name {
            font-weight: 600;
            color: #1976d2;
            font-size: 1.1rem;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 20px;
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
        
        .booking-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn-cancel {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
            color: white;
        }
        
        .btn-cancel:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
            color: white;
        }
        
        .btn-rate {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            color: white;
        }
        
        .btn-rate:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 193, 7, 0.4);
            color: white;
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
        
        /* Alert Styles */
        .alert {
            border-radius: 15px;
            border: none;
            font-size: 0.95rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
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
            
            .stat-item {
                border-right: none;
                border-bottom: 1px solid #e1e1e1;
            }
            
            .booking-info {
                grid-template-columns: 1fr;
            }
            
            .booking-actions {
                flex-direction: column;
            }
            
            .btn-action {
                width: 100%;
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
                    <li class="nav-item">
                        <a class="nav-link active" href="booking.php">
                            <i class="fas fa-calendar-check me-1"></i> My Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <header class="page-header">
        <div class="container">
            <div class="icon">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <h1>My Bookings</h1>
            <p>Manage and track all your car rental reservations</p>
        </div>
    </header>

    <!-- Main Content -->
    <div class="bookings-container">
        <div class="container">
            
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
            
            <!-- Stats Bar -->
            <div class="stats-bar mb-5 animate-on-scroll">
                <div class="row">
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <span class="number"><?= $total_bookings ?></span>
                            <span class="label"><i class="fas fa-calendar me-1"></i> Total</span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <span class="number" style="color: #ffc107;"><?= $pending_bookings ?></span>
                            <span class="label"><i class="fas fa-clock me-1"></i> Pending</span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <span class="number" style="color: #28a745;"><?= $confirmed_bookings ?></span>
                            <span class="label"><i class="fas fa-check-circle me-1"></i> Confirmed</span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <span class="number" style="color: #17a2b8;"><?= $completed_bookings ?></span>
                            <span class="label"><i class="fas fa-star me-1"></i> Completed</span>
                        </div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12 text-center">
                        <span class="label">Total Spent: </span>
                        <span class="value">$<?= number_format($total_spent, 2) ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Section Title -->
            <div class="section-title animate-on-scroll">
                <h2>
                    <i class="fas fa-list-alt"></i>
                    Your Booking History
                </h2>
            </div>
            
            <!-- Bookings List -->
            <?php if(count($bookings) > 0): ?>
                <div class="row">
                    <?php foreach($bookings as $booking): ?>
                    <div class="col-12">
                        <div class="booking-card animate-on-scroll">
                            <div class="card-header">
                                <div class="booking-id">
                                    <i class="fas fa-hashtag me-2"></i>
                                    Booking #<?= $booking['id'] ?>
                                </div>
                                <div class="booking-date">
                                    <i class="fas fa-calendar me-1"></i>
                                    Booked: <?= date('M d, Y', strtotime($booking['created_at'])) ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <!-- Car Preview -->
                                <div class="car-preview">
                                    <img src="<?= htmlspecialchars($booking['image_url'] ?: 'assets/images/default_car.jpg') ?>" 
                                         alt="<?= htmlspecialchars($booking['make']) ?>">
                                    <div>
                                        <div class="car-name">
                                            <i class="fas fa-car me-1"></i>
                                            <?= htmlspecialchars($booking['make']) ?> <?= htmlspecialchars($booking['model']) ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Booking Info Grid -->
                                <div class="booking-info">
                                    <div class="booking-detail">
                                        <div class="label">
                                            <i class="fas fa-calendar-alt"></i>
                                            Pick-up Date
                                        </div>
                                        <div class="value"><?= date('M d, Y', strtotime($booking['start_date'])) ?></div>
                                    </div>
                                    <div class="booking-detail">
                                        <div class="label">
                                            <i class="fas fa-calendar-check"></i>
                                            Return Date
                                        </div>
                                        <div class="value"><?= date('M d, Y', strtotime($booking['end_date'])) ?></div>
                                    </div>
                                    <div class="booking-detail">
                                        <div class="label">
                                            <i class="fas fa-clock"></i>
                                            Duration
                                        </div>
                                        <div class="value">
                                            <?php 
                                            $days = (strtotime($booking['end_date']) - strtotime($booking['start_date'])) / 86400;
                                            echo $days . ' day' . ($days > 1 ? 's' : '');
                                            ?>
                                        </div>
                                    </div>
                                    <div class="booking-detail">
                                        <div class="label">
                                            <i class="fas fa-dollar-sign"></i>
                                            Total Price
                                        </div>
                                        <div class="value" style="color: #28a745;">$<?= number_format($booking['total_price'], 2) ?></div>
                                    </div>
                                    <div class="booking-detail">
                                        <div class="label">
                                            <i class="fas fa-tag"></i>
                                            Status
                                        </div>
                                        <div class="value">
                                            <span class="status-badge status-<?= $booking['status'] ?>">
                                                <i class="fas fa-circle me-1"></i>
                                                <?= ucfirst($booking['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Actions -->
                                <div class="booking-actions">
                                    <?php if($booking['status'] == 'pending' || $booking['status'] == 'confirmed'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                                        <button type="submit" name="cancel_booking" class="btn btn-action btn-cancel" 
                                                onclick="return confirm('⚠️ Are you sure you want to cancel this booking?')">
                                            <i class="fas fa-times me-1"></i> Cancel Booking
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                    
                                    <?php if($booking['status'] == 'completed'): ?>
                                    <a href="rating.php?booking_id=<?= $booking['id'] ?>" class="btn btn-action btn-rate">
                                        <i class="fas fa-star me-1"></i> Write Review
                                    </a>
                                    <?php endif; ?>
                                    
                                    <a href="car_details.php?id=<?= $booking['car_id'] ?>" class="btn btn-action btn-view">
                                        <i class="fas fa-eye me-1"></i> View Car Details
                                    </a>
                                    
                                    <a href="contact.php" class="btn btn-action" style="background: #6c757d; color: white;">
                                        <i class="fas fa-headset me-1"></i> Need Help?
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state animate-on-scroll">
                <div class="icon">
                    <i class="fas fa-calendar-times"></i>
                </div>
                <h3>No Bookings Yet</h3>
                <p>You haven't made any bookings yet. Browse our available cars and start your journey!</p>
                <a href="cars.php" class="btn btn-action btn-view btn-lg">
                    <i class="fas fa-car me-2"></i> Browse Available Cars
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
        
        document.querySelectorAll('.stats-bar, .section-title, .booking-card, .empty-state').forEach(el => {
            observer.observe(el);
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