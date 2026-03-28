<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// Delete car
if(isset($_POST['delete_car'])) {
    $pdo->prepare("DELETE FROM cars WHERE id = ?")->execute([$_POST['car_id']]);
}

// Update car status
if(isset($_POST['update_status'])) {
    $pdo->prepare("UPDATE cars SET status = ? WHERE id = ?")
        ->execute([$_POST['status'], $_POST['car_id']]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Cars - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="d-flex">
        <div class="bg-dark text-white p-3" style="width: 250px; min-height: 100vh;">
            <h4>👨‍💼 Admin Panel</h4>
            <ul class="nav flex-column mt-3">
                <li class="nav-item"><a href="dashboard.php" class="nav-link text-white">Dashboard</a></li>
                <li class="nav-item"><a href="managers.php" class="nav-link text-white">Manage Managers</a></li>
                <li class="nav-item"><a href="cars.php" class="nav-link text-white active">Manage Cars</a></li>
                <li class="nav-item"><a href="bookings.php" class="nav-link text-white">All Bookings</a></li>
                <li class="nav-item"><a href="reviews.php" class="nav-link text-white">Reviews</a></li>
                <li class="nav-item"><a href="../logout.php" class="nav-link text-danger mt-5">Logout</a></li>
            </ul>
        </div>

        <div class="p-4 w-100">
            <h2>Manage All Cars</h2>
            <table class="table table-bordered">
                <thead><tr><th>ID</th><th>Make</th><th>Model</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT * FROM cars ORDER BY id DESC");
                    while($car = $stmt->fetch()):
                    ?>
                    <tr>
                        <td><?= $car['id'] ?></td>
                        <td><?= htmlspecialchars($car['make']) ?></td>
                        <td><?= htmlspecialchars($car['model']) ?></td>
                        <td>$<?= $car['price_per_day'] ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="available" <?= $car['status'] == 'available' ? 'selected' : '' ?>>Available</option>
                                    <option value="rented" <?= $car['status'] == 'rented' ? 'selected' : '' ?>>Rented</option>
                                    <option value="maintenance" <?= $car['status'] == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                                <button type="submit" name="delete_car" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>