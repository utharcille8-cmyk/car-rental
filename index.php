<?php 
session_start();
require_once 'config/db.php'; 

// Get statistics for homepage
try {
    $total_cars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status='available'")->fetchColumn();
    $total_bookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    $total_customers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
} catch (PDOException $e) {
    $total_cars = 0;
    $total_bookings = 0;
    $total_customers = 0;
}

// Get featured cars
try {
    $stmt = $pdo->query("SELECT * FROM cars WHERE status='available' ORDER BY id DESC LIMIT 6");
    $featured_cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $featured_cars = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Rental System - Home</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        /* Navbar Styles */
        .navbar {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%) !important;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            padding: 15px 0;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            margin: 0 5px;
            transition: all 0.3s ease;
            border-radius: 5px;
            padding: 8px 15px !important;
        }
        
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white !important;
        }
        
        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
        }
        
        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.9) 0%, rgba(118, 75, 162, 0.9) 100%), 
                        url('assets/images/hero-bg.jpg') center/cover;
            min-height: 500px;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,138.7C960,139,1056,117,1152,106.7C1248,96,1344,96,1392,96L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
        }
        
        .hero-section h1 {
            font-weight: 800;
            font-size: 3.5rem;
            text-shadow: 2px 2px 10px rgba(0, 0, 0, 0.3);
        }
        
        .hero-section .lead {
            font-size: 1.3rem;
            font-weight: 300;
        }
        
        .btn-hero {
            background: white;
            color: #667eea;
            font-weight: 600;
            padding: 15px 40px;
            border-radius: 50px;
            border: none;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .btn-hero:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
            color: #667eea;
        }
        
        /* Stats Section */
        .stats-section {
            background: white;
            padding: 60px 0;
            margin-top: -50px;
            position: relative;
            z-index: 10;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(102, 126, 234, 0.4);
        }
        
        .stat-card .number {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .stat-card .label {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        /* Cars Section */
        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-title h2 {
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
        }
        
        .section-title p {
            color: #666;
            font-size: 1.1rem;
        }
        
        .car-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .car-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }
        
        .car-card .card-img-top {
            height: 220px;
            object-fit: cover;
            transition: all 0.3s ease;
        }
        
        .car-card:hover .card-img-top {
            transform: scale(1.05);
        }
        
        .car-card .card-body {
            padding: 25px;
        }
        
        .car-card .card-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        
        .car-card .price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .car-card .price span {
            font-size: 0.9rem;
            color: #999;
            font-weight: 400;
        }
        
        .btn-view {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        /* Features Section */
        .features-section {
            background: #f8f9fa;
            padding: 80px 0;
        }
        
        .feature-box {
            text-align: center;
            padding: 40px 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .feature-box:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
        }
        
        .feature-box .icon {
            font-size: 4rem;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .feature-box h3 {
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        }
        
        .feature-box p {
            color: #666;
            line-height: 1.6;
        }
        
        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 80px 0;
            text-align: center;
            color: white;
        }
        
        .cta-section h2 {
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .cta-section p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        
        .btn-cta {
            background: white;
            color: #667eea;
            font-weight: 600;
            padding: 15px 50px;
            border-radius: 50px;
            border: none;
            transition: all 0.3s ease;
            font-size: 1.1rem;
        }
        
        .btn-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            color: #667eea;
        }
        
        /* Footer */
        footer {
            background: #1a1a2e;
            color: white;
            padding: 60px 0 30px;
        }
        
        footer h5 {
            font-weight: 600;
            margin-bottom: 20px;
            color: #667eea;
        }
        
        footer ul {
            list-style: none;
            padding: 0;
        }
        
        footer ul li {
            margin-bottom: 10px;
        }
        
        footer ul li a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        footer ul li a:hover {
            color: #667eea;
            padding-left: 5px;
        }
        
        footer .social-links a {
            display: inline-block;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            text-align: center;
            line-height: 40px;
            border-radius: 50%;
            margin-right: 10px;
            transition: all 0.3s ease;
        }
        
        footer .social-links a:hover {
            background: #667eea;
            transform: translateY(-3px);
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
            .hero-section h1 {
                font-size: 2.5rem;
            }
            
            .stat-card {
                margin-bottom: 20px;
            }
            
            .section-title h2 {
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
                        <a class="nav-link active" href="index.php">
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
                        
                        <?php if($_SESSION['role'] === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link text-warning fw-bold" href="admin/dashboard.php">
                                    <i class="fas fa-cog me-1"></i> Admin Panel
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php if($_SESSION['role'] === 'manager'): ?>
                            <li class="nav-item">
                                <a class="nav-link text-info fw-bold" href="manager/dashboard.php">
                                    <i class="fas fa-user-tie me-1"></i> Manager Panel
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <li class="nav-item">
                            <a class="nav-link text-danger" href="logout.php">
                                <i class="fas fa-sign-out-alt me-1"></i> Logout 
                                <span class="badge bg-light text-dark ms-1"><?= htmlspecialchars($_SESSION['name']) ?></span>
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">
                                <i class="fas fa-sign-in-alt me-1"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link btn btn-light text-primary px-4 ms-2" href="register.php">
                                <i class="fas fa-user-plus me-1"></i> Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="hero-section text-white text-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h1 class="display-4 mb-4 animate-on-scroll">Find Your Perfect Drive</h1>
                    <p class="lead mb-5 animate-on-scroll">Premium cars at affordable prices. Book your dream car today and hit the road with confidence.</p>
                    <div class="animate-on-scroll">
                        <a href="cars.php" class="btn btn-hero btn-lg me-3">
                            <i class="fas fa-car me-2"></i> Browse Cars
                        </a>
                        <a href="contact.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-phone me-2"></i> Contact Us
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="stat-card">
                        <div class="number"><?= $total_cars ?>+</div>
                        <div class="label"><i class="fas fa-car me-2"></i>Available Cars</div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="stat-card">
                        <div class="number"><?= $total_bookings ?>+</div>
                        <div class="label"><i class="fas fa-calendar-check me-2"></i>Bookings Made</div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="stat-card">
                        <div class="number"><?= $total_customers ?>+</div>
                        <div class="label"><i class="fas fa-users me-2"></i>Happy Customers</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Cars Section -->
    <section class="py-5">
        <div class="container">
            <div class="section-title">
                <h2><i class="fas fa-star me-2 text-warning"></i>Featured Cars</h2>
                <p>Choose from our premium selection of vehicles</p>
            </div>
            
            <?php if(count($featured_cars) > 0): ?>
            <div class="row">
                <?php foreach($featured_cars as $car): ?>
                <div class="col-md-4 mb-4">
                    <div class="car-card">
                        <img src="<?= htmlspecialchars($car['image_url'] ?: 'assets/images/default_car.jpg') ?>" 
                             class="card-img-top" 
                             alt="<?= htmlspecialchars($car['make']) ?>">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="fas fa-car me-2 text-primary"></i>
                                <?= htmlspecialchars($car['make']) ?> <?= htmlspecialchars($car['model']) ?>
                            </h5>
                            <p class="text-muted mb-3">
                                <i class="fas fa-calendar me-1"></i> <?= $car['year'] ?> &nbsp;|&nbsp;
                                <i class="fas fa-tag me-1"></i> <?= htmlspecialchars($car['status']) ?>
                            </p>
                            <p class="card-text"><?= htmlspecialchars(substr($car['description'], 0, 100)) ?>...</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="price">
                                    $<?= number_format($car['price_per_day'], 2) ?>
                                    <span>/ day</span>
                                </div>
                                <a href="car_details.php?id=<?= (int)$car['id'] ?>" class="btn btn-view">
                                    <i class="fas fa-eye me-1"></i> View
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-4">
                <a href="cars.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-th me-2"></i> View All Cars
                </a>
            </div>
            <?php else: ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle me-2"></i>
                No cars available at the moment. Please check back later!
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section">
        <div class="container">
            <div class="section-title">
                <h2><i class="fas fa-gem me-2 text-primary"></i>Why Choose Us</h2>
                <p>We provide the best car rental experience</p>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="icon">
                            <i class="fas fa-car"></i>
                        </div>
                        <h3>Wide Selection</h3>
                        <p>Choose from our diverse fleet of vehicles ranging from economy cars to luxury SUVs. We have the perfect car for every need and budget.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <h3>Best Prices</h3>
                        <p>Competitive rates with no hidden fees. We offer transparent pricing and great deals for long-term rentals and loyal customers.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3>Secure Booking</h3>
                        <p>Safe and easy online reservation system. Your data is protected with industry-standard encryption and secure payment processing.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3>24/7 Support</h3>
                        <p>Our customer support team is available around the clock to assist you with any questions or issues you may have.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3>Quality Assurance</h3>
                        <p>All our vehicles undergo regular maintenance and safety checks to ensure you have a safe and comfortable driving experience.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-box">
                        <div class="icon">
                            <i class="fas fa-robot"></i>
                        </div>
                        <h3>AI Assistant</h3>
                        <p>Get instant help with our AI-powered chatbot. Find answers to common questions and get personalized recommendations.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2>Ready to Hit the Road?</h2>
            <p>Book your dream car today and experience the ultimate driving freedom</p>
            <a href="cars.php" class="btn btn-cta">
                <i class="fas fa-car me-2"></i> Browse Available Cars
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-car me-2"></i> RentCar</h5>
                    <p class="text-muted">Your trusted partner for quality car rentals. We provide the best vehicles at the best prices.</p>
                    <div class="social-links mt-3">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Quick Links</h5>
                    <ul>
                        <li><a href="index.php"><i class="fas fa-chevron-right me-2"></i> Home</a></li>
                        <li><a href="cars.php"><i class="fas fa-chevron-right me-2"></i> Browse Cars</a></li>
                        <li><a href="booking.php"><i class="fas fa-chevron-right me-2"></i> My Bookings</a></li>
                        <li><a href="contact.php"><i class="fas fa-chevron-right me-2"></i> Contact Us</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Contact Info</h5>
                    <ul class="text-muted">
                        <li><i class="fas fa-map-marker-alt me-2"></i> 123 Rental Street, City</li>
                        <li><i class="fas fa-phone me-2"></i> +1 234 567 8900</li>
                        <li><i class="fas fa-envelope me-2"></i> support@rentcar.com</li>
                        <li><i class="fas fa-clock me-2"></i> 24/7 Support</li>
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
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if(window.scrollY > 50) {
                navbar.style.background = 'linear-gradient(135deg, #1a1a2e 0%, #16213e 100%)';
            } else {
                navbar.style.background = 'linear-gradient(135deg, #1e3c72 0%, #2a5298 100%)';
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
        
        document.querySelectorAll('.stat-card, .car-card, .feature-box').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>