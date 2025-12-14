<?php
// START SESSION to access login status
session_start();

// Ensure db.php is required and defines the PDO connection object as $pdo
require_once 'db.php'; // Ensure this path is correct

$is_admin = isset($_SESSION['admin_id']);
$error = '';
$latest_results = [];
$is_published = false;

// --- 1. HANDLE PUBLISHING ACTION (Admin Only) - SIMPLIFIED UPDATE ---
if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish_action'])) {
    // Determine the new status (1 for publish, 0 for unpublish)
    $new_status = ($_POST['publish_action'] === 'publish') ? '1' : '0';
    
    try {
        // Using a direct UPDATE since we assume the 'results_published' key exists
        $stmt_update = $pdo->prepare("
            UPDATE settings 
            SET setting_value = :status 
            WHERE setting_key = 'results_published'
        ");
        $stmt_update->execute([':status' => $new_status]);
        
        // Redirect to clear POST data and show the updated status
        header("Location: results.php?status=" . ($new_status === '1' ? 'posted' : 'hidden'));
        exit;
        
    } catch (PDOException $e) {
        // If this still fails, it strongly suggests a permissions or connection issue with the UPDATE query.
        $error = 'FATAL ERROR: Failed to execute the simple UPDATE query. Please check database user permissions on the `settings` table.';
    }
}

// --- 2. READ CURRENT PUBLISHING STATUS ---
try {
    $stmt_status = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'results_published'");
    $status_row = $stmt_status->fetch(PDO::FETCH_ASSOC);
    
    // Set $is_published flag
    if ($status_row && $status_row['setting_value'] === '1') {
        $is_published = true;
    }

} catch (PDOException $e) {
    // This error only occurs if the SELECT fails (e.g., table missing)
    $error = 'Database Warning: Could not read publishing status. Please ensure the `settings` table exists and is accessible.';
}

// --- 3. FETCH RESULTS ONLY IF PUBLISHED OR IF ADMIN IS VIEWING ---
if ($is_published || $is_admin) {
    try {
        // SQL Query to calculate LIVE Total Weighted Score 
        $sql = "
            SELECT 
                c.contestant_id, 
                c.full_name,
                SUM(weighted_score.weighted_component) AS total_weighted_score
            FROM 
                contestants c
            JOIN (
                SELECT 
                    s.contestant_id, 
                    (AVG(s.score) / 100) * cr.percentage AS weighted_component
                FROM 
                    scores s
                JOIN 
                    criteria cr ON s.criteria_id = cr.criteria_id
                GROUP BY 
                    s.contestant_id, s.criteria_id, cr.percentage
            ) AS weighted_score ON c.contestant_id = weighted_score.contestant_id
            GROUP BY 
                c.contestant_id, c.full_name
            ORDER BY 
                total_weighted_score DESC
        ";
        
        $stmt = $pdo->query($sql);
        $latest_results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $error = 'Database Error: Could not calculate live results.';
    }
}


// --- DYNAMIC BACK BUTTON LOGIC ---
$back_url = 'index.php'; // Default for Guests/Viewers
$back_text = 'Back to Home';

if ($is_admin) {
    $back_url = 'admin/dashboard.php';
    $back_text = 'Admin Dashboard';
} elseif (isset($_SESSION['judge_id'])) {
    $back_url = 'judge/dashboard.php';
    $back_text = 'Judge Dashboard';
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>👑 Pageant Final Results</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .trophy-icon { font-size: 1.5rem; }
        .rank-1 { background-color: #ffc107 !important; color: #343a40 !important; } /* Gold */
        .rank-2 { background-color: #ced4da !important; } /* Silver */
        .rank-3 { background-color: #adb5bd !important; } /* Bronze */
    </style>
    <?php if ($is_published): ?>
        <meta http-equiv="refresh" content="30"> <?php endif; ?>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">👑 Pageant Results Viewer</a>
  </div>
</nav>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary"><i class="bi bi-trophy-fill me-2"></i> Current Ranking</h2>
        <a href="<?= $back_url ?>" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> <?= $back_text ?></a>
    </div>

    <?php if ($is_admin): ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center shadow-sm mb-4">
        <p class="mb-0 fw-bold">
            <i class="bi bi-lock-fill me-2"></i> Results Status: 
            <span class="badge bg-<?= $is_published ? 'success' : 'danger' ?>">
                <?= $is_published ? 'PUBLIC (LIVE)' : 'HIDDEN (ADMIN VIEW ONLY)' ?>
            </span>
        </p>
        <form method="POST" class="d-inline">
            <button type="submit" name="publish_action" value="<?= $is_published ? 'unpublish' : 'publish' ?>" 
                class="btn btn-<?= $is_published ? 'danger' : 'success' ?> btn-sm">
                <i class="bi bi-<?= $is_published ? 'eye-slash-fill' : 'bullhorn-fill' ?> me-1"></i>
                <?= $is_published ? 'Hide Results' : 'Post/Publish Results' ?>
            </button>
        </form>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> **Error/Warning:** <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($is_published || $is_admin): ?>
    <div class="card shadow-lg">
        <div class="card-body p-0">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 10%;">Rank</th>
                        <th>Contestant Name</th>
                        <th style="width: 20%;">Total Score</th>
                        <th style="width: 15%;" class="text-center">Award</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                if (!empty($latest_results)):
                    $rank = 0;
                    $last_score = -1.0;
                    
                    foreach ($latest_results as $row) {
                        
                        // --- Ranking Logic (Handles Ties) ---
                        if ((float)$row['total_weighted_score'] < $last_score) {
                            $rank++;
                        } elseif ($last_score == -1.0) {
                            $rank = 1;
                        }
                        $last_score = (float)$row['total_weighted_score'];

                        // --- Display Logic ---
                        $rank_class = '';
                        $trophy = '';
                        
                        if ($rank == 1) {
                            $rank_class = 'table-warning fw-bold rank-1';
                            $trophy = '<i class="bi bi-award-fill text-dark trophy-icon"></i> **WINNER**';
                        } elseif ($rank == 2) {
                            $rank_class = 'table-info rank-2';
                            $trophy = '<i class="bi bi-award-fill text-secondary trophy-icon"></i> 1st Runner Up';
                        } elseif ($rank == 3) {
                            $rank_class = 'table-light rank-3';
                            $trophy = '<i class="bi bi-award-fill text-secondary trophy-icon"></i> 2nd Runner Up';
                        }

                        echo '<tr class="' . $rank_class . '">';
                        echo '<td>' . htmlspecialchars($rank) . '</td>';
                        echo '<td>' . htmlspecialchars($row['full_name']) . '</td>';
                        echo '<td>' . number_format($row['total_weighted_score'], 2) . '%</td>';
                        echo '<td class="text-center">' . $trophy . '</td>';
                        echo '</tr>';
                    }
                else: 
                    echo '<tr><td colspan="4" class="text-center text-muted py-4">No scores have been recorded yet.</td></tr>';
                endif;
                ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php else: ?>
    <div class="alert alert-info text-center py-5 shadow-sm">
        <i class="bi bi-hourglass-split me-2" style="font-size: 2rem;"></i>
        <h3 class="mt-2">The Final Results are Currently Hidden.</h3>
        <p class="mb-0">Please check back later once the administrator has officially posted the scores.</p>
    </div>
    <?php endif; ?>
    
    <div class="alert alert-info mt-4">
        <p class="mb-0"><i class="bi bi-info-circle me-1"></i> This site displays real-time, calculated results from the most recent judge scores.</p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>