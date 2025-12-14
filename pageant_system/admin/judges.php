<?php
// Ensure db.php is required and defines the PDO connection object as $pdo
require_once __DIR__ . '/../db.php';
session_start();
if (!isset($_SESSION['admin_id'])) { 
    header('Location: login.php'); 
    exit; 
}

$msg = '';
$error = '';

// --- 1. Add New Judge (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    
    // Simple validation for non-empty password
    if (empty($_POST['password'])) {
        $error = 'Password cannot be empty.';
    } else {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO judges (full_name, username, password) VALUES (?, ?, ?)"); 
            $stmt->execute([$name, $username, $password]);
            $msg = 'Judge **' . htmlspecialchars($name) . '** added successfully.';
        } catch (PDOException $e) {
            // Check for duplicate entry error (e.g., duplicate username)
            if ($e->getCode() == 23000) {
                 $error = 'Error: Username already exists. Please choose a different username.';
            } else {
                 $error = 'Database error while adding judge.';
                 // Log $e->getMessage() for debugging
            }
        }
    }
}

// --- 2. Delete Judge (GET) ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM judges WHERE judge_id = ?"); 
        $stmt->execute([$id]);
        $msg = 'Judge deleted successfully.';
    } catch (PDOException $e) {
        $error = 'Database error while deleting judge.';
    }
    // Clean up the URL to prevent re-deleting on refresh
    header('Location: judges.php'); 
    exit; 
}

// --- 3. Fetch All Judges (SELECT) ---
try {
    $stmt_judges = $pdo->query("SELECT judge_id, full_name, username, created_at FROM judges ORDER BY created_at ASC");
} catch (PDOException $e) {
    $error = 'Error fetching judge list.';
    $stmt_judges = null; // Set to null if query fails
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Judges</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .card { border-radius: 12px; }
    </style>
</head>
<body class="bg-light">
<div class="container py-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-primary"><i class="bi bi-person-badge-fill me-2"></i> Manage Judges</h3>
        <a href="dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $msg ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-primary text-white"><i class="bi bi-plus-circle me-1"></i> Add New Judge</div>
        <div class="card-body">
            <form method="post" class="row g-3">
                <input type="hidden" name="add" value="1">
                <div class="col-md-4">
                    <input name="name" class="form-control" placeholder="Full Name" required>
                </div>
                <div class="col-md-3">
                    <input name="username" class="form-control" placeholder="Username (unique)" required>
                </div>
                <div class="col-md-3">
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-success w-100"><i class="bi bi-person-plus-fill me-1"></i> Add</button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card shadow">
        <div class="card-header bg-dark text-white"><i class="bi bi-list-check me-1"></i> Registered Judges</div>
        <div class="card-body p-0">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 35%;">Name</th>
                        <th style="width: 25%;">Username</th>
                        <th style="width: 20%;">Added On</th>
                        <th style="width: 15%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $counter = 1;
                    if ($stmt_judges && $stmt_judges->rowCount() > 0): 
                        while ($r = $stmt_judges->fetch(PDO::FETCH_ASSOC)): 
                    ?>
                        <tr>
                            <td><?= $counter++ ?></td>
                            <td><?= htmlspecialchars($r['full_name']) ?></td>
                            <td><?= htmlspecialchars($r['username']) ?></td>
                            <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-danger" 
                                   href="judges.php?delete=<?= $r['judge_id'] ?>" 
                                   onclick="return confirm('Are you sure you want to delete Judge: <?= htmlspecialchars($r['full_name']) ?>? This action is irreversible.')">
                                    <i class="bi bi-trash-fill"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php 
                        endwhile; 
                    else: 
                    ?>
                        <tr><td colspan="5" class="text-center py-3 text-muted">No judges have been registered yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>