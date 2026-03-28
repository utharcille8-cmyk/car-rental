<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 1 for debugging

session_start();
require_once '../config/db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'manager') {
    header("Location: ../index.php");
    exit;
}

$success = '';
$error = '';

// Check if status column exists, if not create it
try {
    $check_column = $pdo->query("SHOW COLUMNS FROM contact_messages LIKE 'status'")->fetch();
    if(!$check_column) {
        // Add status column
        $pdo->exec("ALTER TABLE contact_messages ADD COLUMN status VARCHAR(20) DEFAULT 'unread'");
    }
} catch(PDOException $e) {
    // Create table if it doesn't exist
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL,
            phone VARCHAR(20),
            subject VARCHAR(200) DEFAULT 'General Inquiry',
            message TEXT NOT NULL,
            status VARCHAR(20) DEFAULT 'unread',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    } catch(PDOException $e2) {
        $error = "❌ Database Error: " . $e2->getMessage();
    }
}

// Mark message as read
if(isset($_GET['mark_read'])) {
    $message_id = $_GET['mark_read'];
    try {
        $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?")->execute([$message_id]);
        $success = "✅ Message marked as read";
    } catch(PDOException $e) {
        $error = "❌ Error: " . $e->getMessage();
    }
}

// Delete message
if(isset($_POST['delete_message'])) {
    $message_id = $_POST['message_id'];
    try {
        $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$message_id]);
        $success = "✅ Message deleted successfully";
    } catch(PDOException $e) {
        $error = "❌ Error: " . $e->getMessage();
    }
}

// Get filter
$filter_status = $_GET['status'] ?? 'all';

// Build query
$sql = "SELECT * FROM contact_messages WHERE 1=1";
$params = [];

if($filter_status !== 'all') {
    $sql .= " AND status = ?";
    $params[] = $filter_status;
}

$sql .= " ORDER BY created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $messages = $stmt->fetchAll();
} catch(PDOException $e) {
    $messages = [];
    $error = "❌ Query Error: " . $e->getMessage();
}

// Get statistics
try {
    $total_messages = $pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
    $unread_messages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();
    $read_messages = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'read'")->fetchColumn();
} catch(PDOException $e) {
    $total_messages = 0;
    $unread_messages = 0;
    $read_messages = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - Manager Panel</title>
    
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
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
            justify-content: space-between;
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
        }
        
        .sidebar-menu .badge {
            background: #ff6b6b;
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 10px;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 40px;
        }
        
        /* Message Card */
        .message-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            background: white;
            margin-bottom: 20px;
        }
        
        .message-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 20px 25px;
        }
        
        .message-card .card-header h5 {
            color: white;
            margin: 0;
        }
        
        .message-card .card-body {
            padding: 25px;
        }
        
        .message-item {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
            transition: all 0.3s ease;
        }
        
        .message-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .message-item.unread {
            border-left-color: #fd79a8;
            background: linear-gradient(135deg, #fff0f6 0%, #ffe3e3 100%);
        }
        
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .sender-info {
            display: flex;
            align-items: center;
        }
        
        .sender-avatar {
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
        
        .sender-details .name {
            font-weight: 600;
            color: #333;
        }
        
        .sender-details .email {
            font-size: 0.85rem;
            color: #666;
        }
        
        .message-content {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin: 15px 0;
        }
        
        .message-content .subject {
            font-weight: 600;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .message-content .body {
            color: #555;
            line-height: 1.6;
            white-space: pre-wrap;
        }
        
        .message-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #e1e1e1;
        }
        
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-unread {
            background: linear-gradient(135deg, #fd79a8 0%, #e84393 100%);
            color: white;
        }
        
        .status-read {
            background: linear-gradient(135deg, #00b894 0%, #00cec9 100%);
            color: white;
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
            text-align: center;
            padding: 25px;
            background: white;
        }
        
        .stat-card .number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .stat-card .label {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Alerts */
        .alert {
            border-radius: 15px;
            border: none;
        }
        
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
        }
    </style>
</head>
<body>
    
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-user-tie me-2"></i>Manager Panel</h4>
        </div>
        <ul class="nav flex-column sidebar-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link">
                    <span><i class="fas fa-chart-line"></i> Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="add_car.php" class="nav-link">
                    <span><i class="fas fa-car"></i> Add Car</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="manage_cars.php" class="nav-link">
                    <span><i class="fas fa-cogs"></i> Manage Cars</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="bookings.php" class="nav-link">
                    <span><i class="fas fa-calendar-check"></i> Bookings</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="messages.php" class="nav-link active">
                    <span><i class="fas fa-paper-plane"></i> Messages</span>
                    <?php if($unread_messages > 0): ?>
                        <span class="badge"><?= $unread_messages ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item mt-4">
                <a href="../logout.php" class="nav-link">
                    <span><i class="fas fa-sign-out-alt"></i> Logout</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-paper-plane me-2"></i>Contact Messages</h2>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>

        <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="row stats-row">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="number"><?= $total_messages ?></div>
                    <div class="label">Total Messages</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="number" style="color: #fd79a8;"><?= $unread_messages ?></div>
                    <div class="label">Unread</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="number" style="color: #00b894;"><?= $read_messages ?></div>
                    <div class="label">Read</div>
                </div>
            </div>
        </div>

        <!-- Filter -->
        <div class="mb-4">
            <form method="GET" class="d-flex gap-2">
                <select name="status" class="form-select" style="width: 200px;" onchange="this.form.submit()">
                    <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All Messages</option>
                    <option value="unread" <?= $filter_status === 'unread' ? 'selected' : '' ?>>Unread</option>
                    <option value="read" <?= $filter_status === 'read' ? 'selected' : '' ?>>Read</option>
                </select>
                <a href="messages.php" class="btn btn-secondary">Reset</a>
            </form>
        </div>

        <!-- Messages List -->
        <div class="message-card">
            <div class="card-header">
                <h5><i class="fas fa-inbox me-2"></i>All Messages (<?= count($messages) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if(count($messages) > 0): ?>
                    <?php foreach($messages as $message): ?>
                    <div class="message-item <?= ($message['status'] ?? 'unread') === 'unread' ? 'unread' : '' ?>">
                        <div class="message-header">
                            <div class="sender-info">
                                <div class="sender-avatar">
                                    <?= strtoupper(substr($message['name'], 0, 1)) ?>
                                </div>
                                <div class="sender-details">
                                    <div class="name"><?= htmlspecialchars($message['name']) ?></div>
                                    <div class="email"><?= htmlspecialchars($message['email']) ?></div>
                                </div>
                            </div>
                            <div>
                                <span class="status-badge status-<?= $message['status'] ?? 'unread' ?>">
                                    <?= ucfirst($message['status'] ?? 'unread') ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="message-content">
                            <div class="subject">
                                <i class="fas fa-tag me-1"></i>
                                <?= htmlspecialchars($message['subject'] ?? 'General Inquiry') ?>
                            </div>
                            <div class="body"><?= nl2br(htmlspecialchars($message['message'])) ?></div>
                        </div>
                        
                        <div class="message-meta">
                            <div class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                <?= date('M d, Y h:i A', strtotime($message['created_at'])) ?>
                            </div>
                            <div>
                                <?php if(($message['status'] ?? 'unread') === 'unread'): ?>
                                <a href="?mark_read=<?= $message['id'] ?>" class="btn btn-sm btn-success">
                                    <i class="fas fa-check me-1"></i> Mark Read
                                </a>
                                <?php endif; ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                                    <button type="submit" name="delete_message" class="btn btn-sm btn-danger"
                                            onclick="return confirm('Delete this message?')">
                                        <i class="fas fa-trash me-1"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox" style="font-size: 5rem; color: #ddd; margin-bottom: 20px;"></i>
                        <h5 class="text-muted">No messages found</h5>
                        <p class="text-muted">Messages from the contact form will appear here</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>