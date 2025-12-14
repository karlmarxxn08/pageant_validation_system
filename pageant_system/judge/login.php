<?php
// Ensure db.php is required and defines the PDO connection object as $pdo
require_once __DIR__ . '/../db.php';
session_start();

// Redirect if already logged in as a judge
if (isset($_SESSION['judge_id'])) { 
    // Redirect to the main scoring page within the judge folder
    header('Location: dashboard.php'); 
    exit; 
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // --- Authentication Logic using PDO ---
    try {
        $stmt = $pdo->prepare("SELECT judge_id, password, full_name FROM judges WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Verify the password hash
            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['judge_id'] = $user['judge_id'];
                $_SESSION['judge_name'] = $user['full_name'];
                
                // Redirect to the judge scoring panel
                header('Location: dashboard.php'); 
                exit;
            }
        }
        
        // If execution reaches here, login failed
        $error = 'Invalid username or password.';
        
    } catch (PDOException $e) {
        $error = 'A database error occurred during login.';
        // Log the error: error_log("Judge Login Error: " . $e->getMessage());
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>👑 Judge Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Using a light green/success color scheme for the judge panel */
        .bg-success-dark { background-color: #198754; } 
        .card { border-radius: 1rem; border: none; }
    </style>
</head>
<body class="bg-success-dark d-flex align-items-center" style="height:100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-lg">
                <div class="card-body p-4">
                    <h2 class="card-title text-center mb-4 text-success"><i class="bi bi-person-badge-fill me-2"></i> Judge Login</h2>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger text-center">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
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
                            <button class="btn btn-success btn-lg" type="submit">
                                <i class="bi bi-box-arrow-in-right me-2"></i> Log In to Score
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