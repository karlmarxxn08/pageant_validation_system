<?php
// Public landing page (index.php)
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>👑 Pageant Validation System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            /* Subtle blue gradient background */
            background: linear-gradient(135deg, #f0f2f5 0%, #e0e7ee 100%);
            min-height: 100vh;
        }
        .container {
            padding-top: 10vh;
        }
        .main-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            padding: 40px;
        }
        .card-portal {
            transition: transform 0.2s, box-shadow 0.2s;
            border-radius: 10px;
        }
        .card-portal:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        }
        .public-access-card {
            border: 2px solid #198754; /* Success color border */
        }
    </style>
</head>
<body class="bg-light">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="main-card text-center">
                
                <h1 class="display-5 fw-bold mb-1 text-primary">
                    <i class="bi bi-trophy-fill me-2"></i> Pageant Validation System
                </h1>
                <p class="lead text-secondary mb-5">
                    Welcome. Please select your access portal below to proceed with scoring or viewing results.
                </p>
                
                <hr class="my-5">

                <h4 class="mb-3 text-start text-dark"><i class="bi bi-broadcast me-2"></i> Public Viewer Access</h4>
                <div class="card card-portal public-access-card mb-5">
                    <div class="card-body py-4">
                        <h5 class="card-title text-success mb-3">Live Competition Ranking</h5>
                        <p class="card-text text-muted small">View the current, live weighted scores and rankings as they are computed from the judges' submissions.</p>
                        <a href="results.php" class="btn btn-success btn-lg w-75 mt-2 shadow-sm">
                            <i class="bi bi-eye-fill me-2"></i> VIEW LIVE RESULTS
                        </a>
                    </div>
                </div>
                
                <h4 class="mb-3 text-start text-dark"><i class="bi bi-shield-lock me-2"></i> Secured Portals</h4>
                <div class="row g-4">
                    
                    <div class="col-md-6">
                        <div class="card card-portal h-100 border-primary">
                            <div class="card-body">
                                <i class="bi bi-shield-lock-fill text-primary display-6 mb-3"></i>
                                <h5 class="card-title text-primary">Admin/Coordinator</h5>
                                <p class="card-text text-muted small">Manage contestants, criteria, and finalize overall results.</p>
                                <a href="admin/login.php" class="btn btn-primary w-100 mt-2">
                                    Admin Login
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card card-portal h-100 border-secondary">
                            <div class="card-body">
                                <i class="bi bi-person-badge-fill text-secondary display-6 mb-3"></i>
                                <h5 class="card-title text-secondary">Judge Portal</h5>
                                <p class="card-text text-muted small">Access the private scoring interface for contestants.</p>
                                <a href="judge/login.php" class="btn btn-outline-secondary w-100 mt-2">
                                    Judge Login
                                </a>
                            </div>
                        </div>
                    </div>
                    
                </div>
                
            </div>
            
            <p class="text-center mt-5 text-muted small">Pageant Validation System &copy; 2025</p>

        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>