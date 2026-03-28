<?php 
session_start();
require_once 'config/db.php'; 

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$error = '';
$success = '';

$booking_id = $_GET['booking_id'] ?? 0;

// Verify booking belongs to user
$stmt = $pdo->prepare("SELECT b.*, c.make, c.model, c.year FROM bookings b JOIN cars c ON b.car_id = c.id WHERE b.id = ? AND b.user_id = ?");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if(!$booking) {
    header("Location: booking.php");
    exit;
}

// Check if already reviewed
$check_stmt = $pdo->prepare("SELECT id FROM reviews WHERE booking_id = ?");
$check_stmt->execute([$booking_id]);
if($check_stmt->fetch()) {
    $error = "❌ You have already reviewed this booking";
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = $_POST['rating'] ?? 0;
    $comment = trim($_POST['comment'] ?? '');
    
    if($rating < 1 || $rating > 5) {
        $error = "❌ Rating must be between 1 and 5 stars";
    } elseif(empty($comment)) {
        $error = "❌ Please write a comment about your experience";
    } elseif(strlen($comment) < 10) {
        $error = "❌ Comment must be at least 10 characters";
    } else {
        try {
            $sql = "INSERT INTO reviews (booking_id, user_id, car_id, rating, comment) VALUES (?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$booking_id, $_SESSION['user_id'], $booking['car_id'], $rating, $comment]);
            
            // Update booking status
            $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ?")->execute([$booking_id]);
            
            header("Location: booking.php?success=✅ Review submitted successfully!");
            exit;
        } catch(PDOException $e) {
            $error = "❌ Failed to submit review. Please try again.";
            error_log("Review Error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rate Your Experience - Car Rental System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        
        .rating-container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .rating-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.6s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card-header {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border: none;
            padding: 30px 20px;
            text-align: center;
        }
        
        .card-header h4 {
            color: white;
            font-weight: 600;
            margin: 0;
            font-size: 1.6rem;
        }
        
        .card-header .subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.9rem;
            margin-top: 5px;
        }
        
        .card-body {
            padding: 30px;
            background: white;
        }
        
        .booking-info {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            border-left: 4px solid #2196f3;
        }
        
        .booking-info .car-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1976d2;
            margin-bottom: 10px;
        }
        
        .booking-info .detail {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        
        .booking-info .detail:last-child {
            margin-bottom: 0;
        }
        
        .booking-info .label {
            color: #666;
            font-weight: 500;
        }
        
        .booking-info .value {
            color: #333;
            font-weight: 600;
        }
        
        .form-label {
            font-weight: 500;
            color: #333;
            margin-bottom: 10px;
            font-size: 1rem;
        }
        
        /* Star Rating System */
        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: center;
            gap: 10px;
            margin-bottom: 25px;
        }
        
        .star-rating input {
            display: none;
        }
        
        .star-rating label {
            cursor: pointer;
            font-size: 3rem;
            color: #ddd;
            transition: all 0.3s ease;
        }
        
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #ffc107;
            transform: scale(1.1);
        }
        
        .star-rating .star-text {
            text-align: center;
            margin-top: 10px;
            font-size: 1rem;
            color: #666;
            font-weight: 500;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e1e1e1;
            padding: 12px 15px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #f5576c;
            box-shadow: 0 0 0 0.2rem rgba(245, 87, 108, 0.25);
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-weight: 600;
            font-size: 1.05rem;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(245, 87, 108, 0.4);
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(245, 87, 108, 0.5);
            color: white;
        }
        
        .btn-submit:active {
            transform: translateY(0);
        }
        
        .btn-cancel {
            background: #6c757d;
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-weight: 600;
            font-size: 1.05rem;
            color: white;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .btn-cancel:hover {
            background: #5a6268;
            color: white;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            font-size: 0.9rem;
        }
        
        .rating-guide {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
            margin-top: 25px;
        }
        
        .rating-guide h6 {
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        }
        
        .rating-guide .rating-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            font-size: 0.85rem;
        }
        
        .rating-guide .rating-item:last-child {
            margin-bottom: 0;
        }
        
        .rating-guide .stars {
            color: #ffc107;
            margin-right: 10px;
            min-width: 100px;
        }
        
        .rating-guide .description {
            color: #666;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .back-link a:hover {
            color: white;
        }
        
        .icon-header {
            font-size: 3rem;
            color: white;
            margin-bottom: 10px;
        }
        
        /* Responsive */
        @media (max-width: 576px) {
            .card-header h4 {
                font-size: 1.3rem;
            }
            
            .card-body {
                padding: 20px;
            }
            
            .star-rating label {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="rating-container">
        <div class="card rating-card">
            <!-- Card Header -->
            <div class="card-header">
                <div class="icon-header">
                    <i class="fas fa-star"></i>
                </div>
                <h4>Rate Your Experience</h4>
                <div class="subtitle">Help us improve our service</div>
            </div>
            
            <!-- Card Body -->
            <div class="card-body">
                
                <!-- Error Message -->
                <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Booking Information -->
                <div class="booking-info">
                    <div class="car-name">
                        <i class="fas fa-car me-2"></i>
                        <?= htmlspecialchars($booking['make']) ?> <?= htmlspecialchars($booking['model']) ?> (<?= $booking['year'] ?>)
                    </div>
                    <div class="detail">
                        <span class="label"><i class="fas fa-hashtag me-1"></i> Booking ID:</span>
                        <span class="value">#<?= $booking['id'] ?></span>
                    </div>
                    <div class="detail">
                        <span class="label"><i class="fas fa-calendar me-1"></i> Rental Period:</span>
                        <span class="value"><?= $booking['start_date'] ?> to <?= $booking['end_date'] ?></span>
                    </div>
                    <div class="detail">
                        <span class="label"><i class="fas fa-dollar-sign me-1"></i> Total Paid:</span>
                        <span class="value">$<?= number_format($booking['total_price'], 2) ?></span>
                    </div>
                </div>
                
                <!-- Rating Form -->
                <form method="POST" id="ratingForm">
                    
                    <!-- Star Rating -->
                    <div class="mb-4">
                        <label class="form-label d-block text-center">
                            <i class="fas fa-star me-1 text-warning"></i>
                            How would you rate your experience?
                        </label>
                        <div class="star-rating">
                            <input type="radio" name="rating" value="5" id="star5" required>
                            <label for="star5" title="Excellent"><i class="fas fa-star"></i></label>
                            
                            <input type="radio" name="rating" value="4" id="star4">
                            <label for="star4" title="Very Good"><i class="fas fa-star"></i></label>
                            
                            <input type="radio" name="rating" value="3" id="star3">
                            <label for="star3" title="Good"><i class="fas fa-star"></i></label>
                            
                            <input type="radio" name="rating" value="2" id="star2">
                            <label for="star2" title="Fair"><i class="fas fa-star"></i></label>
                            
                            <input type="radio" name="rating" value="1" id="star1">
                            <label for="star1" title="Poor"><i class="fas fa-star"></i></label>
                        </div>
                        <div class="star-text" id="starText">Click on a star to rate</div>
                    </div>
                    
                    <!-- Comment Field -->
                    <div class="mb-4">
                        <label for="comment" class="form-label">
                            <i class="fas fa-comment-alt me-1"></i>
                            Your Review <span class="text-danger">*</span>
                        </label>
                        <textarea name="comment" 
                                  id="comment" 
                                  class="form-control" 
                                  rows="5" 
                                  required 
                                  minlength="10"
                                  placeholder="Share your experience with this car. What did you like? What could be improved?"></textarea>
                        <div class="form-text">
                            <i class="fas fa-info-circle me-1"></i>
                            Minimum 10 characters. Be honest and helpful!
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-submit">
                            <i class="fas fa-paper-plane me-2"></i>
                            Submit Review
                        </button>
                        <a href="booking.php" class="btn btn-cancel">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Bookings
                        </a>
                    </div>
                    
                </form>
                
                <!-- Rating Guide -->
                <div class="rating-guide">
                    <h6><i class="fas fa-lightbulb me-2 text-warning"></i>Rating Guide</h6>
                    <div class="rating-item">
                        <span class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </span>
                        <span class="description">Excellent - Exceeded expectations</span>
                    </div>
                    <div class="rating-item">
                        <span class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="far fa-star"></i>
                        </span>
                        <span class="description">Very Good - Great experience</span>
                    </div>
                    <div class="rating-item">
                        <span class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="far fa-star"></i>
                            <i class="far fa-star"></i>
                        </span>
                        <span class="description">Good - Met expectations</span>
                    </div>
                    <div class="rating-item">
                        <span class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="far fa-star"></i>
                            <i class="far fa-star"></i>
                            <i class="far fa-star"></i>
                        </span>
                        <span class="description">Fair - Below expectations</span>
                    </div>
                    <div class="rating-item">
                        <span class="stars">
                            <i class="fas fa-star"></i>
                            <i class="far fa-star"></i>
                            <i class="far fa-star"></i>
                            <i class="far fa-star"></i>
                            <i class="far fa-star"></i>
                        </span>
                        <span class="description">Poor - Did not meet expectations</span>
                    </div>
                </div>
                
            </div>
        </div>
        
        <!-- Back to Home -->
        <div class="back-link">
            <a href="index.php">
                <i class="fas fa-home me-1"></i>
                Back to Home
            </a>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Star rating text update
        const starTexts = {
            1: 'Poor - Did not meet expectations',
            2: 'Fair - Below expectations',
            3: 'Good - Met expectations',
            4: 'Very Good - Great experience',
            5: 'Excellent - Exceeded expectations'
        };
        
        document.querySelectorAll('input[name="rating"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('starText').textContent = starTexts[this.value];
                document.getElementById('starText').classList.add('text-primary');
            });
        });
        
        // Form validation
        document.getElementById('ratingForm').addEventListener('submit', function(e) {
            const rating = document.querySelector('input[name="rating"]:checked');
            const comment = document.getElementById('comment').value.trim();
            
            if(!rating) {
                e.preventDefault();
                alert('❌ Please select a star rating');
                return false;
            }
            
            if(comment.length < 10) {
                e.preventDefault();
                alert('❌ Comment must be at least 10 characters');
                document.getElementById('comment').focus();
                return false;
            }
            
            // Confirm submission
            if(!confirm('✅ Submit your review for Booking #' + <?= $booking_id ?> + '?')) {
                e.preventDefault();
                return false;
            }
        });
        
        // Character counter for comment
        document.getElementById('comment').addEventListener('input', function() {
            const length = this.value.length;
            const min = 10;
            
            if(length < min) {
                this.style.borderColor = '#dc3545';
            } else {
                this.style.borderColor = '#28a745';
            }
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Add animation to stars on hover
        document.querySelectorAll('.star-rating label').forEach(label => {
            label.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.2)';
            });
            
            label.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>