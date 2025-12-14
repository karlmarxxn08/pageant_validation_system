<?php
// Ensure db.php is required and defines the PDO connection object as $pdo
require_once __DIR__ . '/../db.php';
session_start();

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php'); 
    exit;
}

// --- 1. Auto-create default admin if none exist (PDO Syntax) ---
$created_msg = '';
try {
    $stmt_count = $pdo->query("SELECT COUNT(*) FROM admins");
    $admin_count = $stmt_count->fetchColumn();

    if ($admin_count == 0) {
        $default_user = 'admin';
        $default_pass_plain = 'admin123';
        $default_pass_hash = password_hash($default_pass_plain, PASSWORD_DEFAULT);
        
        $stmt_insert = $pdo->prepare("INSERT INTO admins (username, password, role) VALUES (?, ?, 'Coordinator')");
        $stmt_insert->execute([$default_user, $default_pass_hash]);
        
        $created_msg = "Default admin account created: **$default_user / $default_pass_plain**";
    }
} catch (PDOException $e) {
    // In a real app, log this error instead of failing silently
}


$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // --- 2. Authentication Logic (PDO Syntax) ---
    try {
        $stmt = $pdo->prepare("SELECT admin_id, password, username FROM admins WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Verify the password hash
            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $user['admin_id'];
                $_SESSION['admin_user'] = $user['username'];
                header('Location: dashboard.php'); 
                exit;
            }
        }
        
        // If execution reaches here, login failed
        $error = 'Invalid username or password.';
        
    } catch (PDOException $e) {
        $error = 'A database error occurred during login.';
        // Log the error: $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>👑 Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .card { border-radius: 1rem; }
    </style>
</head>
<body class="bg-primary d-flex align-items-center" style="height:100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-lg border-0">
                <div class="card-body p-4">
                    <h2 class="card-title text-center mb-4 text-primary">👑 Pageant Admin Login</h2>
                    
                    <?php if (!empty($created_msg)): ?>
                        <div class="alert alert-info text-center">
                            <i class="bi bi-info-circle-fill"></i> <?= $created_msg ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger text-center">
                            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                                <input type="text" class="form-control" name="username" id="username" placeholder="Enter username" required autofocus>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" class="form-control" name="password" id="password" placeholder="Enter password" required>
                            </div>
                        </div>
                        <div class="d-grid">
                            <button class="btn btn-primary btn-lg" type="submit">
                                <i class="bi bi-box-arrow-in-right me-2"></i> Log In
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <p class="text-center text-white mt-3">
                <a href="../index.php" class="text-white text-decoration-none border-bottom">Back to Public Site</a>
            </p>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>