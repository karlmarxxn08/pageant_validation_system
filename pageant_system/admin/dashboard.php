<?php
// Assume db.php establishes a PDO connection named $pdo in the parent directory
require_once __DIR__ . '/../db.php';
session_start();
// Redirect if not logged in (adjust path if needed)
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Function to safely get table counts
function countTable($pdo, $table) {
    try {
        // Prepare statement to safely insert the table name (though direct injection is often used for table names, this pattern is safer if the input source was user-controlled)
        return $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    } catch (Exception $e) {
        // Log the error in a production environment
        return 0;
    }
}

// --- Fetch total counts from Pageant System tables ---
$judge_count        = countTable($pdo, 'judges');
$contestant_count   = countTable($pdo, 'contestants');
$criteria_count     = countTable($pdo, 'criteria');
$score_count        = countTable($pdo, 'scores');
$admin_count        = countTable($pdo, 'admins');
$result_count       = countTable($pdo, 'results');


// --- Fetch latest records ---

// Latest Judges (e.g., last 5 judges added)
$latestJudges = $pdo->query("SELECT judge_id, full_name, username FROM judges ORDER BY judge_id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Latest Contestants
$latestContestants = $pdo->query("SELECT contestant_id, full_name, age, created_at FROM contestants ORDER BY contestant_id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Latest Scores (Join scores with criteria and contestants)
$latestScores = $pdo->query("
    SELECT 
        s.score, 
        c.full_name AS contestant_name, 
        cr.criteria_name,
        j.full_name AS judge_name
    FROM scores s 
    JOIN contestants c ON s.contestant_id = c.contestant_id 
    JOIN criteria cr ON s.criteria_id = cr.criteria_id
    JOIN judges j ON s.judge_id = j.judge_id
    ORDER BY s.score_id DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>👑 Pageant Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .card { border-radius: 12px; }
        /* Add hover effect only on clickable cards for clarity */
        .stat-card-link:hover .card { transform: scale(1.02); transition: .2s; }
        .stat-icon { font-size: 2rem; opacity: 0.8; }
        .sidebar { width: 242px; position: fixed; top:0; left:0; height: 100%; background:#343a40; color:#fff; padding:20px; z-index: 1030; }
        .sidebar a { color:#fff; display:block; padding:10px; text-decoration:none; }
        .sidebar a:hover { background:#495057; border-radius:5px; }
        .content { margin-left:240px; padding:20px; }
    </style>
</head>
<body>

<div class="sidebar shadow">
    <h4 class="mb-4">👑 Pageant System</h4>
    <a href="dashboard.php"><i class="bi bi-speedometer me-2"></i> Dashboard</a>
    <a href="judges.php"><i class="bi bi-person-badge-fill me-2"></i> Judges</a>
    <a href="contestants.php"><i class="bi bi-people-fill me-2"></i> Contestants</a>
    <a href="criteria.php"><i class="bi bi-list-columns-reverse me-2"></i> Criteria</a>
    <hr class="text-white-50">
    <a href="scores.php"><i class="bi bi-calculator me-2"></i> Compute Results</a>
    <a href="../results.php"><i class="bi bi-bar-chart-line-fill me-2"></i> View Results</a>
    <a href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>
<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-4 bg-primary p-3 shadow-sm" 
         style="border-radius: 12px;">
        <h2 class="text-white">Admin Dashboard</h2>
        <h4 class="text-white-50">Hello, <?=htmlspecialchars($_SESSION['admin_user'] ?? 'Admin')?>!</h4>
    </div>

    <h3 class="mt-4 mb-3">📊 System Overview</h3>
    <div class="row g-3 mb-4">
        <?php 
        $stats = [
            ['count'=>$judge_count,      'label'=>'Judges',       'icon'=>'bi-person-badge-fill',  'color'=>'danger',    'link'=>'judges.php'],
            ['count'=>$contestant_count, 'label'=>'Contestants',  'icon'=>'bi-people-fill',        'color'=>'success',   'link'=>'contestants.php'],
            ['count'=>$criteria_count,   'label'=>'Criteria',     'icon'=>'bi-list-columns',       'color'=>'info',      'link'=>'criteria.php'],
            ['count'=>$score_count,      'label'=>'Total Scores', 'icon'=>'bi-clipboard-data',     'color'=>'warning',   'link'=>'scores.php'], 
            ['count'=>$result_count,     'label'=>'Final Results','icon'=>'bi-trophy-fill',        'color'=>'primary',   'link'=>'../results.php'],
            ['count'=>$admin_count,      'label'=>'Winner By Category',       'icon'=>'bi bi-award-fill me-2',   'color'=>'secondary', 'link'=>'view_winners.php'],
        ];
        
        foreach($stats as $s): 
            $card_classes = "card text-bg-" . $s['color'] . " text-center p-3 h-100 shadow-sm";
            $link_start = '<a href="' . $s['link'] . '" class="text-decoration-none stat-card-link">';
            $link_end = '</a>';
        ?>
        <div class="col-md-2">
            <?= $link_start ?>
                <div class="<?= $card_classes ?>">
                    <div class="card-body">
                        <i class="bi <?= $s['icon'] ?> stat-icon mb-2"></i>
                        <h4 class="card-title"><?= $s['count'] ?></h4>
                        <p class="card-text mb-0 fw-bold"><?= $s['label'] ?></p>
                        <small class="text-white-75">View Details</small>
                    </div>
                </div>
            <?= $link_end ?>
        </div>
        <?php endforeach; ?>
    </div>
    
    <hr>

    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-danger text-white">Latest Judges Added <i class="bi bi-person-badge"></i></div>
                <div class="card-body">
                    <table class="table table-sm table-hover">
                        <thead><tr><th>Name</th><th>Username</th></tr></thead>
                        <tbody>
                            <?php if($latestJudges): foreach($latestJudges as $j): ?>
                                <tr>
                                    <td><?= htmlspecialchars($j['full_name']) ?></td>
                                    <td><?= htmlspecialchars($j['username']) ?></td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="2" class="text-center text-muted">No judges registered yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <a href="judges.php" class="btn btn-sm btn-outline-danger float-end">View All Judges</a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-success text-white">Latest Contestants Added <i class="bi bi-people"></i></div>
                <div class="card-body">
                    <table class="table table-sm table-hover">
                        <thead><tr><th>Name</th><th>Age</th><th>Date Added</th></tr></thead>
                        <tbody>
                            <?php if($latestContestants): foreach($latestContestants as $c): ?>
                                <tr>
                                    <td><?= htmlspecialchars($c['full_name']) ?></td>
                                    <td><?= htmlspecialchars($c['age']) ?></td>
                                    <td><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="3" class="text-center text-muted">No contestants registered yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <a href="contestants.php" class="btn btn-sm btn-outline-success float-end">View All Contestants</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark fw-bold">Latest Scores Entered <i class="bi bi-clipboard-check"></i></div>
                <div class="card-body">
                    <table class="table table-sm table-hover">
                        <thead><tr><th>Contestant</th><th>Criteria</th><th>Judge</th><th>Score (0-100)</th></tr></thead>
                        <tbody>
                            <?php if($latestScores): foreach($latestScores as $s): ?>
                                <tr>
                                    <td><?= htmlspecialchars($s['contestant_name']) ?></td>
                                    <td><?= htmlspecialchars($s['criteria_name']) ?></td>
                                    <td><?= htmlspecialchars($s['judge_name']) ?></td>
                                    <td>
                                        <span class="badge bg-primary fs-6"><?= htmlspecialchars($s['score']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="4" class="text-center text-muted">No scores recorded yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <a href="../results.php" class="btn btn-sm btn-outline-warning float-end">View Score Breakdown</a>
                </div>
            </div>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>