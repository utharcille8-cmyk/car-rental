<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'manager') {
    header("Location: ../index.php");
    exit;
}

$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $make = trim($_POST['make'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $year = $_POST['year'] ?? '';
    $price = $_POST['price'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'available';
    
    // Validation
    if(empty($make) || empty($model) || empty($year) || empty($price)) {
        $error = "❌ Please fill in all required fields";
    } elseif($year < 1900 || $year > date('Y') + 1) {
        $error = "❌ Invalid year";
    } elseif($price < 0) {
        $error = "❌ Price cannot be negative";
    } elseif(!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $error = "❌ Please upload a car image";
    } else {
        try {
            // Handle image upload
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = $_FILES['image']['type'];
            $file_size = $_FILES['image']['size'];
            
            if(!in_array($file_type, $allowed_types)) {
                $error = "❌ Only JPG, PNG, GIF, and WebP images are allowed";
            } elseif($file_size > 5 * 1024 * 1024) { // 5MB limit
                $error = "❌ Image size must be less than 5MB";
            } else {
                $image_name = time() . '_' . uniqid() . '_' . $_FILES['image']['name'];
                $image_path = '../assets/images/' . $image_name;
                
                // Create images directory if it doesn't exist
                if(!file_exists('../assets/images')) {
                    mkdir('../assets/images', 0777, true);
                }
                
                if(move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
                    $sql = "INSERT INTO cars (make, model, year, price_per_day, image_url, description, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $pdo->prepare($sql)->execute([$make, $model, $year, $price, $image_path, $description, $status]);
                    
                    $success = "✅ Car added successfully!";
                    // Clear form
                    $_POST = array();
                } else {
                    $error = "❌ Failed to upload image";
                }
            }
        } catch(PDOException $e) {
            $error = "❌ Database error: " . $e->getMessage();
            error_log("Add Car Error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Car - Manager Panel</title>
    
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
        }
        
        .page-header h2 {
            font-weight: 700;
            color: #333;
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .page-header h2 i {
            margin-right: 15px;
            color: #1e3c72;
        }
        
        .page-header p {
            color: #666;
            margin: 0;
        }
        
        /* Form Card */
        .form-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            background: white;
        }
        
        .form-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 25px 30px;
        }
        
        .form-card .card-header h5 {
            color: white;
            font-weight: 600;
            margin: 0;
        }
        
        .form-card .card-body {
            padding: 40px;
        }
        
        /* Form Styles */
        .form-label {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }
        
        .form-label i {
            margin-right: 8px;
            color: #667eea;
        }
        
        .form-label .required {
            color: #dc3545;
            margin-left: 3px;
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
        
        .input-group-text {
            background: #f8f9fa;
            border: 2px solid #e1e1e1;
            color: #667eea;
            border-radius: 10px 0 0 10px;
        }
        
        .input-group .form-control {
            border-radius: 0 10px 10px 0;
        }
        
        /* Image Upload */
        .image-upload-container {
            border: 2px dashed #e1e1e1;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            background: #f8f9fa;
            transition: all 0.3s ease;
            cursor: pointer;
            margin-bottom: 20px;
        }
        
        .image-upload-container:hover {
            border-color: #667eea;
            background: #e7f1ff;
        }
        
        .image-upload-container i {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 15px;
        }
        
        .image-upload-container p {
            color: #666;
            margin: 0;
        }
        
        .image-upload-container .small-text {
            font-size: 0.85rem;
            color: #999;
            margin-top: 5px;
        }
        
        #imagePreview {
            max-width: 100%;
            max-height: 300px;
            border-radius: 10px;
            margin-top: 20px;
            display: none;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        #imagePreview.show {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Buttons */
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 14px 40px;
            font-weight: 600;
            font-size: 1.05rem;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
            color: white;
        }
        
        .btn-cancel {
            background: #6c757d;
            border: none;
            border-radius: 10px;
            padding: 14px 40px;
            font-weight: 600;
            font-size: 1.05rem;
            color: white;
            transition: all 0.3s ease;
        }
        
        .btn-cancel:hover {
            background: #5a6268;
            color: white;
        }
        
        /* Alerts */
        .alert {
            border-radius: 15px;
            border: none;
            font-size: 0.95rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        /* Info Box */
        .info-box {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            padding: 20px;
            border-radius: 15px;
            margin-top: 30px;
            border-left: 4px solid #2196f3;
        }
        
        .info-box h6 {
            color: #1976d2;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .info-box ul {
            margin: 0;
            padding-left: 20px;
            color: #555;
        }
        
        .info-box ul li {
            margin-bottom: 8px;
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
            
            .form-card .card-body {
                padding: 25px;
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
                <a href="add_car.php" class="nav-link active">
                    <i class="fas fa-car"></i>
                    Add Car
                </a>
            </li>
            <li class="nav-item">
                <a href="manage_cars.php" class="nav-link">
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
            <h2>
                <i class="fas fa-plus-circle"></i>
                Add New Car
            </h2>
            <p>Add a new vehicle to your rental fleet</p>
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

        <!-- Form Card -->
        <div class="form-card animate-on-scroll">
            <div class="card-header">
                <h5><i class="fas fa-file-alt me-2"></i>Car Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="addCarForm">
                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="make" class="form-label">
                                    <i class="fas fa-car"></i>
                                    Make <span class="required">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-car"></i>
                                    </span>
                                    <input type="text" 
                                           name="make" 
                                           id="make" 
                                           class="form-control" 
                                           value="<?= htmlspecialchars($_POST['make'] ?? '') ?>"
                                           placeholder="e.g., Toyota" 
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="model" class="form-label">
                                    <i class="fas fa-tag"></i>
                                    Model <span class="required">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-tag"></i>
                                    </span>
                                    <input type="text" 
                                           name="model" 
                                           id="model" 
                                           class="form-control" 
                                           value="<?= htmlspecialchars($_POST['model'] ?? '') ?>"
                                           placeholder="e.g., Camry" 
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="year" class="form-label">
                                    <i class="fas fa-calendar"></i>
                                    Year <span class="required">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-calendar"></i>
                                    </span>
                                    <input type="number" 
                                           name="year" 
                                           id="year" 
                                           class="form-control" 
                                           value="<?= htmlspecialchars($_POST['year'] ?? date('Y')) ?>"
                                           min="1900" 
                                           max="<?= date('Y') + 1 ?>"
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="price" class="form-label">
                                    <i class="fas fa-dollar-sign"></i>
                                    Price Per Day <span class="required">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-dollar-sign"></i>
                                    </span>
                                    <input type="number" 
                                           name="price" 
                                           id="price" 
                                           class="form-control" 
                                           value="<?= htmlspecialchars($_POST['price'] ?? '') ?>"
                                           step="0.01" 
                                           min="0"
                                           placeholder="0.00" 
                                           required>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="status" class="form-label">
                                    <i class="fas fa-toggle-on"></i>
                                    Status
                                </label>
                                <select name="status" id="status" class="form-select">
                                    <option value="available" <?= ($_POST['status'] ?? '') === 'available' ? 'selected' : '' ?>>🟢 Available</option>
                                    <option value="maintenance" <?= ($_POST['status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>🟠 Maintenance</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">
                                    <i class="fas fa-align-left"></i>
                                    Description
                                </label>
                                <textarea name="description" 
                                          id="description" 
                                          class="form-control" 
                                          rows="5"
                                          placeholder="Describe the car's features, specifications, and any other relevant information..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                <div class="form-text">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Include details like transmission type, fuel type, seating capacity, etc.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Image Upload -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-image"></i>
                            Car Image <span class="required">*</span>
                        </label>
                        <div class="image-upload-container" onclick="document.getElementById('image').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p><strong>Click to upload or drag and drop</strong></p>
                            <p class="small-text">JPG, PNG, GIF, or WebP (Max 5MB)</p>
                            <input type="file" 
                                   name="image" 
                                   id="image" 
                                   class="d-none" 
                                   accept="image/*" 
                                   required
                                   onchange="previewImage(event)">
                        </div>
                        <img id="imagePreview" alt="Car Preview">
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-3">
                        <button type="submit" class="btn btn-submit">
                            <i class="fas fa-plus-circle me-2"></i>
                            Add Car
                        </button>
                        <a href="dashboard.php" class="btn btn-cancel">
                            <i class="fas fa-times-circle me-2"></i>
                            Cancel
                        </a>
                    </div>
                </form>

                <!-- Info Box -->
                <div class="info-box">
                    <h6><i class="fas fa-lightbulb me-2"></i>Quick Tips</h6>
                    <ul>
                        <li>Use high-quality images for better customer appeal</li>
                        <li>Include all relevant features in the description</li>
                        <li>Set competitive pricing based on market rates</li>
                        <li>Keep car status updated for accurate availability</li>
                        <li>Verify all information before submitting</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Image Preview
        function previewImage(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('imagePreview');
            const uploadContainer = document.querySelector('.image-upload-container');
            
            if(file) {
                // Check file size
                if(file.size > 5 * 1024 * 1024) {
                    alert('❌ Image size must be less than 5MB');
                    event.target.value = '';
                    return;
                }
                
                // Check file type
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if(!allowedTypes.includes(file.type)) {
                    alert('❌ Only JPG, PNG, GIF, and WebP images are allowed');
                    event.target.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.add('show');
                    uploadContainer.style.borderColor = '#28a745';
                    uploadContainer.style.background = '#d4edda';
                };
                reader.readAsDataURL(file);
            }
        }
        
        // Drag and drop support
        const uploadContainer = document.querySelector('.image-upload-container');
        const fileInput = document.getElementById('image');
        
        uploadContainer.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.style.borderColor = '#667eea';
            this.style.background = '#e7f1ff';
        });
        
        uploadContainer.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.style.borderColor = '#e1e1e1';
            this.style.background = '#f8f9fa';
        });
        
        uploadContainer.addEventListener('drop', function(e) {
            e.preventDefault();
            this.style.borderColor = '#e1e1e1';
            this.style.background = '#f8f9fa';
            
            const files = e.dataTransfer.files;
            if(files.length > 0) {
                fileInput.files = files;
                previewImage({ target: { files: files } });
            }
        });
        
        // Form validation
        document.getElementById('addCarForm').addEventListener('submit', function(e) {
            const make = document.getElementById('make').value.trim();
            const model = document.getElementById('model').value.trim();
            const year = parseInt(document.getElementById('year').value);
            const price = parseFloat(document.getElementById('price').value);
            const image = document.getElementById('image').files[0];
            
            if(!make || !model || !year || !price) {
                e.preventDefault();
                alert('❌ Please fill in all required fields');
                return false;
            }
            
            if(year < 1900 || year > <?= date('Y') + 1 ?>) {
                e.preventDefault();
                alert('❌ Please enter a valid year');
                return false;
            }
            
            if(price < 0) {
                e.preventDefault();
                alert('❌ Price cannot be negative');
                return false;
            }
            
            if(!image) {
                e.preventDefault();
                alert('❌ Please upload a car image');
                return false;
            }
            
            // Confirm submission
            if(!confirm('✅ Add this car to the fleet?')) {
                e.preventDefault();
                return false;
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
        
        document.querySelectorAll('.page-header, .form-card').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>